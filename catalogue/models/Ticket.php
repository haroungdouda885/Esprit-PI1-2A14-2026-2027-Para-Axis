<?php

require_once __DIR__ . '/Model.php';

/** Entity Ticket — represents one row of the `tickets` table. */
class Ticket extends Model
{
    public const ISSUE_TYPES = [
        'general'           => 'General question',
        'product_advice'    => 'Product advice',
        'order_delivery'    => 'Order & delivery issue',
        'product_quality'   => 'Damaged / defective product',
        'refund_payment'    => 'Refund / billing issue',
        'urgent_incident'   => 'Urgent incident / skin reaction',
    ];

    public const PRIORITIES = [
        'low'    => 'Low',
        'normal' => 'Normal',
        'high'   => 'High',
        'urgent' => 'Urgent',
    ];

    private $id = 0;
    private $userId = null;
    private $productId = null;
    private $customerName = '';
    private $customerEmail = '';
    private $issueType = 'general';
    private $priority = 'normal';
    private $subject = '';
    private $message = '';
    private $status = 'open';
    private $answeredAt = null;
    private $closedAt = null;
    private $autoClosed = 0;
    private $reviewToken = null;
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getProductId() { return $this->productId; }
    public function getCustomerName() { return $this->customerName; }
    public function getCustomerEmail() { return $this->customerEmail; }
    public function getIssueType() { return $this->issueType; }
    public function getPriority() { return $this->priority; }
    public function getSubject() { return $this->subject; }
    public function getMessage() { return $this->message; }
    public function getStatus() { return $this->status; }
    public function getAnsweredAt() { return $this->answeredAt; }
    public function getClosedAt() { return $this->closedAt; }
    public function getAutoClosed() { return $this->autoClosed; }
    public function getReviewToken() { return $this->reviewToken; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setProductId($productId) { $this->productId = $productId; }
    public function setCustomerName($customerName) { $this->customerName = $customerName; }
    public function setCustomerEmail($customerEmail) { $this->customerEmail = $customerEmail; }
    public function setIssueType($issueType) { $this->issueType = $issueType; }
    public function setPriority($priority) { $this->priority = $priority; }
    public function setSubject($subject) { $this->subject = $subject; }
    public function setMessage($message) { $this->message = $message; }
    public function setStatus($status) { $this->status = $status; }
    public function setAnsweredAt($answeredAt) { $this->answeredAt = $answeredAt; }
    public function setClosedAt($closedAt) { $this->closedAt = $closedAt; }
    public function setAutoClosed($autoClosed) { $this->autoClosed = $autoClosed; }
    public function setReviewToken($reviewToken) { $this->reviewToken = $reviewToken; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $t = new self();
        $t->setId((int) ($row['id'] ?? 0));
        $t->setUserId(isset($row['user_id']) ? (int) $row['user_id'] : null);
        $t->setProductId(isset($row['product_id']) ? (int) $row['product_id'] : null);
        $t->setCustomerName((string) ($row['customer_name'] ?? ''));
        $t->setCustomerEmail((string) ($row['customer_email'] ?? ''));
        $t->setIssueType((string) ($row['issue_type'] ?? 'general'));
        $t->setPriority((string) ($row['priority'] ?? 'normal'));
        $t->setSubject((string) ($row['subject'] ?? ''));
        $t->setMessage((string) ($row['message'] ?? ''));
        $t->setStatus((string) ($row['status'] ?? 'open'));
        $t->setAnsweredAt($row['answered_at'] ?? null);
        $t->setClosedAt($row['closed_at'] ?? null);
        $t->setAutoClosed((int) ($row['auto_closed'] ?? 0));
        $t->setReviewToken($row['review_token'] ?? null);
        $t->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $t;
    }

    public function toArray()
    {
        return [
            'id'             => $this->id,
            'user_id'        => $this->userId,
            'product_id'     => $this->productId,
            'customer_name'  => $this->customerName,
            'customer_email' => $this->customerEmail,
            'issue_type'     => $this->issueType,
            'priority'       => $this->priority,
            'subject'        => $this->subject,
            'message'        => $this->message,
            'status'         => $this->status,
            'answered_at'    => $this->answeredAt,
            'closed_at'      => $this->closedAt,
            'auto_closed'    => $this->autoClosed,
            'review_token'   => $this->reviewToken,
            'created_at'     => $this->createdAt,
        ];
    }
}
