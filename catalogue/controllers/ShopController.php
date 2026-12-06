<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../services/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Quiz.php';
require_once __DIR__ . '/../models/TicketReview.php';
require_once __DIR__ . '/../services/Security.php';

/**
 * Front office of the shop (Catalog, sorting, pagination, similar products, add to bag).
 */
class ShopController extends Controller
{
    protected $page   = 'shop';
    protected $title  = "Shop | Par'Axis";
    protected $layout = 'FrontOffice';

    public const PER_PAGE = 6;
    public const SORTS    = [
        'default'    => 'Featured',
        'popular'    => 'Most popular',
        'newest'     => 'Newest',
        'price_asc'  => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    public function index()
    {
        $categoryId = (int) ($_GET['category'] ?? 0) ?: null;
        $search     = trim($_GET['q'] ?? '');
        $sort       = $_GET['sort'] ?? 'default';
        if (!isset(self::SORTS[$sort])) {
            $sort = 'default';
        }
        $currentPageNum = max(1, (int) ($_GET['p'] ?? 1));

        $catRows    = $this->db->query("SELECT id, name FROM categories WHERE type = 'product' ORDER BY id ASC")->fetchAll();
        $categories = [];
        foreach ($catRows as $c) {
            $categories[(int) $c['id']] = $c['name'];
        }

        $where  = 'WHERE c.type = ?';
        $params = ['product'];
        if ($categoryId) {
            $where   .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($search !== '') {
            $like     = '%' . addcslashes(mb_strtolower($search), '%_\\') . '%';
            $where   .= ' AND (LOWER(p.name) LIKE ? OR LOWER(p.brand) LIKE ? OR LOWER(c.name) LIKE ? OR LOWER(p.description) LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        // Total count for pagination
        $cntStmt = $this->db->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id $where");
        $cntStmt->execute($params);
        $totalItems = (int) $cntStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalItems / self::PER_PAGE));
        if ($currentPageNum > $totalPages) {
            $currentPageNum = $totalPages;
        }
        $offset = ($currentPageNum - 1) * self::PER_PAGE;

        $orderBy = match ($sort) {
            'price_asc'  => 'p.price ASC, p.id ASC',
            'price_desc' => 'p.price DESC, p.id ASC',
            'newest'     => 'p.created_at DESC, p.id DESC',
            'popular'    => 'sold_qty DESC, p.id ASC',
            default      => 'p.id ASC',
        };

        $sql = "SELECT p.*, COALESCE(pop.sold_qty, 0) AS sold_qty
                FROM products p
                JOIN categories c ON c.id = p.category_id
                LEFT JOIN (
                    SELECT ol.product_id, SUM(ol.quantity) AS sold_qty
                    FROM order_lines ol
                    JOIN orders o ON o.id = ol.order_id
                    WHERE o.status <> 'cancelled' AND ol.product_id IS NOT NULL
                    GROUP BY ol.product_id
                ) pop ON pop.product_id = p.id
                $where
                ORDER BY $orderBy
                LIMIT " . (int) self::PER_PAGE . ' OFFSET ' . (int) $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $products = [];
        foreach ($stmt->fetchAll() as $r) {
            $p             = Product::fromArray($r)->toArray();
            $p['sold_qty'] = (int) ($r['sold_qty'] ?? 0);
            $products[]    = $p;
        }

        $this->render('FrontOffice/shop', [
            'products'   => $products,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'search'     => $search,
            'sort'       => $sort,
            'sorts'      => self::SORTS,
            'pageNum'    => $currentPageNum,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
            'perPage'    => self::PER_PAGE,
            'flash'      => takeFlash(),
        ]);
    }

    public function show()
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->redirect('shop');
        }
        $product = Product::fromArray($row);

        $catStmt = $this->db->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
        $catStmt->execute([$product->getCategoryId()]);
        $category = $catStmt->fetch() ?: null;

        $quizStmt = $this->db->prepare('SELECT * FROM quizzes WHERE product_id = ? AND active = 1 ORDER BY id ASC');
        $quizStmt->execute([$product->getId()]);
        $quizzes = array_map(fn($r) => Quiz::fromArray($r)->toArray(), $quizStmt->fetchAll());

        // Similar products from the same category
        $simStmt = $this->db->prepare(
            'SELECT * FROM products
             WHERE category_id = ? AND id <> ?
             ORDER BY (stock > 0) DESC, id ASC
             LIMIT 4'
        );
        $simStmt->execute([$product->getCategoryId(), $product->getId()]);
        $similarProducts = array_map(fn($r) => Product::fromArray($r)->toArray(), $simStmt->fetchAll());

        // Verified product reviews from closed tickets
        $revStmt = $this->db->prepare(
            "SELECT * FROM ticket_reviews WHERE product_id = ? AND target_type = 'product' ORDER BY id DESC LIMIT 6"
        );
        $revStmt->execute([$product->getId()]);
        $reviews = array_map(fn($r) => TicketReview::fromArray($r)->toArray(), $revStmt->fetchAll());

        $this->title = $product->getName() . " | Par'Axis";

        $this->render('FrontOffice/product', [
            'product'         => $product->toArray(),
            'category'        => $category,
            'inBag'           => Cart::quantity($product->getId()),
            'lowStock'        => $product->getLowStockThreshold(),
            'quizzes'         => $quizzes,
            'similarProducts' => $similarProducts,
            'reviews'         => $reviews,
            'flash'           => takeFlash(),
        ]);
    }

    public function add()
    {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $stmt      = $this->db->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $row     = $stmt->fetch();
        $product = $row ? Product::fromArray($row) : null;

        $message = 'Product not found';
        $error   = true;

        if ($this->isPost()) {
            if (!Security::verifyCsrf()) {
                $message = 'Invalid security token. Please reload the page.';
            } elseif ($product) {
                $inBag = Cart::quantity($product->getId());
                if ($inBag >= $product->getStock()) {
                    $message = 'Only ' . $product->getStock() . ' left in stock';
                } else {
                    Cart::set($product->getId(), $inBag + 1);
                    $message = $product->getName() . ' added to your bag';
                    $error   = false;
                }
            }
        }

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json');
            echo json_encode([
                'ok'      => !$error,
                'message' => $message,
                'count'   => Cart::count(),
                'inBag'   => $product ? Cart::quantity($product->getId()) : 0,
            ]);
            exit;
        }

        flash($message, $error);
        if (($_POST['from'] ?? '') === 'product' && $product) {
            $this->redirect('product', ['id' => $product->getId()]);
        }
        $this->redirect('shop', array_filter([
            'category' => $_POST['category'] ?? '',
            'q'        => $_POST['q'] ?? '',
            'sort'     => $_POST['sort'] ?? '',
            'p'        => $_POST['p'] ?? '',
        ]));
    }
}
