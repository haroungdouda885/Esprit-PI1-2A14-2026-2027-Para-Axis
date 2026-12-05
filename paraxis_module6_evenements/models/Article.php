<?php

require_once __DIR__ . '/Model.php';

/** Entity Article — represents one row of the `articles` table. */
class Article extends Model
{
    private $id = 0;
    private $eventId = null;
    private $title = '';
    private $author = 'Pharmacy team';
    private $emoji = '📝';
    private $published = 1;
    private $views = 0;
    private $content = '';
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getEventId() { return $this->eventId; }
    public function getTitle() { return $this->title; }
    public function getAuthor() { return $this->author; }
    public function getEmoji() { return $this->emoji; }
    public function getPublished() { return $this->published; }
    public function getViews() { return $this->views; }
    public function getContent() { return $this->content; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setEventId($eventId) { $this->eventId = $eventId; }
    public function setTitle($title) { $this->title = $title; }
    public function setAuthor($author) { $this->author = $author; }
    public function setEmoji($emoji) { $this->emoji = $emoji; }
    public function setPublished($published) { $this->published = $published; }
    public function setViews($views) { $this->views = max(0, (int) $views); }
    public function setContent($content) { $this->content = $content; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    /** Estimates reading time in minutes (~200 words/min, minimum 1 min). */
    public static function readingTimeMinutes($content)
    {
        $text  = trim(strip_tags((string) $content));
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY));
        return max(1, (int) ceil($words / 200));
    }

    public static function fromArray($row)
    {
        $a = new self();
        $a->setId((int) ($row['id'] ?? 0));
        $a->setEventId(isset($row['event_id']) ? (int) $row['event_id'] : null);
        $a->setTitle((string) ($row['title'] ?? ''));
        $a->setAuthor((string) ($row['author'] ?? 'Pharmacy team'));
        $a->setEmoji((string) ($row['emoji'] ?? '📝'));
        $a->setPublished((int) ($row['published'] ?? 1));
        $a->setViews((int) ($row['views'] ?? 0));
        $a->setContent((string) ($row['content'] ?? ''));
        $a->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $a;
    }

    public function toArray()
    {
        return [
            'id'           => $this->id,
            'event_id'     => $this->eventId,
            'title'        => $this->title,
            'author'       => $this->author,
            'emoji'        => $this->emoji,
            'published'    => $this->published,
            'views'        => $this->views,
            'reading_time' => self::readingTimeMinutes($this->content),
            'content'      => $this->content,
            'created_at'   => $this->createdAt,
        ];
    }
}
