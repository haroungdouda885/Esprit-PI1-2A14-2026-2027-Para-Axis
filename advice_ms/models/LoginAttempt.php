<?php

require_once __DIR__ . '/Model.php';

/** Entity LoginAttempt — represents one row of the `login_attempts` table. */
class LoginAttempt extends Model
{
    private $id = 0;
    private $email = '';
    private $ipAddress = '';
    private $attemptedAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getEmail() { return $this->email; }
    public function getIpAddress() { return $this->ipAddress; }
    public function getAttemptedAt() { return $this->attemptedAt; }

    public function setId($id) { $this->id = $id; }
    public function setEmail($email) { $this->email = $email; }
    public function setIpAddress($ipAddress) { $this->ipAddress = $ipAddress; }
    public function setAttemptedAt($attemptedAt) { $this->attemptedAt = $attemptedAt; }

    public static function fromArray($row)
    {
        $l = new self();
        $l->setId((int) ($row['id'] ?? 0));
        $l->setEmail((string) ($row['email'] ?? ''));
        $l->setIpAddress((string) ($row['ip_address'] ?? ''));
        $l->setAttemptedAt((string) ($row['attempted_at'] ?? ''));
        return $l;
    }

    public function toArray()
    {
        return [
            'id'           => $this->id,
            'email'        => $this->email,
            'ip_address'   => $this->ipAddress,
            'attempted_at' => $this->attemptedAt,
        ];
    }
}
