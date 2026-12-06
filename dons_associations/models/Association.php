<?php

require_once __DIR__ . '/Model.php';

/** Entity Association — represents one row of the `associations` table. */
class Association extends Model
{
    private $id = 0;
    private $categoryId = 0;
    private $name = '';
    private $description = '';
    private $email = '';
    private $phone = '';
    private $address = '';
    private $logo = '';
    private $goalAmount = 1000.0;
    private $active = 1;
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getCategoryId() { return $this->categoryId; }
    public function getName() { return $this->name; }
    public function getDescription() { return $this->description; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }
    public function getAddress() { return $this->address; }
    public function getLogo() { return $this->logo; }
    public function getGoalAmount() { return $this->goalAmount; }
    public function getActive() { return $this->active; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setCategoryId($categoryId) { $this->categoryId = $categoryId; }
    public function setName($name) { $this->name = $name; }
    public function setDescription($description) { $this->description = $description; }
    public function setEmail($email) { $this->email = $email; }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setAddress($address) { $this->address = $address; }
    public function setLogo($logo) { $this->logo = $logo; }
    public function setGoalAmount($goalAmount) { $this->goalAmount = max(1.0, (float) $goalAmount); }
    public function setActive($active) { $this->active = $active; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $a = new self();
        $a->setId((int) ($row['id'] ?? 0));
        $a->setCategoryId((int) ($row['category_id'] ?? 0));
        $a->setName((string) ($row['name'] ?? ''));
        $a->setDescription((string) ($row['description'] ?? ''));
        $a->setEmail((string) ($row['email'] ?? ''));
        $a->setPhone((string) ($row['phone'] ?? ''));
        $a->setAddress((string) ($row['address'] ?? ''));
        $a->setLogo((string) ($row['logo'] ?? ''));
        $a->setGoalAmount((float) ($row['goal_amount'] ?? 1000.0));
        $a->setActive((int) ($row['active'] ?? 1));
        $a->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $a;
    }

    public function toArray()
    {
        return [
            'id'          => $this->id,
            'category_id' => $this->categoryId,
            'name'        => $this->name,
            'description' => $this->description,
            'email'       => $this->email,
            'phone'       => $this->phone,
            'address'     => $this->address,
            'logo'        => $this->logo,
            'goal_amount' => $this->goalAmount,
            'active'      => $this->active,
            'created_at'  => $this->createdAt,
        ];
    }
}
