<?php

require_once __DIR__ . '/Model.php';

/** Entity TicketReview — represents one row of the `ticket_reviews` table. */
class TicketReview extends Model
{
    public const TARGET_TYPES = ['support' => 'Support team', 'product' => 'Product'];

    private $id = 0;
    private $ticketId = 0;
    private $userId = null;
    private $productId = null;
    private $reviewerName = '';
    private $targetType = 'support';
    private $rating = 5;
    private $comment = '';
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getTicketId() { return $this->ticketId; }
    public function getUserId() { return $this->userId; }
    public function getProductId() { return $this->productId; }
    public function getReviewerName() { return $this->reviewerName; }
    public function getTargetType() { return $this->targetType; }
    public function getRating() { return $this->rating; }
    public function getComment() { return $this->comment; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setTicketId($ticketId) { $this->ticketId = $ticketId; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setProductId($productId) { $this->productId = $productId; }
    public function setReviewerName($reviewerName) { $this->reviewerName = $reviewerName; }
    public function setTargetType($targetType) { $this->targetType = $targetType; }
    public function setRating($rating) { $this->rating = $rating; }
    public function setComment($comment) { $this->comment = $comment; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $r = new self();
        $r->setId((int) ($row['id'] ?? 0));
        $r->setTicketId((int) ($row['ticket_id'] ?? 0));
        $r->setUserId(isset($row['user_id']) ? (int) $row['user_id'] : null);
        $r->setProductId(isset($row['product_id']) ? (int) $row['product_id'] : null);
        $r->setReviewerName((string) ($row['reviewer_name'] ?? ''));
        $r->setTargetType((string) ($row['target_type'] ?? 'support'));
        $r->setRating((int) ($row['rating'] ?? 5));
        $r->setComment((string) ($row['comment'] ?? ''));
        $r->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $r;
    }

    public function toArray()
    {
        return [
            'id'            => $this->id,
            'ticket_id'     => $this->ticketId,
            'user_id'       => $this->userId,
            'product_id'    => $this->productId,
            'reviewer_name' => $this->reviewerName,
            'target_type'   => $this->targetType,
            'rating'        => $this->rating,
            'comment'       => $this->comment,
            'created_at'    => $this->createdAt,
        ];
    }
}
