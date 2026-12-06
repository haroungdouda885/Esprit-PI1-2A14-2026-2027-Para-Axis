<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Association.php';
require_once __DIR__ . '/../models/Donation.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../services/PdfReceipt.php';
require_once __DIR__ . '/../services/StockAlertService.php';

/**
 * Front office of the Donations module.
 */
class DonationsController extends Controller
{
    protected $page   = 'donations';
    protected $title  = "Donations | Par'Axis";
    protected $layout = 'FrontOffice';

    private const COLORS = ['#e8f1e9', '#f8efd8', '#eaf1f5', '#f1e8ed', '#e4f1f0', '#edf1df'];

    public function index()
    {
        $category = (int) ($_GET['category'] ?? 0);
        if ($category) {
            $chk = $this->db->prepare("SELECT id FROM categories WHERE id = ? AND type = 'association' LIMIT 1");
            $chk->execute([$category]);
            if (!$chk->fetch()) {
                $category = 0;
            }
        }
        $q = trim($_GET['q'] ?? '');

        $sql    = 'SELECT a.*, c.name AS category_name, c.emoji AS category_emoji FROM associations a LEFT JOIN categories c ON c.id = a.category_id WHERE a.active = 1';
        $params = [];
        if ($category) {
            $sql     .= ' AND a.category_id = ?';
            $params[] = $category;
        }
        if ($q !== '') {
            $like     = '%' . addcslashes(mb_strtolower($q), '%_\\') . '%';
            $sql     .= ' AND (LOWER(a.name) LIKE ? OR LOWER(a.description) LIKE ? OR LOWER(a.address) LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $sql .= ' ORDER BY a.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $assocRows = $stmt->fetchAll();

        $recvStmt = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE association_id = ? AND status IN ('confirmed', 'delivered')");
        $cntStmt  = $this->db->prepare('SELECT COUNT(*) FROM donations WHERE association_id = ?');

        $associations = [];
        foreach ($assocRows as $row) {
            $a = Association::fromArray($row)->toArray();
            $recvStmt->execute([$a['id']]);
            $cntStmt->execute([$a['id']]);
            $received           = round((float) $recvStmt->fetchColumn(), 2);
            $goal               = max(1.0, (float) ($a['goal_amount'] ?? 1000.0));
            $a['received']      = $received;
            $a['goal_amount']   = $goal;
            $a['progress_pct']  = min(100, (int) round($received / $goal * 100));
            $a['count']         = (int) $cntStmt->fetchColumn();
            $a['category_name'] = $row['category_name'] ?? 'Other';
            $a['emoji']         = ($row['category_emoji'] ?? '') ?: '🤝';
            $a['color']         = self::COLORS[$a['id'] % count(self::COLORS)];
            $associations[]     = $a;
        }

        // Top Associations ranking (all active associations by confirmed/delivered total)
        $topAssociations = $this->db->query(
            "SELECT a.id, a.name, a.goal_amount, c.name AS category_name, c.emoji AS category_emoji,
                    COALESCE(SUM(CASE WHEN d.status IN ('confirmed', 'delivered') THEN d.amount ELSE 0 END), 0) AS total_received,
                    COUNT(CASE WHEN d.status IN ('confirmed', 'delivered') THEN 1 END) AS donation_count
             FROM associations a
             LEFT JOIN categories c ON c.id = a.category_id
             LEFT JOIN donations d ON d.association_id = a.id
             WHERE a.active = 1
             GROUP BY a.id, a.name, a.goal_amount, c.name, c.emoji
             ORDER BY total_received DESC, a.id ASC
             LIMIT 5"
        )->fetchAll();

        // Top Donors leaderboard (respects anonymous flag without exposing real identity)
        $topDonors = $this->db->query(
            "SELECT CASE WHEN MAX(anonymous) = 1 THEN 'Anonymous donor' ELSE MAX(donor_name) END AS public_name,
                    MAX(anonymous) AS is_anonymous,
                    ROUND(SUM(amount), 2) AS total_given,
                    COUNT(*) AS gift_count
             FROM donations
             WHERE status IN ('confirmed', 'delivered')
             GROUP BY IF(anonymous = 1, CONCAT('anon_', id), CONCAT('pub_', LOWER(donor_email)))
             ORDER BY total_given DESC, gift_count DESC
             LIMIT 5"
        )->fetchAll();

        $latestRows = $this->db->query(
            "SELECT d.*, a.name AS association_name FROM donations d LEFT JOIN associations a ON a.id = d.association_id
             WHERE d.status IN ('confirmed', 'delivered') ORDER BY d.id DESC LIMIT 5"
        )->fetchAll();

        $latest = [];
        foreach ($latestRows as $lr) {
            $d                = Donation::fromArray($lr)->toArray();
            $d['association'] = $lr['association_name'] ?? 'Association';
            $d['public_name'] = $d['anonymous'] === 1 ? 'Anonymous' : $d['donor_name'];
            $latest[]         = $d;
        }

        $categories = $this->db->query("SELECT * FROM categories WHERE type = 'association' ORDER BY id ASC")->fetchAll();
        $products   = array_map(
            fn($r) => Product::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM products WHERE stock > 0 ORDER BY id ASC')->fetchAll()
        );

        $this->render('FrontOffice/donations', [
            'associations'    => $associations,
            'topAssociations' => $topAssociations,
            'topDonors'       => $topDonors,
            'category'        => $category,
            'categories'      => $categories,
            'q'               => $q,
            'user'            => currentUser(),
            'products'        => $products,
            'latest'          => $latest,
            'flash'           => takeFlash(),
        ], 'FrontOffice/donations-scripts');
    }

    public function donate()
    {
        $user = currentUser();
        if (!$user) {
            $this->redirect('login', ['next' => 'donations']);
        }
        if (!$this->isPost()) {
            $this->redirect('donations');
        }
        $this->checkCsrf('donations');

        $assocId = (int) ($_POST['association_id'] ?? 0);
        $aStmt   = $this->db->prepare('SELECT * FROM associations WHERE id = ? AND active = 1 LIMIT 1');
        $aStmt->execute([$assocId]);
        $association = $aStmt->fetch();

        $type    = $_POST['type'] ?? '';
        $name    = trim($_POST['donor_name'] ?? '');
        $email   = trim($_POST['donor_email'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (!$association) {
            $this->back('This association is not available.');
        }
        if (!isset(Donation::TYPES[$type])) {
            $this->back('Please choose what you want to give: money or products.');
        }
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->back('Please fill in your name and a valid email.');
        }
        if (mb_strlen($message) > 500) {
            $this->back('Your message is too long (500 characters max).');
        }

        $items  = [];
        $amount = 0.0;
        if ($type === 'money') {
            $amount = round((float) str_replace(',', '.', (string) ($_POST['amount'] ?? '0')), 2);
            if ($amount < 1 || $amount > 10000) {
                $this->back('The amount must be between 1 and 10 000 DT.');
            }
        } else {
            $pStmt = $this->db->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
            foreach ((array) ($_POST['qty'] ?? []) as $productId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }
                $pStmt->execute([(int) $productId]);
                $product = $pStmt->fetch();
                if (!$product) {
                    $this->back('A product of your donation does not exist anymore.');
                }
                if ($qty > (int) $product['stock']) {
                    $this->back('Only ' . (int) $product['stock'] . ' "' . $product['name'] . '" left in stock.');
                }
                $items[] = ['product_id' => (int) $product['id'], 'quantity' => $qty];
                $amount += $qty * (float) $product['price'];
            }
            if (!$items) {
                $this->back('Choose at least one product and its quantity.');
            }
        }

        $stockSnap = $items ? StockAlertService::snapshotStocks($this->db, array_column($items, 'product_id')) : [];

        $this->db->beginTransaction();
        $this->db->prepare(
            'INSERT INTO donations (user_id, association_id, donor_name, donor_email, type, amount, message, anonymous, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            (int) $user['id'],
            (int) $association['id'],
            $name,
            $email,
            $type,
            round($amount, 2),
            $message,
            isset($_POST['anonymous']) ? 1 : 0,
            'pending',
            date('Y-m-d H:i:s'),
        ]);
        $donationId = (int) $this->db->lastInsertId();

        $itemStmt  = $this->db->prepare('INSERT INTO donation_items (donation_id, product_id, quantity) VALUES (?, ?, ?)');
        $stockStmt = $this->db->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?');
        foreach ($items as $item) {
            $itemStmt->execute([$donationId, $item['product_id'], $item['quantity']]);
            $stockStmt->execute([$item['quantity'], $item['product_id']]);
        }
        $this->db->commit();

        if ($stockSnap) {
            StockAlertService::notifyIfDroppedBelowThreshold($this->db, $stockSnap);
        }

        flash('Thank you! Your donation to ' . $association['name'] . ' is registered.');
        $this->redirect('my-donations');
    }

