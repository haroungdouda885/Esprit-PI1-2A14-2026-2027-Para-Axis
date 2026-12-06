<?php

require_once __DIR__ . '/Model.php';

/** Entity DonationItem — represents one row of the `donation_items` table. */
class DonationItem extends Model
{
    private $id = 0;
    private $donationId = 0;
    private $productId = 0;
    private $quantity = 0;

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getDonationId() { return $this->donationId; }
    public function getProductId() { return $this->productId; }
    public function getQuantity() { return $this->quantity; }

    public function setId($id) { $this->id = $id; }
    public function setDonationId($donationId) { $this->donationId = $donationId; }
    public function setProductId($productId) { $this->productId = $productId; }
    public function setQuantity($quantity) { $this->quantity = $quantity; }

    public static function fromArray($row)
    {
        $i = new self();
        $i->setId((int) ($row['id'] ?? 0));
        $i->setDonationId((int) ($row['donation_id'] ?? 0));
        $i->setProductId((int) ($row['product_id'] ?? 0));
        $i->setQuantity((int) ($row['quantity'] ?? 0));
        return $i;
    }

    public function toArray()
    {
        return [
            'id'          => $this->id,
            'donation_id' => $this->donationId,
            'product_id'  => $this->productId,
            'quantity'    => $this->quantity,
        ];
    }
}
