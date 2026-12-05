<?php

require_once __DIR__ . '/Model.php';

/** Entity TicketReply — represents one row of the `ticket_replies` table. */
class TicketReply extends Model
{
    private $id = 0;
    private $ticketId = 0;
    private $message = '';
    private $authorRole = 'customer';
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getTicketId() { return $this->ticketId; }
    public function getMessage() { return $this->message; }
    public function getAuthorRole() { return $this->authorRole; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setTicketId($ticketId) { $this->ticketId = $ticketId; }
    public function setMessage($message) { $this->message = $message; }
    public function setAuthorRole($authorRole) { $this->authorRole = $authorRole; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $r = new self();
        $r->setId((int) ($row['id'] ?? 0));
        $r->setTicketId((int) ($row['ticket_id'] ?? 0));
        $r->setMessage((string) ($row['message'] ?? ''));
        $r->setAuthorRole((string) ($row['author_role'] ?? 'customer'));
        $r->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $r;
    }

    public function toArray()
    {
        return [
            'id'          => $this->id,
            'ticket_id'   => $this->ticketId,
            'message'     => $this->message,
            'author_role' => $this->authorRole,
            'created_at'  => $this->createdAt,
        ];
    }
}