    public function mine()
    {
        $this->title = "My donations | Par'Axis";
        $user        = currentUser();
        $rows        = [];

        if ($user) {
            $dStmt = $this->db->prepare(
                'SELECT d.*, a.name AS association_name FROM donations d LEFT JOIN associations a ON a.id = d.association_id WHERE d.user_id = ? ORDER BY d.id DESC'
            );
            $dStmt->execute([(int) $user['id']]);
            $iStmt = $this->db->prepare(
                'SELECT di.*, p.name AS product_name, p.emoji AS product_emoji, p.price AS product_price
                 FROM donation_items di LEFT JOIN products p ON p.id = di.product_id WHERE di.donation_id = ?'
            );

            foreach ($dStmt->fetchAll() as $dr) {
                $d                = Donation::fromArray($dr)->toArray();
                $d['association'] = ['name' => $dr['association_name'] ?? 'Deleted association'];
                $d['cancellable'] = in_array($d['status'], Donation::CANCELLABLE, true);
                $iStmt->execute([$d['id']]);
                $d['items'] = array_map(fn($ir) => [
                    'id'       => (int) $ir['id'],
                    'quantity' => (int) $ir['quantity'],
                    'product'  => [
                        'name'  => $ir['product_name'] ?? 'Deleted product',
                        'emoji' => $ir['product_emoji'] ?? '📦',
                        'price' => (float) ($ir['product_price'] ?? 0),
                    ],
                ], $iStmt->fetchAll());
                $rows[] = $d;
            }
        }
        $this->render('FrontOffice/my-donations', ['user' => $user, 'rows' => $rows, 'flash' => takeFlash()]);
    }

