<?php

require_once __DIR__ . '/Model.php';

/** Entity EventRegistration — represents one row of the `event_registrations` table. */
class EventRegistration extends Model
{
    public const STATUSES = ['registered', 'waitlist', 'cancelled'];

    private $id = 0;
    private $eventId = 0;
    private $userId = null;
    private $participantName = '';
    private $participantEmail = '';
    private $phone = '';
    private $status = 'registered';
    private $reminderSentAt = null;
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getEventId() { return $this->eventId; }
    public function getUserId() { return $this->userId; }
    public function getParticipantName() { return $this->participantName; }
    public function getParticipantEmail() { return $this->participantEmail; }
    public function getPhone() { return $this->phone; }
    public function getStatus() { return $this->status; }
    public function getReminderSentAt() { return $this->reminderSentAt; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setEventId($eventId) { $this->eventId = $eventId; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setParticipantName($participantName) { $this->participantName = $participantName; }
    public function setParticipantEmail($participantEmail) { $this->participantEmail = $participantEmail; }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setStatus($status) { $this->status = $status; }
    public function setReminderSentAt($reminderSentAt) { $this->reminderSentAt = $reminderSentAt; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $r = new self();
        $r->setId((int) ($row['id'] ?? 0));
        $r->setEventId((int) ($row['event_id'] ?? 0));
        $r->setUserId(isset($row['user_id']) ? (int) $row['user_id'] : null);
        $r->setParticipantName((string) ($row['participant_name'] ?? ''));
        $r->setParticipantEmail((string) ($row['participant_email'] ?? ''));
        $r->setPhone((string) ($row['phone'] ?? ''));
        $r->setStatus((string) ($row['status'] ?? 'registered'));
        $r->setReminderSentAt($row['reminder_sent_at'] ?? null);
        $r->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $r;
    }

    public function toArray()
    {
        return [
            'id'                => $this->id,
            'event_id'          => $this->eventId,
            'user_id'           => $this->userId,
            'participant_name'  => $this->participantName,
            'participant_email' => $this->participantEmail,
            'phone'             => $this->phone,
            'status'            => $this->status,
            'reminder_sent_at'  => $this->reminderSentAt,
            'created_at'        => $this->createdAt,
        ];
    }
}
