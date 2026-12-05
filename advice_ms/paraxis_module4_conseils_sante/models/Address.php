<?php

require_once __DIR__ . '/Model.php';

/** Entity Address — represents one row of the `addresses` table. */
class Address extends Model
{
    public const MAX_PER_USER = 10;

    public const GOVERNORATES = [
        'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Zaghouan', 'Bizerte', 'Béja',
        'Jendouba', 'Le Kef', 'Siliana', 'Sousse', 'Monastir', 'Mahdia', 'Sfax', 'Kairouan',
        'Kasserine', 'Sidi Bouzid', 'Gabès', 'Medenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kebili',
    ];

    private $id = 0;
    private $userId = 0;
    private $street = '';
    private $city = '';
    private $governorate = '';
    private $postalCode = null;
    private $phone = null;
    private $isDefault = 0;

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getStreet() { return $this->street; }
    public function getCity() { return $this->city; }
    public function getGovernorate() { return $this->governorate; }
    public function getPostalCode() { return $this->postalCode; }
    public function getPhone() { return $this->phone; }
    public function getIsDefault() { return $this->isDefault; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setStreet($street) { $this->street = $street; }
    public function setCity($city) { $this->city = $city; }
    public function setGovernorate($governorate) { $this->governorate = $governorate; }
    public function setPostalCode($postalCode) { $this->postalCode = $postalCode; }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setIsDefault($isDefault) { $this->isDefault = $isDefault; }

    public static function fromArray($row)
    {
        $a = new self();
        $a->setId((int) ($row['id'] ?? 0));
        $a->setUserId((int) ($row['user_id'] ?? 0));
        $a->setStreet((string) ($row['street'] ?? ''));
        $a->setCity((string) ($row['city'] ?? ''));
        $a->setGovernorate((string) ($row['governorate'] ?? ''));
        $a->setPostalCode(isset($row['postal_code']) ? (string) $row['postal_code'] : null);
        $a->setPhone(isset($row['phone']) ? (string) $row['phone'] : null);
        $a->setIsDefault((int) ($row['is_default'] ?? 0));
        return $a;
    }

    public function toArray()
    {
        return [
            'id'          => $this->id,
            'user_id'     => $this->userId,
            'street'      => $this->street,
            'city'        => $this->city,
            'governorate' => $this->governorate,
            'postal_code' => $this->postalCode,
            'phone'       => $this->phone,
            'is_default'  => $this->isDefault,
        ];
    }
}