    public function cancel()
    {
        $user = currentUser();
        if ($this->isPost()) {
            $this->checkCsrf('my-donations');
            if ($user) {
                $id    = (int) ($_POST['donation_id'] ?? 0);
                $dStmt = $this->db->prepare('SELECT * FROM donations WHERE id = ? LIMIT 1');
                $dStmt->execute([$id]);
                $d = $dStmt->fetch();

                if (!$d || (int) ($d['user_id'] ?? 0) !== (int) $user['id']) {
                    flash('Donation not found in your account.', true);
                } elseif (!in_array($d['status'], Donation::CANCELLABLE, true)) {
                    flash('Only a pending donation can be cancelled.', true);
                } else {
                    $this->db->beginTransaction();
                    $this->db->prepare("UPDATE donations SET status = 'cancelled' WHERE id = ?")->execute([$id]);
                    $items = $this->db->prepare('SELECT product_id, quantity FROM donation_items WHERE donation_id = ?');
                    $items->execute([$id]);
                    $upd = $this->db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                    foreach ($items->fetchAll() as $it) {
                        $upd->execute([(int) $it['quantity'], (int) $it['product_id']]);
                    }
                    $this->db->commit();
                    flash('Donation cancelled');
                }
            }
        }
        $this->redirect('my-donations');
    }

    /** Downloads a PDF donation receipt for the owner or an admin. */
    public function receipt()
    {
        $user = currentUser();
        if (!$user) {
            $this->redirect('login', ['next' => 'my-donations']);
        }
        $id    = (int) ($_GET['id'] ?? 0);
        $dStmt = $this->db->prepare('SELECT * FROM donations WHERE id = ? LIMIT 1');
        $dStmt->execute([$id]);
        $d = $dStmt->fetch();

        if (!$d || (!isAdmin() && (int) ($d['user_id'] ?? 0) !== (int) $user['id'])) {
            flash('Donation receipt not found or access denied.', true);
            $this->redirect(isAdmin() ? 'donations-admin' : 'my-donations');
        }
        if (($d['status'] ?? '') === 'cancelled') {
            flash('Receipts are not available for cancelled donations.', true);
            $this->redirect(isAdmin() ? 'donations-admin' : 'my-donations');
        }

        $aStmt = $this->db->prepare(
            'SELECT a.*, c.name AS category_name FROM associations a LEFT JOIN categories c ON c.id = a.category_id WHERE a.id = ? LIMIT 1'
        );
        $aStmt->execute([(int) $d['association_id']]);
        $association = $aStmt->fetch() ?: ['name' => 'Partner Association', 'category_name' => 'Community Cause'];

        $iStmt = $this->db->prepare(
            'SELECT di.*, p.name AS product_name, p.price AS product_price
             FROM donation_items di LEFT JOIN products p ON p.id = di.product_id WHERE di.donation_id = ?'
        );
        $iStmt->execute([$id]);
        $items = array_map(fn($ir) => [
            'quantity' => (int) $ir['quantity'],
            'product'  => [
                'name'  => $ir['product_name'] ?? 'Care product',
                'price' => (float) ($ir['product_price'] ?? 0),
            ],
        ], $iStmt->fetchAll());

        PdfReceipt::outputDonationReceipt($d, $association, $items);
    }

    private function back($error)
    {
        flash($error, true);
        $this->redirect('donations');
    }
}
