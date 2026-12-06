<?php

require_once __DIR__ . '/Model.php';

/** Entity Donation — represents one row of the `donations` table. */
class Donation extends Model
{
    public const TYPES       = ['money' => 'Money', 'product' => 'Products'];
    public const STATUSES    = ['pending', 'confirmed', 'delivered', 'cancelled'];
    public const COUNTED     = ['confirmed', 'delivered'];
    public const CANCELLABLE = ['pending'];
    public const PILLS       = ['pending' => 'pending', 'confirmed' => 'processing', 'delivered' => 'delivered', 'cancelled' => 'shipped'];

    private $id = 0;
    private $userId = null;
    private $associationId = 0;
    private $donorName = '';
    private $donorEmail = '';
    private $type = 'money';
    private $amount = 0.0;
    private $message = '';
    private $anonymous = 0;
    private $status = 'pending';
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getAssociationId() { return $this->associationId; }
    public function getDonorName() { return $this->donorName; }
    public function getDonorEmail() { return $this->donorEmail; }
    public function getType() { return $this->type; }
    public function getAmount() { return $this->amount; }
    public function getMessage() { return $this->message; }
    public function getAnonymous() { return $this->anonymous; }
    public function getStatus() { return $this->status; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setAssociationId($associationId) { $this->associationId = $associationId; }
    public function setDonorName($donorName) { $this->donorName = $donorName; }
    public function setDonorEmail($donorEmail) { $this->donorEmail = $donorEmail; }
    public function setType($type) { $this->type = $type; }
    public function setAmount($amount) { $this->amount = $amount; }
    public function setMessage($message) { $this->message = $message; }
    public function setAnonymous($anonymous) { $this->anonymous = $anonymous; }
    public function setStatus($status) { $this->status = $status; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $d = new self();
        $d->setId((int) ($row['id'] ?? 0));
        $d->setUserId(isset($row['user_id']) ? (int) $row['user_id'] : null);
        $d->setAssociationId((int) ($row['association_id'] ?? 0));
        $d->setDonorName((string) ($row['donor_name'] ?? ''));
        $d->setDonorEmail((string) ($row['donor_email'] ?? ''));
        $d->setType((string) ($row['type'] ?? 'money'));
        $d->setAmount((float) ($row['amount'] ?? 0.0));
        $d->setMessage((string) ($row['message'] ?? ''));
        $d->setAnonymous((int) ($row['anonymous'] ?? 0));
        $d->setStatus((string) ($row['status'] ?? 'pending'));
        $d->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $d;
    }

    public function toArray()
    {
        return [
            'id'             => $this->id,
            'user_id'        => $this->userId,
            'association_id' => $this->associationId,
            'donor_name'     => $this->donorName,
            'donor_email'    => $this->donorEmail,
            'type'           => $this->type,
            'amount'         => $this->amount,
            'message'        => $this->message,
            'anonymous'      => $this->anonymous,
            'status'         => $this->status,
            'created_at'     => $this->createdAt,
        ];
    }
}
