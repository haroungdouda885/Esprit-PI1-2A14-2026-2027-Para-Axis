<?php

require_once __DIR__ . '/Model.php';

/**
 * Entity User — represents one row of the `users` table.
 * Pure entity: private attributes, getters/setters, fromArray(). No SQL.
 */
class User extends Model
{
    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private $id = 0;
    private $name = '';
    private $email = '';
    private $phone = null;
    private $passwordHash = '';
    private $role = 'customer';
    private $isVerified = 0;
    private $verifyToken = null;
    private $isBlocked = 0;
    private $createdAt = '';

    // ------------------------------------------------------------
    // CONSTRUCTOR
    // ------------------------------------------------------------
    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }
    public function getPasswordHash() { return $this->passwordHash; }
    public function getRole() { return $this->role; }
    public function getIsVerified() { return $this->isVerified; }
    public function getVerifyToken() { return $this->verifyToken; }
    public function getIsBlocked() { return $this->isBlocked; }
    public function getCreatedAt() { return $this->createdAt; }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setEmail($email) { $this->email = $email; }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setPasswordHash($passwordHash) { $this->passwordHash = $passwordHash; }
    public function setRole($role) { $this->role = $role; }
    public function setIsVerified($isVerified) { $this->isVerified = $isVerified; }
    public function setVerifyToken($verifyToken) { $this->verifyToken = $verifyToken; }
    public function setIsBlocked($isBlocked) { $this->isBlocked = $isBlocked; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    // ------------------------------------------------------------
    // CONVERT ARRAY TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray($row)
    {
        $u = new self();
        $u->setId((int) ($row['id'] ?? 0));
        $u->setName((string) ($row['name'] ?? ''));
        $u->setEmail((string) ($row['email'] ?? ''));
        $u->setPhone(isset($row['phone']) ? (string) $row['phone'] : null);
        $u->setPasswordHash((string) ($row['password_hash'] ?? ''));
        $u->setRole((string) ($row['role'] ?? 'customer'));
        $u->setIsVerified((int) ($row['is_verified'] ?? 0));
        $u->setVerifyToken(isset($row['verify_token']) ? (string) $row['verify_token'] : null);
        $u->setIsBlocked((int) ($row['is_blocked'] ?? 0));
        $u->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $u;
    }

    public function toArray()
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'email'         => $this->email,
            'phone'         => $this->phone,
            'password_hash' => $this->passwordHash,
            'role'          => $this->role,
            'is_verified'   => $this->isVerified,
            'verify_token'  => $this->verifyToken,
            'is_blocked'    => $this->isBlocked,
            'created_at'    => $this->createdAt,
        ];
    }
}
