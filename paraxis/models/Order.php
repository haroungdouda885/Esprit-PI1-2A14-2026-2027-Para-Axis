<?php

require_once __DIR__ . '/Model.php';

/** Entity Order — represents one row of the `orders` table. */
class Order extends Model
{
    public const STATUSES    = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    public const CANCELLABLE = ['pending', 'processing'];

    private $id = 0;
    private $userId = null;
    private $customerName = '';
    private $customerEmail = '';
    private $shippingAddress = '';
    private $total = 0.0;
    private $status = 'pending';
    private $createdAt = '';
    private $cancelledAt = null;

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getCustomerName() { return $this->customerName; }
    public function getCustomerEmail() { return $this->customerEmail; }
    public function getShippingAddress() { return $this->shippingAddress; }
    public function getTotal() { return $this->total; }
    public function getStatus() { return $this->status; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getCancelledAt() { return $this->cancelledAt; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setCustomerName($customerName) { $this->customerName = $customerName; }
    public function setCustomerEmail($customerEmail) { $this->customerEmail = $customerEmail; }
    public function setShippingAddress($shippingAddress) { $this->shippingAddress = $shippingAddress; }
    public function setTotal($total) { $this->total = $total; }
    public function setStatus($status) { $this->status = $status; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }
    public function setCancelledAt($cancelledAt) { $this->cancelledAt = $cancelledAt; }

    public static function fromArray($row)
    {
        $o = new self();
        $o->setId((int) ($row['id'] ?? 0));
        $o->setUserId(isset($row['user_id']) ? (int) $row['user_id'] : null);
        $o->setCustomerName((string) ($row['customer_name'] ?? ''));
        $o->setCustomerEmail((string) ($row['customer_email'] ?? ''));
        $o->setShippingAddress((string) ($row['shipping_address'] ?? ''));
        $o->setTotal((float) ($row['total'] ?? 0.0));
        $o->setStatus((string) ($row['status'] ?? 'pending'));
        $o->setCreatedAt((string) ($row['created_at'] ?? ''));
        $o->setCancelledAt(isset($row['cancelled_at']) ? (string) $row['cancelled_at'] : null);
        return $o;
    }

    public function toArray()
    {
        return [
            'id'               => $this->id,
            'user_id'          => $this->userId,
            'customer_name'    => $this->customerName,
            'customer_email'   => $this->customerEmail,
            'shipping_address' => $this->shippingAddress,
            'total'            => $this->total,
            'status'           => $this->status,
            'created_at'       => $this->createdAt,
            'cancelled_at'     => $this->cancelledAt,
        ];
    }
}
