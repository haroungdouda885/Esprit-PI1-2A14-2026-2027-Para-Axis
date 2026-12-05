<?php

require_once __DIR__ . '/../config/database.php';

/**
 * Shopping bag of the visitor (stored in $_SESSION['cart'] = [product_id => quantity]).
 * Not a database table: prices and names are always read fresh from the `products` table.
 */
class Cart
{
    public static function items()
    {
        $cart = $_SESSION['cart'] ?? [];
        if (!$cart) {
            return [];
        }
        $ids = array_values(array_filter(array_map('intval', array_keys($cart)), fn($id) => $id > 0));
        if (!$ids) {
            $_SESSION['cart'] = [];
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $existingIds  = Database::query("SELECT id FROM products WHERE id IN ($placeholders)", $ids)->fetchAll(PDO::FETCH_COLUMN);
        $validMap     = array_flip(array_map('intval', $existingIds));

        $items = [];
        foreach ($cart as $id => $qty) {
            $id  = (int) $id;
            $qty = (int) $qty;
            if ($qty > 0 && isset($validMap[$id])) {
                $items[$id] = $qty;
            }
        }
        $_SESSION['cart'] = $items;
        return $items;
    }

    /** Lines ready to display / to order: product array + qty + line_total */
    public static function lines()
    {
        $items = self::items();
        if (!$items) {
            return [];
        }
        $ids          = array_keys($items);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows         = Database::query("SELECT * FROM products WHERE id IN ($placeholders)", $ids)->fetchAll();
        $byId         = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $lines = [];
        foreach ($items as $id => $qty) {
            if (!isset($byId[$id])) {
                continue;
            }
            $p       = $byId[$id];
            $lines[] = [
                'product'    => $p,
                'qty'        => $qty,
                'line_total' => round((float) $p['price'] * $qty, 3),
            ];
        }
        return $lines;
    }

    public static function quantity($productId)
    {
        return self::items()[(int) $productId] ?? 0;
    }

    public static function count()
    {
        return array_sum(self::items());
    }

    public static function total()
    {
        return round(array_sum(array_column(self::lines(), 'line_total')), 3);
    }

    public static function set($productId, $qty)
    {
        $productId = (int) $productId;
        $qty       = (int) $qty;
        self::items();
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $_SESSION['cart'][$productId] = $qty;
        }
    }

    public static function clear()
    {
        $_SESSION['cart'] = [];
    }
}
