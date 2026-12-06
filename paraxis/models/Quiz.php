<?php

require_once __DIR__ . '/Model.php';

/** Entity Quiz — represents one row of the `quizzes` table. */
class Quiz extends Model
{
    private $id = 0;
    private $productId = null;
    private $title = '';
    private $category = 'General';
    private $emoji = '🧠';
    private $active = 1;
    private $maxAttempts = 3;
    private $timePerQuestion = 30;
    private $description = '';
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getProductId() { return $this->productId; }
    public function getTitle() { return $this->title; }
    public function getCategory() { return $this->category; }
    public function getEmoji() { return $this->emoji; }
    public function getActive() { return $this->active; }
    public function getMaxAttempts() { return $this->maxAttempts; }
    public function getTimePerQuestion() { return $this->timePerQuestion; }
    public function getDescription() { return $this->description; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setProductId($productId) { $this->productId = $productId; }
    public function setTitle($title) { $this->title = $title; }
    public function setCategory($category) { $this->category = $category; }
    public function setEmoji($emoji) { $this->emoji = $emoji; }
    public function setActive($active) { $this->active = $active; }
    public function setMaxAttempts($maxAttempts) { $this->maxAttempts = max(0, (int) $maxAttempts); }
    public function setTimePerQuestion($seconds) { $this->timePerQuestion = max(0, (int) $seconds); }
    public function setDescription($description) { $this->description = $description; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    /** Computes tier badge metadata ['label', 'emoji', 'key'] from score & total questions. */
    public static function badgeForScore($score, $total)
    {
        $pct = $total > 0 ? ($score / $total) * 100 : 0;
        if ($pct >= 90) {
            return ['label' => 'Expert', 'emoji' => '🏆', 'key' => 'expert'];
        }
        if ($pct >= 70) {
            return ['label' => 'Advanced', 'emoji' => '🌟', 'key' => 'advanced'];
        }
        if ($pct >= 40) {
            return ['label' => 'Intermediate', 'emoji' => '📘', 'key' => 'intermediate'];
        }
        return ['label' => 'Beginner', 'emoji' => '🌱', 'key' => 'beginner'];
    }

    public static function fromArray($row)
    {
        $q = new self();
        $q->setId((int) ($row['id'] ?? 0));
        $q->setProductId(isset($row['product_id']) ? (int) $row['product_id'] : null);
        $q->setTitle((string) ($row['title'] ?? ''));
        $q->setCategory((string) ($row['category'] ?? 'General'));
        $q->setEmoji((string) ($row['emoji'] ?? '🧠'));
        $q->setActive((int) ($row['active'] ?? 1));
        $q->setMaxAttempts((int) ($row['max_attempts'] ?? 3));
        $q->setTimePerQuestion((int) ($row['time_per_question'] ?? 30));
        $q->setDescription((string) ($row['description'] ?? ''));
        $q->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $q;
    }

    public function toArray()
    {
        return [
            'id'                => $this->id,
            'product_id'        => $this->productId,
            'title'             => $this->title,
            'category'          => $this->category,
            'emoji'             => $this->emoji,
            'active'            => $this->active,
            'max_attempts'      => $this->maxAttempts,
            'time_per_question' => $this->timePerQuestion,
            'description'       => $this->description,
            'created_at'        => $this->createdAt,
        ];
    }
}
