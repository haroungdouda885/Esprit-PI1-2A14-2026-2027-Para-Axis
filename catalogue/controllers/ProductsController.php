<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../services/StockAlertService.php';

class ProductsController extends Controller
{
    protected $page   = 'products';
    protected $title  = "Products | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $rows = $this->db->query(
            'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC'
        )->fetchAll();

        $products  = [];
        $lowAlerts = [];
        foreach ($rows as $row) {
            $p                  = Product::fromArray($row)->toArray();
            $p['category_name'] = $row['category_name'] ?? '—';
            $stock              = (int) $p['stock'];
            $threshold          = (int) $p['low_stock_threshold'];
            $p['stock_status']  = $stock <= 0
                ? ['Out of stock', 'danger']
                : ($stock <= $threshold ? ['Low stock', 'pending'] : ['In stock', 'delivered']);
            if ($stock <= $threshold) {
                $lowAlerts[] = $p;
            }
            $products[] = $p;
        }

        $categories = $this->db->query("SELECT * FROM categories WHERE type = 'product' ORDER BY id ASC")->fetchAll();

        $this->render('BackOffice/products', [
            'products'   => $products,
            'lowAlerts'  => $lowAlerts,
            'categories' => $categories,
            'flash'      => takeFlash(),
        ]);
    }

    public function create()
    {
        if ($this->isPost()) {
            $this->checkCsrf('products');
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $name       = trim($_POST['name'] ?? '');
            $price      = (float) ($_POST['price'] ?? -1);
            $stock      = (int) ($_POST['stock'] ?? -1);
            $threshold  = max(1, (int) ($_POST['low_stock_threshold'] ?? Product::LOW_STOCK));

            $catStmt = $this->db->prepare("SELECT id FROM categories WHERE id = ? AND type = 'product' LIMIT 1");
            $catStmt->execute([$categoryId]);

            if ($catStmt->fetch() && $name !== '' && $price >= 0 && $stock >= 0) {
                $this->db->prepare(
                    'INSERT INTO products (category_id, name, brand, price, stock, low_stock_threshold, emoji, color, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $categoryId,
                    $name,
                    trim($_POST['brand'] ?? '') ?: "Par'Axis",
                    round($price, 3),
                    $stock,
                    $threshold,
                    trim($_POST['emoji'] ?? '') ?: '🧴',
                    '#e8f1e9',
                    trim($_POST['description'] ?? ''),
                ]);
                flash($stock <= $threshold ? 'Product added (note: stock is already below alert threshold).' : 'Product added');
            }
        }
        $this->redirect('products');
    }

    public function stock()
    {
        if ($this->isPost()) {
            $this->checkCsrf('products');
            $stock     = max(0, (int) ($_POST['stock'] ?? 0));
            $id        = (int) ($_POST['product_id'] ?? 0);
            $threshold = isset($_POST['low_stock_threshold']) ? max(1, (int) $_POST['low_stock_threshold']) : null;

            $snap = StockAlertService::snapshotStocks($this->db, [$id]);
            if ($threshold !== null) {
                $this->db->prepare('UPDATE products SET stock = ?, low_stock_threshold = ? WHERE id = ?')
                    ->execute([$stock, $threshold, $id]);
            } else {
                $this->db->prepare('UPDATE products SET stock = ? WHERE id = ?')
                    ->execute([$stock, $id]);
            }

            $alerted = StockAlertService::notifyIfDroppedBelowThreshold($this->db, $snap);
            if ($alerted) {
                flash('Stock alert: ' . $alerted[0]['name'] . ' is now at ' . $alerted[0]['stock'] . ' (admin notified).', true);
            } else {
                flash('Stock updated');
            }
        }
        $this->redirect('products');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('products');
            $id  = (int) ($_POST['product_id'] ?? 0);
            $chk = $this->db->prepare('SELECT COUNT(*) FROM donation_items WHERE product_id = ?');
            $chk->execute([$id]);
            if ((int) $chk->fetchColumn() > 0) {
                flash('This product is part of a donation: it cannot be deleted (set its stock to 0 instead).', true);
            } else {
                $this->db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
                flash('Product deleted');
            }
        }
        $this->redirect('products');
    }
}
