<?php

require_once __DIR__ . '/Model.php';

/** Entity PasswordReset — represents one row of the `password_resets` table. */
class PasswordReset extends Model
{
    private $id = 0;
    private $userId = 0;
    private $tokenHash = '';
    private $expiresAt = '';
    private $used = 0;

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getTokenHash() { return $this->tokenHash; }
    public function getExpiresAt() { return $this->expiresAt; }
    public function getUsed() { return $this->used; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setTokenHash($tokenHash) { $this->tokenHash = $tokenHash; }
    public function setExpiresAt($expiresAt) { $this->expiresAt = $expiresAt; }
    public function setUsed($used) { $this->used = $used; }

    public static function fromArray($row)
    {
        $r = new self();
        $r->setId((int) ($row['id'] ?? 0));
        $r->setUserId((int) ($row['user_id'] ?? 0));
        $r->setTokenHash((string) ($row['token_hash'] ?? ''));
        $r->setExpiresAt((string) ($row['expires_at'] ?? ''));
        $r->setUsed((int) ($row['used'] ?? 0));
        return $r;
    }

    public function toArray()
    {
        return [
            'id'         => $this->id,
            'user_id'    => $this->userId,
            'token_hash' => $this->tokenHash,
            'expires_at' => $this->expiresAt,
            'used'       => $this->used,
        ];
    }
}
