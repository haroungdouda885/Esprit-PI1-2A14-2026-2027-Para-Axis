<?php

require_once __DIR__ . '/Model.php';

/** Entity AuthToken — represents one row of the `auth_tokens` table. */
class AuthToken extends Model
{
    private $id = 0;
    private $userId = 0;
    private $selector = '';
    private $tokenHash = '';
    private $expiresAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getSelector() { return $this->selector; }
    public function getTokenHash() { return $this->tokenHash; }
    public function getExpiresAt() { return $this->expiresAt; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setSelector($selector) { $this->selector = $selector; }
    public function setTokenHash($tokenHash) { $this->tokenHash = $tokenHash; }
    public function setExpiresAt($expiresAt) { $this->expiresAt = $expiresAt; }

    public static function fromArray($row)
    {
        $t = new self();
        $t->setId((int) ($row['id'] ?? 0));
        $t->setUserId((int) ($row['user_id'] ?? 0));
        $t->setSelector((string) ($row['selector'] ?? ''));
        $t->setTokenHash((string) ($row['token_hash'] ?? ''));
        $t->setExpiresAt((string) ($row['expires_at'] ?? ''));
        return $t;
    }

    public function toArray()
    {
        return [
            'id'         => $this->id,
            'user_id'    => $this->userId,
            'selector'   => $this->selector,
            'token_hash' => $this->tokenHash,
            'expires_at' => $this->expiresAt,
        ];
    }
}
