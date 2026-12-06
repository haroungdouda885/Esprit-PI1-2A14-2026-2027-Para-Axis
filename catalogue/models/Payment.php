<?php

require_once __DIR__ . '/Model.php';

/** Entity Payment — represents one row of the `payments` table. */
class Payment extends Model
{
    public const STATUSES = ['pending', 'paid', 'failed', 'refunded'];
    public const METHODS  = [
        'card'             => 'Card (simulated payment)',
        'cash_on_delivery' => 'Cash on delivery',
    ];

    private $id = 0;
    private $orderId = 0;
    private $amount = 0.0;
    private $method = 'card';
    private $status = 'pending';
    private $paidAt = null;
    private $refundedAt = null;
    private $transactionReference = null;

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getOrderId() { return $this->orderId; }
    public function getAmount() { return $this->amount; }
    public function getMethod() { return $this->method; }
    public function getStatus() { return $this->status; }
    public function getPaidAt() { return $this->paidAt; }
    public function getRefundedAt() { return $this->refundedAt; }
    public function getTransactionReference() { return $this->transactionReference; }

    public function setId($id) { $this->id = $id; }
    public function setOrderId($orderId) { $this->orderId = $orderId; }
    public function setAmount($amount) { $this->amount = $amount; }
    public function setMethod($method) { $this->method = $method; }
    public function setStatus($status) { $this->status = $status; }
    public function setPaidAt($paidAt) { $this->paidAt = $paidAt; }
    public function setRefundedAt($refundedAt) { $this->refundedAt = $refundedAt; }
    public function setTransactionReference($transactionReference) { $this->transactionReference = $transactionReference; }

    public static function fromArray($row)
    {
        $p = new self();
        $p->setId((int) ($row['id'] ?? 0));
        $p->setOrderId((int) ($row['order_id'] ?? 0));
        $p->setAmount((float) ($row['amount'] ?? 0.0));
        $p->setMethod((string) ($row['method'] ?? 'card'));
        $p->setStatus((string) ($row['status'] ?? 'pending'));
        $p->setPaidAt(isset($row['paid_at']) ? (string) $row['paid_at'] : null);
        $p->setRefundedAt(isset($row['refunded_at']) ? (string) $row['refunded_at'] : null);
        $p->setTransactionReference(isset($row['transaction_reference']) ? (string) $row['transaction_reference'] : null);
        return $p;
    }

    public function toArray()
    {
        return [
            'id'                    => $this->id,
            'order_id'              => $this->orderId,
            'amount'                => $this->amount,
            'method'                => $this->method,
            'status'                => $this->status,
            'paid_at'               => $this->paidAt,
            'refunded_at'           => $this->refundedAt,
            'transaction_reference' => $this->transactionReference,
        ];
    }
}
