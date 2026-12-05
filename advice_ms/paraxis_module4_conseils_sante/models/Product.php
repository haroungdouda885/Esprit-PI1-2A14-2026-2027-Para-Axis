<?php

require_once __DIR__ . '/Model.php';

/** Entity Product — represents one row of the `products` table. */
class Product extends Model
{
    public const LOW_STOCK = 5;

    private $id = 0;
    private $categoryId = 0;
    private $name = '';
    private $brand = "Par'Axis";
    private $price = 0.0;
    private $stock = 0;
    private $lowStockThreshold = self::LOW_STOCK;
    private $emoji = '🧴';
    private $color = '#e8f1e9';
    private $description = '';
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getCategoryId() { return $this->categoryId; }
    public function getName() { return $this->name; }
    public function getBrand() { return $this->brand; }
    public function getPrice() { return $this->price; }
    public function getStock() { return $this->stock; }
    public function getLowStockThreshold() { return $this->lowStockThreshold; }
    public function getEmoji() { return $this->emoji; }
    public function getColor() { return $this->color; }
    public function getDescription() { return $this->description; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setCategoryId($categoryId) { $this->categoryId = $categoryId; }
    public function setName($name) { $this->name = $name; }
    public function setBrand($brand) { $this->brand = $brand; }
    public function setPrice($price) { $this->price = $price; }
    public function setStock($stock) { $this->stock = $stock; }
    public function setLowStockThreshold($threshold) { $this->lowStockThreshold = max(1, (int) $threshold); }
    public function setEmoji($emoji) { $this->emoji = $emoji; }
    public function setColor($color) { $this->color = $color; }
    public function setDescription($description) { $this->description = $description; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $p = new self();
        $p->setId((int) ($row['id'] ?? 0));
        $p->setCategoryId((int) ($row['category_id'] ?? 0));
        $p->setName((string) ($row['name'] ?? ''));
        $p->setBrand((string) ($row['brand'] ?? "Par'Axis"));
        $p->setPrice((float) ($row['price'] ?? 0.0));
        $p->setStock((int) ($row['stock'] ?? 0));
        $p->setLowStockThreshold((int) ($row['low_stock_threshold'] ?? self::LOW_STOCK));
        $p->setEmoji((string) ($row['emoji'] ?? '🧴'));
        $p->setColor((string) ($row['color'] ?? '#e8f1e9'));
        $p->setDescription((string) ($row['description'] ?? ''));
        $p->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $p;
    }

    public function toArray()
    {
        return [
            'id'                  => $this->id,
            'category_id'         => $this->categoryId,
            'name'                => $this->name,
            'brand'               => $this->brand,
            'price'               => $this->price,
            'stock'               => $this->stock,
            'low_stock_threshold' => $this->lowStockThreshold,
            'emoji'               => $this->emoji,
            'color'               => $this->color,
            'description'         => $this->description,
            'created_at'          => $this->createdAt,
        ];
    }
}
