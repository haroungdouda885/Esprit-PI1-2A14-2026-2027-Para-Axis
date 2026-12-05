<?php

require_once __DIR__ . '/Model.php';

/** Entity Event — represents one row of the `events` table. */
class Event extends Model
{
    private $id = 0;
    private $title = '';
    private $description = '';
    private $location = '';
    private $eventDate = '';
    private $durationMinutes = 90;
    private $capacity = 20;
    private $active = 1;
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getTitle() { return $this->title; }
    public function getDescription() { return $this->description; }
    public function getLocation() { return $this->location; }
    public function getEventDate() { return $this->eventDate; }
    public function getDurationMinutes() { return $this->durationMinutes; }
    public function getCapacity() { return $this->capacity; }
    public function getActive() { return $this->active; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setTitle($title) { $this->title = $title; }
    public function setDescription($description) { $this->description = $description; }
    public function setLocation($location) { $this->location = $location; }
    public function setEventDate($eventDate) { $this->eventDate = $eventDate; }
    public function setDurationMinutes($minutes) { $this->durationMinutes = max(15, (int) $minutes); }
    public function setCapacity($capacity) { $this->capacity = $capacity; }
    public function setActive($active) { $this->active = $active; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $e = new self();
        $e->setId((int) ($row['id'] ?? 0));
        $e->setTitle((string) ($row['title'] ?? ''));
        $e->setDescription((string) ($row['description'] ?? ''));
        $e->setLocation((string) ($row['location'] ?? ''));
        $e->setEventDate((string) ($row['event_date'] ?? ''));
        $e->setDurationMinutes((int) ($row['duration_minutes'] ?? 90));
        $e->setCapacity((int) ($row['capacity'] ?? 20));
        $e->setActive((int) ($row['active'] ?? 1));
        $e->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $e;
    }

    public function toArray()
    {
        return [
            'id'               => $this->id,
            'title'            => $this->title,
            'description'      => $this->description,
            'location'         => $this->location,
            'event_date'       => $this->eventDate,
            'duration_minutes' => $this->durationMinutes,
            'capacity'         => $this->capacity,
            'active'           => $this->active,
            'created_at'       => $this->createdAt,
        ];
    }
}
