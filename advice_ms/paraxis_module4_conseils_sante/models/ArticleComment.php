<?php

require_once __DIR__ . '/Model.php';

/** Entity ArticleComment — represents one row of the `article_comments` table. */
class ArticleComment extends Model
{
    public const STATUSES = ['approved', 'flagged', 'rejected'];

    private $id = 0;
    private $articleId = 0;
    private $userId = null;
    private $author = '';
    private $content = '';
    private $status = 'approved';
    private $flaggedReason = null;
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getArticleId() { return $this->articleId; }
    public function getUserId() { return $this->userId; }
    public function getAuthor() { return $this->author; }
    public function getContent() { return $this->content; }
    public function getStatus() { return $this->status; }
    public function getFlaggedReason() { return $this->flaggedReason; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setArticleId($articleId) { $this->articleId = $articleId; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setAuthor($author) { $this->author = $author; }
    public function setContent($content) { $this->content = $content; }
    public function setStatus($status) { $this->status = $status; }
    public function setFlaggedReason($flaggedReason) { $this->flaggedReason = $flaggedReason; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $c = new self();
        $c->setId((int) ($row['id'] ?? 0));
        $c->setArticleId((int) ($row['article_id'] ?? 0));
        $c->setUserId(isset($row['user_id']) ? (int) $row['user_id'] : null);
        $c->setAuthor((string) ($row['author'] ?? ''));
        $c->setContent((string) ($row['content'] ?? ''));
        $c->setStatus((string) ($row['status'] ?? 'approved'));
        $c->setFlaggedReason($row['flagged_reason'] ?? null);
        $c->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $c;
    }

    public function toArray()
    {
        return [
            'id'             => $this->id,
            'article_id'     => $this->articleId,
            'user_id'        => $this->userId,
            'author'         => $this->author,
            'content'        => $this->content,
            'status'         => $this->status,
            'flagged_reason' => $this->flaggedReason,
            'created_at'     => $this->createdAt,
        ];
    }
}
