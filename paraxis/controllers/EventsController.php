<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/EventRegistration.php';
require_once __DIR__ . '/../services/EventService.php';

/** Front office of the Events module. */
class EventsController extends Controller
{
    protected $page   = 'events';
    protected $title  = "Events | Par'Axis";
    protected $layout = 'FrontOffice';

    private const LOOKS = [
        '/skin|consult|hydrat/i' => '🧴',
        '/hair/i'                => '💆',
        '/sun/i'                 => '☀️',
        '/hygiene|school|oral/i' => '🪥',
        '/nutrition|diet|food/i' => '🥗',
    ];
    private const COLORS = ['#e8f1e9', '#f8efd8', '#eaf1f5', '#f1e8ed', '#e4f1f0', '#edf1df'];

    private function emojiOf($e)
    {
        foreach (self::LOOKS as $re => $emoji) {
            if (preg_match($re, $e['title'] . ' ' . ($e['description'] ?? ''))) {
                return $emoji;
            }
        }
        return '📅';
    }

    public function index()
    {
        EventService::sendDueReminders($this->db);

        $filter = $_GET['filter'] ?? 'upcoming';
        if (!in_array($filter, ['upcoming', 'past', 'all'], true)) {
            $filter = 'upcoming';
        }
        $q    = trim($_GET['q'] ?? '');
        $user = currentUser();

        $sql    = 'SELECT * FROM events WHERE active = 1';
        $params = [];
        if ($filter === 'upcoming') {
            $sql .= ' AND event_date >= NOW()';
        } elseif ($filter === 'past') {
            $sql .= ' AND event_date < NOW()';
        }
        if ($q !== '') {
            $like     = '%' . addcslashes(mb_strtolower($q), '%_\\') . '%';
            $sql     .= ' AND (LOWER(title) LIKE ? OR LOWER(description) LIKE ? OR LOWER(location) LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $sql .= $filter === 'past' ? ' ORDER BY event_date DESC' : ' ORDER BY event_date ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $takenStmt = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'registered'");
        $waitStmt  = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'waitlist'");
        $mineStmt  = $this->db->prepare('SELECT id, status, created_at FROM event_registrations WHERE event_id = ? AND user_id = ? LIMIT 1');
        $posStmt   = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'waitlist' AND (created_at < ? OR (created_at = ? AND id <= ?))");
        $artStmt   = $this->db->prepare('SELECT * FROM articles WHERE event_id = ? AND published = 1 ORDER BY id ASC');

        $events = [];
        foreach ($stmt->fetchAll() as $row) {
            $ev = Event::fromArray($row)->toArray();
            $id = $ev['id'];
            $takenStmt->execute([$id]);
            $taken = (int) $takenStmt->fetchColumn();

            $waitStmt->execute([$id]);
            $waitCount = (int) $waitStmt->fetchColumn();

            $myStatus    = '';
            $waitlistPos = 0;
            $conflict    = null;
            if ($user) {
                $mineStmt->execute([$id, (int) $user['id']]);
                if ($mRow = $mineStmt->fetch()) {
                    $myStatus = (string) $mRow['status'];
                    if ($myStatus === 'waitlist') {
                        $posStmt->execute([$id, $mRow['created_at'], $mRow['created_at'], (int) $mRow['id']]);
                        $waitlistPos = (int) $posStmt->fetchColumn();
                    }
                }
                if (!in_array($myStatus, ['registered', 'waitlist'], true) && strtotime($ev['event_date']) >= time()) {
                    $conflict = EventService::findScheduleConflict(
                        $this->db,
                        (int) $user['id'],
                        $user['email'] ?? '',
                        $id,
                        $ev['event_date'],
                        (int) ($ev['duration_minutes'] ?? 90)
                    );
                }
            }

            $artStmt->execute([$id]);
            $articles = array_map(fn($ar) => Article::fromArray($ar)->toArray(), $artStmt->fetchAll());

            $ev['taken']        = $taken;
            $ev['waitlist']     = $waitCount;
            $ev['full']         = $taken >= (int) $ev['capacity'];
            $ev['past']         = strtotime($ev['event_date']) < time();
            $ev['isMine']       = $myStatus === 'registered';
            $ev['onWaitlist']   = $myStatus === 'waitlist';
            $ev['waitlistPos']  = $waitlistPos;
            $ev['conflict']     = $conflict;
            $ev['articles']     = $articles;
            $ev['emoji']        = $this->emojiOf($ev);
            $ev['color']        = self::COLORS[$id % count(self::COLORS)];
            $events[]           = $ev;
        }

        $this->render('FrontOffice/events', [
            'events' => $events,
            'filter' => $filter,
            'q'      => $q,
            'user'   => $user,
            'flash'  => takeFlash(),
        ], 'FrontOffice/events-scripts');
    }

    public function register()
    {
        $user = currentUser();
        if (!$user) {
            $this->redirect('login', ['next' => 'events']);
        }
        if ($this->isPost()) {
            $this->checkCsrf('events');
            $eventId = (int) ($_POST['event_id'] ?? 0);
            $evStmt  = $this->db->prepare('SELECT * FROM events WHERE id = ? AND active = 1 LIMIT 1');
            $evStmt->execute([$eventId]);
            $ev = $evStmt->fetch();

            $name  = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            if (!$ev) {
                flash('Event not found.', true);
            } elseif (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
                flash('Please fill in your name, a valid email and your phone.', true);
            } elseif (strtotime($ev['event_date']) < time()) {
                flash('This event is already finished.', true);
            } else {
                $conflict = EventService::findScheduleConflict(
                    $this->db,
                    (int) $user['id'],
                    $email,
                    $eventId,
                    $ev['event_date'],
                    (int) ($ev['duration_minutes'] ?? 90)
                );

                if ($conflict) {
                    flash(
                        'Schedule conflict: you are already registered for "' . $conflict['title'] . '" (' . fmtDate($conflict['event_date']) . ').',
                        true
                    );
                } else {
                    $this->db->beginTransaction();
                    $takenStmt = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'registered'");
                    $takenStmt->execute([$eventId]);
                    $taken = (int) $takenStmt->fetchColumn();

                    $oldStmt = $this->db->prepare('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ? LIMIT 1');
                    $oldStmt->execute([$eventId, (int) $user['id']]);
                    $old = $oldStmt->fetch();

                    if ($old && in_array($old['status'], ['registered', 'waitlist'], true)) {
                        $this->db->rollBack();
                        flash(
                            $old['status'] === 'waitlist'
                                ? 'You are already on the waitlist for this event.'
                                : 'You are already registered for this event.',
                            true
                        );
                    } else {
                        $nextStatus = $taken >= (int) $ev['capacity'] ? 'waitlist' : 'registered';
                        $now        = date('Y-m-d H:i:s');
                        if ($old) {
                            $this->db->prepare(
                                'UPDATE event_registrations SET participant_name = ?, participant_email = ?, phone = ?, status = ?, reminder_sent_at = NULL, created_at = ? WHERE id = ?'
                            )->execute([$name, $email, $phone, $nextStatus, $now, (int) $old['id']]);
                            $regId = (int) $old['id'];
                        } else {
                            $this->db->prepare(
                                'INSERT INTO event_registrations (event_id, user_id, participant_name, participant_email, phone, status, created_at)
                                 VALUES (?, ?, ?, ?, ?, ?, ?)'
                            )->execute([$eventId, (int) $user['id'], $name, $email, $phone, $nextStatus, $now]);
                            $regId = (int) $this->db->lastInsertId();
                        }

                        $waitPos = 0;
                        if ($nextStatus === 'waitlist') {
                            $posStmt = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'waitlist' AND id <= ?");
                            $posStmt->execute([$eventId, $regId]);
                            $waitPos = (int) $posStmt->fetchColumn();
                        }
                        $this->db->commit();

                        if ($nextStatus === 'waitlist') {
                            flash('This event is full — you are #' . $waitPos . ' on the waitlist! You will be promoted automatically if a seat opens.');
                        } else {
                            flash('Registration confirmed. See you there!');
                        }
                    }
                }
            }
        }
        $this->redirect('events');
    }

    public function mine()
    {
        $this->title = "My registrations | Par'Axis";
        $user        = currentUser();
        $rows        = [];

        if ($user) {
            $stmt = $this->db->prepare(
                'SELECT r.*, e.title AS ev_title, e.event_date AS ev_date, e.location AS ev_location, e.duration_minutes AS ev_duration
                 FROM event_registrations r JOIN events e ON e.id = r.event_id
                 WHERE r.user_id = ? ORDER BY r.id DESC'
            );
            $stmt->execute([(int) $user['id']]);
            $posStmt = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'waitlist' AND (created_at < ? OR (created_at = ? AND id <= ?))");
            foreach ($stmt->fetchAll() as $row) {
                $r          = EventRegistration::fromArray($row)->toArray();
                $r['event'] = [
                    'title'      => $row['ev_title'],
                    'event_date' => $row['ev_date'],
                    'location'   => $row['ev_location'],
                    'duration'   => (int) ($row['ev_duration'] ?? 90),
                ];
                $r['past'] = strtotime($row['ev_date']) < time();
                $r['waitlistPos'] = 0;
                if ($r['status'] === 'waitlist') {
                    $posStmt->execute([$r['event_id'], $r['created_at'], $r['created_at'], $r['id']]);
                    $r['waitlistPos'] = (int) $posStmt->fetchColumn();
                }
                $rows[] = $r;
            }
        }

        $this->render('FrontOffice/my-registrations', ['user' => $user, 'rows' => $rows, 'flash' => takeFlash()]);
    }

    public function cancel()
    {
        $user = currentUser();
        if ($this->isPost()) {
            $this->checkCsrf('my-registrations');
            if ($user) {
                $regId = (int) ($_POST['registration_id'] ?? 0);
                $stmt  = $this->db->prepare(
                    'SELECT r.*, e.event_date FROM event_registrations r LEFT JOIN events e ON e.id = r.event_id WHERE r.id = ? LIMIT 1'
                );
                $stmt->execute([$regId]);
                $r = $stmt->fetch();

                if (!$r || (int) ($r['user_id'] ?? 0) !== (int) $user['id']) {
                    flash('Registration not found in your account.', true);
                } elseif (!in_array($r['status'], ['registered', 'waitlist'], true) || empty($r['event_date']) || strtotime($r['event_date']) < time()) {
                    flash('This registration can no longer be cancelled.', true);
                } else {
                    $wasRegistered = $r['status'] === 'registered';
                    $this->db->prepare("UPDATE event_registrations SET status = 'cancelled' WHERE id = ?")->execute([$regId]);
                    $promoted = $wasRegistered ? EventService::promoteFromWaitlist($this->db, (int) $r['event_id']) : [];
                    if ($promoted) {
                        flash('Registration cancelled — ' . $promoted[0]['participant_name'] . ' was promoted from the waitlist and notified!');
                    } else {
                        flash($wasRegistered ? 'Registration cancelled.' : 'Removed from waitlist.');
                    }
                }
            }
        }
        $this->redirect('my-registrations');
    }
}
