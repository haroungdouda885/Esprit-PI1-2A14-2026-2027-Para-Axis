<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/EventRegistration.php';
require_once __DIR__ . '/../services/EventService.php';

/** Back office: view registrations, waitlist promotion, reminders, CSV export. */
class RegistrationsController extends Controller
{
    protected $page   = 'registrations';
    protected $title  = "Registrations | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        EventService::sendDueReminders($this->db);

        [$eventId, $status, $stmt] = $this->queryRegistrations();

        $registrations = [];
        foreach ($stmt->fetchAll() as $row) {
            $r               = EventRegistration::fromArray($row)->toArray();
            $r['event']      = $row['ev_title'] ? ['title' => $row['ev_title'], 'event_date' => $row['ev_date']] : null;
            $registrations[] = $r;
        }

        $events = array_map(
            fn($r) => Event::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM events ORDER BY id ASC')->fetchAll()
        );

        $this->render('BackOffice/registrations', [
            'registrations' => $registrations,
            'events'        => $events,
            'eventId'       => $eventId,
            'status'        => $status,
            'flash'         => takeFlash(),
        ]);
    }

    public function toggle()
    {
        if ($this->isPost()) {
            $this->checkCsrf('registrations', $this->filters());
            $regId = (int) ($_POST['registration_id'] ?? 0);
            $stmt  = $this->db->prepare(
                'SELECT r.*, e.capacity, e.event_date, e.duration_minutes
                 FROM event_registrations r LEFT JOIN events e ON e.id = r.event_id WHERE r.id = ? LIMIT 1'
            );
            $stmt->execute([$regId]);
            $r = $stmt->fetch();

            if ($r) {
                $wasRegistered = $r['status'] === 'registered';
                $next          = $wasRegistered ? 'cancelled' : 'registered';

                if ($next === 'registered') {
                    // Check schedule overlap before activating/re-registering
                    if (!empty($r['event_date'])) {
                        $conflict = EventService::findScheduleConflict(
                            $this->db,
                            (int) ($r['user_id'] ?? 0),
                            (string) $r['participant_email'],
                            (int) $r['event_id'],
                            (string) $r['event_date'],
                            (int) ($r['duration_minutes'] ?? 90)
                        );
                        if ($conflict) {
                            flash('Schedule conflict with "' . $conflict['title'] . '" (' . fmtDate($conflict['event_date']) . ').', true);
                            $this->redirect('registrations', $this->filters());
                        }
                    }

                    if ($r['capacity'] !== null) {
                        $tStmt = $this->db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'registered'");
                        $tStmt->execute([(int) $r['event_id']]);
                        if ((int) $tStmt->fetchColumn() >= (int) $r['capacity']) {
                            $next = 'waitlist';
                        }
                    }
                }

                $this->db->prepare('UPDATE event_registrations SET status = ? WHERE id = ?')->execute([$next, $regId]);

                if ($wasRegistered && $next === 'cancelled') {
                    $promoted = EventService::promoteFromWaitlist($this->db, (int) $r['event_id']);
                    if ($promoted) {
                        flash('Registration cancelled & ' . $promoted[0]['participant_name'] . ' promoted from waitlist!');
                        $this->redirect('registrations', $this->filters());
                    }
                }
                flash('Registration updated (' . $next . ')');
            }
        }
        $this->redirect('registrations', $this->filters());
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('registrations', $this->filters());
            $id = (int) ($_POST['registration_id'] ?? 0);
            $s  = $this->db->prepare('SELECT event_id, status FROM event_registrations WHERE id = ? LIMIT 1');
            $s->execute([$id]);
            $row = $s->fetch();
            $this->db->prepare('DELETE FROM event_registrations WHERE id = ?')->execute([$id]);
            if ($row && $row['status'] === 'registered') {
                EventService::promoteFromWaitlist($this->db, (int) $row['event_id']);
            }
            flash('Registration deleted');
        }
        $this->redirect('registrations', $this->filters());
    }

    /** Exports filtered event registrations as a UTF-8 CSV file. */
    public function exportCsv()
    {
        [$eventId, $status, $stmt] = $this->queryRegistrations();
        $rows = $stmt->fetchAll();

        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        $filename = 'event-registrations-' . ($eventId ? 'event-' . $eventId . '-' : '') . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
        fputcsv($out, ['ID', 'Event', 'Event Date', 'Participant Name', 'Email', 'Phone', 'Status', 'Reminder Sent', 'Registered At']);

        foreach ($rows as $row) {
            fputcsv($out, [
                (int) $row['id'],
                self::csvSafe($row['ev_title'] ?? ''),
                $row['ev_date'] ?? '',
                self::csvSafe($row['participant_name'] ?? ''),
                self::csvSafe($row['participant_email'] ?? ''),
                self::csvSafe($row['phone'] ?? ''),
                $row['status'] ?? '',
                $row['reminder_sent_at'] ?? '',
                $row['created_at'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    private function queryRegistrations()
    {
        $eventId = (int) ($_GET['event'] ?? 0);
        $status  = $_GET['status'] ?? 'All';
        if (!in_array($status, ['All', 'registered', 'waitlist', 'cancelled'], true)) {
            $status = 'All';
        }

        $where  = [];
        $params = [];
        if ($eventId) {
            $where[]  = 'r.event_id = ?';
            $params[] = $eventId;
        }
        if ($status !== 'All') {
            $where[]  = 'r.status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT r.*, e.title AS ev_title, e.event_date AS ev_date
                FROM event_registrations r LEFT JOIN events e ON e.id = r.event_id'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY r.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [$eventId, $status, $stmt];
    }

    private static function csvSafe($val)
    {
        $str = (string) $val;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    private function filters()
    {
        return array_filter([
            'event'  => (int) ($_POST['event'] ?? 0) ?: null,
            'status' => ($_POST['status'] ?? 'All') !== 'All' ? $_POST['status'] : null,
        ]);
    }
}
