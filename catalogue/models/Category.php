<?php

require_once __DIR__ . '/Model.php';

/** Entity Category — represents one row of the `categories` table. */
class Category extends Model
{
    public const TYPES = ['product' => 'Products', 'association' => 'Associations'];

    private $id = 0;
    private $type = 'product';
    private $name = '';
    private $emoji = '';
    private $description = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getType() { return $this->type; }
    public function getName() { return $this->name; }
    public function getEmoji() { return $this->emoji; }
    public function getDescription() { return $this->description; }

    public function setId($id) { $this->id = $id; }
    public function setType($type) { $this->type = $type === 'association' ? 'association' : 'product'; }
    public function setName($name) { $this->name = $name; }
    public function setEmoji($emoji) { $this->emoji = $emoji; }
    public function setDescription($description) { $this->description = $description; }

    public static function fromArray($row)
    {
        $c = new self();
        $c->setId((int) ($row['id'] ?? 0));
        $c->setType((string) ($row['type'] ?? 'product'));
        $c->setName((string) ($row['name'] ?? ''));
        $c->setEmoji((string) ($row['emoji'] ?? ''));
        $c->setDescription((string) ($row['description'] ?? ''));
        return $c;
    }

    public function toArray()
    {
        return [
            'id'          => $this->id,
            'type'        => $this->type,
            'name'        => $this->name,
            'emoji'       => $this->emoji,
            'description' => $this->description,
        ];
    }
}
