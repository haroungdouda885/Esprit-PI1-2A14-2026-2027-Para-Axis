<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../services/TicketService.php';
require_once __DIR__ . '/../services/StockAlertService.php';
require_once __DIR__ . '/../services/EventService.php';
require_once __DIR__ . '/../models/Product.php';

/**
 * Back office Overview dashboard: real-time metrics across all Par'Axis modules.
 */
class OverviewController extends Controller
{
    protected $page   = 'overview';
    protected $title  = "Overview | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        // Run automatic background housekeeping on dashboard visit
        $autoClosedTickets = TicketService::autoCloseStaleTickets($this->db);
        $sentReminders     = EventService::sendDueReminders($this->db);

        // 1. Orders & Sales metrics
        $orderRow = $this->db->query(
            "SELECT COUNT(*) AS total_orders,
                    SUM(status = 'pending') AS pending_orders,
                    SUM(status = 'delivered') AS delivered_orders,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total ELSE 0 END), 0) AS revenue
             FROM orders"
        )->fetch();

        // 2. Catalog & Stock health
        $stockRow = $this->db->query(
            "SELECT COUNT(*) AS total_products,
                    SUM(stock <= 0) AS out_of_stock,
                    SUM(stock > 0 AND stock <= COALESCE(low_stock_threshold, " . Product::LOW_STOCK . ")) AS low_stock,
                    SUM(stock > COALESCE(low_stock_threshold, " . Product::LOW_STOCK . ")) AS in_stock
             FROM products"
        )->fetch();

        $totalProd = max(0, (int) ($stockRow['total_products'] ?? 0));
        $inStock   = (int) ($stockRow['in_stock'] ?? 0);
        $lowStock  = (int) ($stockRow['low_stock'] ?? 0);
        $outStock  = (int) ($stockRow['out_of_stock'] ?? 0);

        $inPct  = $totalProd > 0 ? round($inStock / $totalProd * 100, 1) : 100;
        $lowPct = $totalProd > 0 ? round($lowStock / $totalProd * 100, 1) : 0;

        $lowStockProducts = StockAlertService::lowStockProducts($this->db);

        // 3. Support tickets & reviews
        $ticketRow = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'open') AS open_cnt,
                    SUM(status = 'answered') AS answered_cnt,
                    SUM(status = 'closed') AS closed_cnt,
                    SUM(status <> 'closed' AND priority IN ('urgent', 'high')) AS urgent_cnt
             FROM tickets"
        )->fetch();

        $reviewRow = $this->db->query(
            'SELECT COUNT(*) AS total, COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating FROM ticket_reviews'
        )->fetch();

        // 4. Donations & Associations
        $donRow = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'pending') AS pending_cnt,
                    COALESCE(SUM(CASE WHEN status IN ('confirmed', 'delivered') THEN amount ELSE 0 END), 0) AS raised
             FROM donations"
        )->fetch();
        $activeAssocs = (int) $this->db->query('SELECT COUNT(*) FROM associations WHERE active = 1')->fetchColumn();

        // 5. Advice, Quizzes, Events & Users
        $artRow = $this->db->query(
            "SELECT SUM(published = 1) AS pub_cnt, COALESCE(SUM(views), 0) AS total_views FROM articles"
        )->fetch();
        $flaggedComments = (int) $this->db->query("SELECT COUNT(*) FROM article_comments WHERE status = 'flagged'")->fetchColumn();

        $quizAttempts = (int) $this->db->query('SELECT COUNT(*) FROM quiz_attempts')->fetchColumn();
        $activeQuizzes = (int) $this->db->query('SELECT COUNT(*) FROM quizzes WHERE active = 1')->fetchColumn();

        $upcomingEvents = (int) $this->db->query('SELECT COUNT(*) FROM events WHERE active = 1 AND event_date >= NOW()')->fetchColumn();
        $regRow = $this->db->query(
            "SELECT SUM(status = 'registered') AS reg_cnt, SUM(status = 'waitlist') AS wait_cnt FROM event_registrations"
        )->fetch();
        $totalUsers = (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();

        // 6. Chart data: Sales by Product Category (TND)
        $catSales = $this->db->query(
            "SELECT c.name, c.emoji,
                    COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN ol.line_total ELSE 0 END), 0) AS sales,
                    COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN ol.quantity ELSE 0 END), 0) AS units
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             LEFT JOIN order_lines ol ON ol.product_id = p.id
             LEFT JOIN orders o ON o.id = ol.order_id
             WHERE c.type = 'product'
             GROUP BY c.id, c.name, c.emoji
             ORDER BY c.id ASC"
        )->fetchAll();

        $maxCatSale = 1.0;
        foreach ($catSales as $cs) {
            if ((float) $cs['sales'] > $maxCatSale) {
                $maxCatSale = (float) $cs['sales'];
            }
        }
        $categoryChart = [];
        foreach ($catSales as $cs) {
            $val = round((float) $cs['sales'], 2);
            $categoryChart[] = [
                'name'   => $cs['name'],
                'emoji'  => $cs['emoji'],
                'sales'  => $val,
                'units'  => (int) $cs['units'],
                'height' => $val > 0 ? max(12, (int) round($val / $maxCatSale * 100)) : 6,
            ];
        }

        // 7. Recent orders & Priority tickets
        $recentOrders = $this->db->query(
            'SELECT id, customer_name, customer_email, total, status, created_at FROM orders ORDER BY id DESC LIMIT 5'
        )->fetchAll();

        $priorityTickets = $this->db->query(
            "SELECT id, subject, customer_name, priority, status, created_at
             FROM tickets
             WHERE status <> 'closed'
             ORDER BY FIELD(priority, 'urgent', 'high', 'normal', 'low'), id DESC
             LIMIT 5"
        )->fetchAll();

        $this->render('BackOffice/overview', [
            'kpis' => [
                'revenue'          => round((float) ($orderRow['revenue'] ?? 0), 3),
                'total_orders'     => (int) ($orderRow['total_orders'] ?? 0),
                'pending_orders'   => (int) ($orderRow['pending_orders'] ?? 0),
                'delivered_orders' => (int) ($orderRow['delivered_orders'] ?? 0),
                'tickets_total'    => (int) ($ticketRow['total'] ?? 0),
                'tickets_open'     => (int) ($ticketRow['open_cnt'] ?? 0),
                'tickets_answered' => (int) ($ticketRow['answered_cnt'] ?? 0),
                'tickets_closed'   => (int) ($ticketRow['closed_cnt'] ?? 0),
                'tickets_urgent'   => (int) ($ticketRow['urgent_cnt'] ?? 0),
                'reviews_count'    => (int) ($reviewRow['total'] ?? 0),
                'reviews_avg'      => (float) ($reviewRow['avg_rating'] ?? 0),
                'donations_raised' => round((float) ($donRow['raised'] ?? 0), 2),
                'donations_pending'=> (int) ($donRow['pending_cnt'] ?? 0),
                'active_assocs'    => $activeAssocs,
                'articles_pub'     => (int) ($artRow['pub_cnt'] ?? 0),
                'articles_views'   => (int) ($artRow['total_views'] ?? 0),
                'flagged_comments' => $flaggedComments,
                'active_quizzes'   => $activeQuizzes,
                'quiz_attempts'    => $quizAttempts,
                'upcoming_events'  => $upcomingEvents,
                'reg_active'       => (int) ($regRow['reg_cnt'] ?? 0),
                'reg_waitlist'     => (int) ($regRow['wait_cnt'] ?? 0),
                'total_users'      => $totalUsers,
            ],
            'stockHealth' => [
                'total'   => $totalProd,
                'in'      => $inStock,
                'low'     => $lowStock,
                'out'     => $outStock,
                'in_pct'  => $inPct,
                'low_pct' => $lowPct,
            ],
            'lowStockProducts'  => $lowStockProducts,
            'categoryChart'     => $categoryChart,
            'maxCatSale'        => $maxCatSale,
            'recentOrders'      => $recentOrders,
            'priorityTickets'   => $priorityTickets,
            'autoClosedTickets' => $autoClosedTickets,
            'sentReminders'     => $sentReminders,
            'flash'             => takeFlash(),
        ]);
    }
}
