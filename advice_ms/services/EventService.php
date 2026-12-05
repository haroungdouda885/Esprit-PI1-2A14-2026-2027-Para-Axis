<?php

require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/Mailer.php';

/**
 * Events & workshops business logic:
 * - Schedule overlap prevention (no double-booking at the same time)
 * - FIFO waitlist promotion with email notification when a seat opens
 * - Day-before email reminders for upcoming registered participants
 */
class EventService
{
    /**
     * Returns conflicting event row if the user/email is already registered or waitlisted
     * for another event whose time window overlaps [$eventDate, $eventDate + $durationMinutes].
     */
    public static function findScheduleConflict(PDO $db, $userId, $email, $targetEventId, $eventDate, $durationMinutes = 90)
    {
        $targetStart = strtotime((string) $eventDate);
        if (!$targetStart) {
            return null;
        }
        $targetEnd = $targetStart + max(15, (int) $durationMinutes) * 60;

        $stmt = $db->prepare(
            "SELECT r.status AS reg_status, e.id, e.title, e.event_date, e.duration_minutes
             FROM event_registrations r
             JOIN events e ON e.id = r.event_id
             WHERE e.id <> ?
               AND e.active = 1
               AND r.status IN ('registered', 'waitlist')
               AND (r.user_id = ? OR LOWER(r.participant_email) = LOWER(?))"
        );
        $stmt->execute([(int) $targetEventId, (int) $userId, trim((string) $email)]);

        foreach ($stmt->fetchAll() as $row) {
            $otherStart = strtotime((string) $row['event_date']);
            if (!$otherStart) {
                continue;
            }
            $otherEnd = $otherStart + max(15, (int) ($row['duration_minutes'] ?? 90)) * 60;
            if ($otherStart < $targetEnd && $otherEnd > $targetStart) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Promotes oldest waitlisted participants (FIFO) while seats are available and sends email notifications.
     */
    public static function promoteFromWaitlist(PDO $db, $eventId)
    {
        $evStmt = $db->prepare('SELECT * FROM events WHERE id = ? AND active = 1 LIMIT 1');
        $evStmt->execute([(int) $eventId]);
        $event = $evStmt->fetch();
        if (!$event || strtotime((string) $event['event_date']) < time()) {
            return [];
        }

        $takenStmt = $db->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'registered'");
        $takenStmt->execute([(int) $eventId]);
        $taken = (int) $takenStmt->fetchColumn();

        $freeSeats = (int) $event['capacity'] - $taken;
        if ($freeSeats <= 0) {
            return [];
        }

        $waitStmt = $db->prepare(
            "SELECT * FROM event_registrations
             WHERE event_id = ? AND status = 'waitlist'
             ORDER BY created_at ASC, id ASC
             LIMIT " . (int) $freeSeats
        );
        $waitStmt->execute([(int) $eventId]);
        $promoted = [];

        $upd = $db->prepare("UPDATE event_registrations SET status = 'registered' WHERE id = ?");
        foreach ($waitStmt->fetchAll() as $w) {
            $upd->execute([(int) $w['id']]);
            $promoted[] = $w;

            $link = baseUrl() . '/index.php?action=my-registrations';
            Mailer::send(
                $w['participant_email'],
                "Par'Axis — Seat confirmed for " . $event['title'],
                Mailer::template(
                    'Good news! You are off the waitlist',
                    'Hello ' . $w['participant_name'] . ', a seat became available for "' . $event['title'] . '" on '
                        . fmtDate($event['event_date']) . ' at ' . $event['location'] . '. Your registration is now confirmed!',
                    'View my registrations',
                    $link
                )
            );
        }

        return $promoted;
    }

    /**
     * Sends reminder emails to confirmed participants whose event takes place tomorrow (within next 24h or next calendar day).
     */
    public static function sendDueReminders(PDO $db)
    {
        $rows = $db->query(
            "SELECT r.id AS reg_id, r.participant_name, r.participant_email,
                    e.id AS event_id, e.title, e.event_date, e.location
             FROM event_registrations r
             JOIN events e ON e.id = r.event_id
             WHERE e.active = 1
               AND r.status = 'registered'
               AND r.reminder_sent_at IS NULL
               AND e.event_date > NOW()
               AND (e.event_date <= DATE_ADD(NOW(), INTERVAL 24 HOUR) OR DATE(e.event_date) = DATE_ADD(CURDATE(), INTERVAL 1 DAY))"
        )->fetchAll();

        $sent = 0;
        $upd  = $db->prepare('UPDATE event_registrations SET reminder_sent_at = ? WHERE id = ?');
        $now  = date('Y-m-d H:i:s');
        $link = baseUrl() . '/index.php?action=my-registrations';

        foreach ($rows as $row) {
            $ok = Mailer::send(
                $row['participant_email'],
                "Reminder: \"" . $row['title'] . "\" is tomorrow!",
                Mailer::template(
                    'Event reminder for tomorrow',
                    'Hello ' . $row['participant_name'] . ', this is a friendly reminder that "' . $row['title']
                        . '" takes place on ' . fmtDate($row['event_date']) . ' at ' . $row['location'] . '. We look forward to seeing you!',
                    'See my registration',
                    $link
                )
            );
            // Mark processed so reminders are never duplicated on every page refresh
            $upd->execute([$now, (int) $row['reg_id']]);
            if ($ok || config('mail.driver') === 'log') {
                $sent++;
            }
        }

        return $sent;
    }
}
