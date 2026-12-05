<?php

require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/../models/Product.php';

/**
 * Monitors product stock thresholds and notifies administrators when items drop low or out of stock.
 */
class StockAlertService
{
    public static function lowStockProducts(PDO $db)
    {
        return $db->query(
            'SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.stock <= COALESCE(p.low_stock_threshold, ' . Product::LOW_STOCK . ')
             ORDER BY p.stock ASC, p.id ASC'
        )->fetchAll();
    }

    public static function lowStockCount(PDO $db)
    {
        return (int) $db->query(
            'SELECT COUNT(*) FROM products WHERE stock <= COALESCE(low_stock_threshold, ' . Product::LOW_STOCK . ')'
        )->fetchColumn();
    }

    /**
     * Captures current stock levels before a write operation so we can detect threshold crossings.
     */
    public static function snapshotStocks(PDO $db, array $productIds)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds), fn($id) => $id > 0)));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT id, stock FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $snap = [];
        foreach ($stmt->fetchAll() as $row) {
            $snap[(int) $row['id']] = (int) $row['stock'];
        }
        return $snap;
    }

    /**
     * Compares updated stocks against a pre-operation snapshot and emails admins if any product
     * crossed into low-stock or out-of-stock state.
     */
    public static function notifyIfDroppedBelowThreshold(PDO $db, array $beforeStocks)
    {
        if (!$beforeStocks) {
            return [];
        }
        $ids = array_keys($beforeStocks);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT id, name, stock, low_stock_threshold FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);

        $alerted = [];
        foreach ($stmt->fetchAll() as $row) {
            $pid       = (int) $row['id'];
            $oldStock  = $beforeStocks[$pid] ?? 0;
            $newStock  = (int) $row['stock'];
            $threshold = max(1, (int) ($row['low_stock_threshold'] ?? Product::LOW_STOCK));

            $crossedThreshold = $oldStock > $threshold && $newStock <= $threshold;
            $hitOutOfStock    = $oldStock > 0 && $newStock <= 0;

            if ($crossedThreshold || $hitOutOfStock) {
                $alerted[] = [
                    'id'        => $pid,
                    'name'      => $row['name'],
                    'stock'     => $newStock,
                    'threshold' => $threshold,
                ];
            }
        }

        if ($alerted) {
            $admins = $db->query("SELECT email, name FROM users WHERE role = 'admin' AND is_blocked = 0")->fetchAll();
            $lines  = [];
            foreach ($alerted as $a) {
                $state   = $a['stock'] <= 0 ? 'OUT OF STOCK' : 'LOW STOCK (' . $a['stock'] . ' left, threshold ' . $a['threshold'] . ')';
                $lines[] = $a['name'] . ' — ' . $state;
            }
            $summary = implode(' | ', $lines);
            $link    = baseUrl() . '/index.php?action=products';

            foreach ($admins as $admin) {
                if (!empty($admin['email'])) {
                    Mailer::send(
                        $admin['email'],
                        "Par'Axis Stock Alert: " . count($alerted) . ' product(s) need restocking',
                        Mailer::template(
                            'Low stock alert',
                            'The following product(s) have dropped to or below their stock threshold: ' . $summary . '.',
                            'Manage inventory',
                            $link
                        )
                    );
                }
            }
        }

        return $alerted;
    }
}
