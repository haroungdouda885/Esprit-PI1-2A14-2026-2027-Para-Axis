<?php

require_once __DIR__ . '/Model.php';

/** Entity OrderLine — represents one row of the `order_lines` table. */
class OrderLine extends Model
{
    private $id = 0;
    private $orderId = 0;
    private $productId = null;
    private $productName = '';
    private $unitPrice = 0.0;
    private $quantity = 0;
    private $lineTotal = 0.0;

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getOrderId() { return $this->orderId; }
    public function getProductId() { return $this->productId; }
    public function getProductName() { return $this->productName; }
    public function getUnitPrice() { return $this->unitPrice; }
    public function getQuantity() { return $this->quantity; }
    public function getLineTotal() { return $this->lineTotal; }

    public function setId($id) { $this->id = $id; }
    public function setOrderId($orderId) { $this->orderId = $orderId; }
    public function setProductId($productId) { $this->productId = $productId; }
    public function setProductName($productName) { $this->productName = $productName; }
    public function setUnitPrice($unitPrice) { $this->unitPrice = $unitPrice; }
    public function setQuantity($quantity) { $this->quantity = $quantity; }
    public function setLineTotal($lineTotal) { $this->lineTotal = $lineTotal; }

    public static function fromArray($row)
    {
        $l = new self();
        $l->setId((int) ($row['id'] ?? 0));
        $l->setOrderId((int) ($row['order_id'] ?? 0));
        $l->setProductId(isset($row['product_id']) ? (int) $row['product_id'] : null);
        $l->setProductName((string) ($row['product_name'] ?? ''));
        $l->setUnitPrice((float) ($row['unit_price'] ?? 0.0));
        $l->setQuantity((int) ($row['quantity'] ?? 0));
        $l->setLineTotal((float) ($row['line_total'] ?? 0.0));
        return $l;
    }

    public function toArray()
    {
        return [
            'id'           => $this->id,
            'order_id'     => $this->orderId,
            'product_id'   => $this->productId,
            'product_name' => $this->productName,
            'unit_price'   => $this->unitPrice,
            'quantity'     => $this->quantity,
            'line_total'   => $this->lineTotal,
        ];
    }
}
