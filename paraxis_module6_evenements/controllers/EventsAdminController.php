<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../services/EventService.php';

/** Back office: events list + statistics, create / edit / delete an event, reminders. */
class EventsAdminController extends Controller
{
    protected $page   = 'events-admin';
    protected $title  = "Events | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $autoSent = EventService::sendDueReminders($this->db);

        $rows = $this->db->query(
            "SELECT e.*,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS taken,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'waitlist') AS waitlist
             FROM events e ORDER BY e.event_date DESC"
        )->fetchAll();

        $events = [];
        foreach ($rows as $row) {
            $ev       = Event::fromArray($row)->toArray();
            $taken    = (int) ($row['taken'] ?? 0);
            $waitlist = (int) ($row['waitlist'] ?? 0);
            $isPast   = strtotime($ev['event_date']) < time();
            if ((int) $ev['active'] !== 1) {
                $status = ['Hidden', 'shipped'];
            } elseif ($isPast) {
                $status = ['Finished', 'shipped'];
            } else {
                $status = $taken >= (int) $ev['capacity'] ? ['Full', 'pending'] : ['Open', 'delivered'];
            }
            $ev['taken']    = $taken;
            $ev['waitlist'] = $waitlist;
            $ev['status']   = $status;
            $events[]       = $ev;
        }

        $regRow = $this->db->query(
            "SELECT SUM(status = 'registered') AS taken, SUM(status = 'waitlist') AS waitlist, COUNT(*) AS total FROM event_registrations"
        )->fetch();
        $taken     = (int) ($regRow['taken'] ?? 0);
        $waitTotal = (int) ($regRow['waitlist'] ?? 0);
        $totalReg  = (int) ($regRow['total'] ?? 0);
        $seats     = array_sum(array_map(fn($e) => (int) $e['capacity'], $events));

        $stats = [
            'events'    => count($events),
            'finished'  => count(array_filter($events, fn($e) => strtotime($e['event_date']) < time())),
            'upcoming'  => count(array_filter($events, fn($e) => (int) $e['active'] === 1 && strtotime($e['event_date']) >= time())),
            'taken'     => $taken,
            'waitlist'  => $waitTotal,
            'cancelled' => max(0, $totalReg - $taken - $waitTotal),
            'seats'     => $seats,
            'filled'    => $seats ? round($taken / $seats * 100) : 0,
        ];

        $edit = null;
        if (isset($_GET['edit'])) {
            $es = $this->db->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
            $es->execute([(int) $_GET['edit']]);
            if ($er = $es->fetch()) {
                $edit               = Event::fromArray($er)->toArray();
                $edit['event_date'] = date('Y-m-d\TH:i', strtotime($edit['event_date']));
            }
        }

        $flash = takeFlash();
        if (!$flash && $autoSent > 0) {
            $flash = ['message' => $autoSent . ' day-before reminder email(s) automatically sent.', 'error' => false];
        }

        $this->render('BackOffice/events-admin', [
            'events' => $events,
            'stats'  => $stats,
            'edit'   => $edit,
            'flash'  => $flash,
        ]);
    }

    public function save()
    {
        if ($this->isPost()) {
            $id = (int) ($_POST['event_id'] ?? 0);
            $this->checkCsrf('events-admin', $id ? ['edit' => $id] : []);

            $data = [
                'title'            => trim($_POST['title'] ?? ''),
                'description'      => trim($_POST['description'] ?? ''),
                'location'         => trim($_POST['location'] ?? ''),
                'event_date'       => trim($_POST['event_date'] ?? ''),
                'duration_minutes' => max(15, (int) ($_POST['duration_minutes'] ?? 90)),
                'capacity'         => (int) ($_POST['capacity'] ?? 0),
                'active'           => isset($_POST['active']) ? 1 : 0,
            ];

            if ($data['title'] === '' || $data['location'] === '' || !strtotime($data['event_date']) || $data['capacity'] < 1) {
                flash('Please fill in the title, location, date and a capacity of at least 1.', true);
                $this->redirect('events-admin', $id ? ['edit' => $id] : []);
            }

            if ($id) {
                $tStmt = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'registered'");
                $tStmt->execute([$id]);
                $taken = (int) $tStmt->fetchColumn();
                if ($data['capacity'] < $taken) {
                    flash('Capacity cannot be lower than the ' . $taken . ' seats already taken.', true);
                    $this->redirect('events-admin', ['edit' => $id]);
                }
            }

            $sqlDate = date('Y-m-d H:i:s', strtotime($data['event_date']));
            $chk     = $id ? $this->db->prepare('SELECT id FROM events WHERE id = ? LIMIT 1') : null;
            if ($chk) {
                $chk->execute([$id]);
            }
            if ($chk && $chk->fetch()) {
                $this->db->prepare(
                    'UPDATE events SET title = ?, description = ?, location = ?, event_date = ?, duration_minutes = ?, capacity = ?, active = ? WHERE id = ?'
                )->execute([
                    $data['title'], $data['description'], $data['location'], $sqlDate,
                    $data['duration_minutes'], $data['capacity'], $data['active'], $id,
                ]);
                $promoted = EventService::promoteFromWaitlist($this->db, $id);
                flash($promoted
                    ? 'Event saved & ' . count($promoted) . ' waitlisted participant(s) promoted!'
                    : 'Event saved');
            } else {
                $this->db->prepare(
                    'INSERT INTO events (title, description, location, event_date, duration_minutes, capacity, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $data['title'], $data['description'], $data['location'], $sqlDate,
                    $data['duration_minutes'], $data['capacity'], $data['active'], date('Y-m-d H:i:s'),
                ]);
                flash('Event saved');
            }
        }
        $this->redirect('events-admin');
    }

    public function sendReminders()
    {
        if ($this->isPost()) {
            $this->checkCsrf('events-admin');
            $count = EventService::sendDueReminders($this->db);
            flash($count > 0
                ? $count . ' day-before reminder email(s) sent (saved in storage/mails/).'
                : 'No pending day-before reminders due right now.');
        }
        $this->redirect('events-admin');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('events-admin');
            $id = (int) ($_POST['event_id'] ?? 0);
            $this->db->prepare('DELETE FROM events WHERE id = ?')->execute([$id]);
            flash('Event deleted');
        }
        $this->redirect('events-admin');
    }
}
