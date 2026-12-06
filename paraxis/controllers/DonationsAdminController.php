<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Donation.php';

/** Back office: list of donations, status management, delete. */
class DonationsAdminController extends Controller
{
    protected $page   = 'donations-admin';
    protected $title  = "Donations | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $filters = $this->filters();
        $where   = [];
        $params  = [];
        if ($filters['association']) {
            $where[]  = 'd.association_id = ?';
            $params[] = $filters['association'];
        }
        if ($filters['type'] !== '') {
            $where[]  = 'd.type = ?';
            $params[] = $filters['type'];
        }
        if ($filters['status'] !== '') {
            $where[]  = 'd.status = ?';
            $params[] = $filters['status'];
        }
        if ($filters['q'] !== '') {
            $like     = '%' . addcslashes(mb_strtolower($filters['q']), '%_\\') . '%';
            $where[]  = '(LOWER(d.donor_name) LIKE ? OR LOWER(d.donor_email) LIKE ? OR LOWER(d.message) LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $sql = 'SELECT d.*, a.name AS association_name FROM donations d LEFT JOIN associations a ON a.id = d.association_id'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY d.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $iStmt = $this->db->prepare(
            'SELECT di.*, p.name AS product_name, p.emoji AS product_emoji, p.price AS product_price
             FROM donation_items di LEFT JOIN products p ON p.id = di.product_id WHERE di.donation_id = ?'
        );

        $rows = [];
        foreach ($stmt->fetchAll() as $dr) {
            $d                     = Donation::fromArray($dr)->toArray();
            $d['association_name'] = $dr['association_name'] ?? 'Deleted association';
            $d['pill']             = Donation::PILLS[$d['status']] ?? 'pending';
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

        $sRow = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'pending') AS pending,
                    COALESCE(SUM(CASE WHEN status IN ('confirmed', 'delivered') AND type = 'money' THEN amount ELSE 0 END), 0) AS money,
                    COALESCE(SUM(CASE WHEN status IN ('confirmed', 'delivered') AND type = 'product' THEN amount ELSE 0 END), 0) AS products
             FROM donations"
        )->fetch();

        $stats = [
            'total'    => (int) ($sRow['total'] ?? 0),
            'pending'  => (int) ($sRow['pending'] ?? 0),
            'money'    => round((float) ($sRow['money'] ?? 0), 2),
            'products' => round((float) ($sRow['products'] ?? 0), 2),
        ];

        $associations = $this->db->query('SELECT id, name FROM associations ORDER BY id ASC')->fetchAll();

        $this->render('BackOffice/donations-admin', [
            'rows'         => $rows,
            'stats'        => $stats,
            'filters'      => $filters,
            'types'        => Donation::TYPES,
            'statuses'     => Donation::STATUSES,
            'associations' => $associations,
            'flash'        => takeFlash(),
        ]);
    }

    public function status()
    {
        $f = $this->filtersFromPost();
        if ($this->isPost()) {
            $this->checkCsrf('donations-admin', $f);
            $id     = (int) ($_POST['donation_id'] ?? 0);
            $status = $_POST['status'] ?? '';

            $s = $this->db->prepare('SELECT * FROM donations WHERE id = ? LIMIT 1');
            $s->execute([$id]);
            $d = $s->fetch();

            if ($d && in_array($status, Donation::STATUSES, true) && $status !== $d['status']) {
                if ($d['status'] === 'delivered' && $status === 'cancelled') {
                    flash('A delivered donation cannot be cancelled.', true);
                } elseif ($d['status'] === 'cancelled' && $d['type'] === 'product' && !$this->stockAvailable($id)) {
                    flash('Not enough stock to re-open this product donation.', true);
                } else {
                    $this->db->beginTransaction();
                    if ($status === 'cancelled') {
                        $this->moveStock($id, +1);
                    } elseif ($d['status'] === 'cancelled') {
                        $this->moveStock($id, -1);
                    }
                    $this->db->prepare('UPDATE donations SET status = ? WHERE id = ?')->execute([$status, $id]);
                    $this->db->commit();
                    flash('Donation #' . $id . ' → ' . $status);
                }
            }
        }
        $this->redirect('donations-admin', $f);
    }

    public function delete()
    {
        $f = $this->filtersFromPost();
        if ($this->isPost()) {
            $this->checkCsrf('donations-admin', $f);
            $id = (int) ($_POST['donation_id'] ?? 0);
            $s  = $this->db->prepare('SELECT status FROM donations WHERE id = ? LIMIT 1');
            $s->execute([$id]);
            if ($d = $s->fetch()) {
                $this->db->beginTransaction();
                if (in_array($d['status'], ['pending', 'confirmed'], true)) {
                    $this->moveStock($id, +1);
                }
                $this->db->prepare('DELETE FROM donations WHERE id = ?')->execute([$id]);
                $this->db->commit();
                flash('Donation deleted');
            }
        }
        $this->redirect('donations-admin', $f);
    }

    private function moveStock($donationId, $direction)
    {
        $items = $this->db->prepare('SELECT product_id, quantity FROM donation_items WHERE donation_id = ?');
        $items->execute([$donationId]);
        $upd = $this->db->prepare('UPDATE products SET stock = GREATEST(0, stock + ?) WHERE id = ?');
        foreach ($items->fetchAll() as $it) {
            $upd->execute([$direction * (int) $it['quantity'], (int) $it['product_id']]);
        }
    }

    private function stockAvailable($donationId)
    {
        $stmt = $this->db->prepare(
            'SELECT di.quantity, COALESCE(p.stock, 0) AS stock FROM donation_items di LEFT JOIN products p ON p.id = di.product_id WHERE di.donation_id = ?'
        );
        $stmt->execute([$donationId]);
        foreach ($stmt->fetchAll() as $r) {
            if ((int) $r['stock'] < (int) $r['quantity']) {
                return false;
            }
        }
        return true;
    }

    private function filters()
    {
        $type   = $_GET['type'] ?? '';
        $status = $_GET['status'] ?? '';
        return [
            'association' => (int) ($_GET['association'] ?? 0),
            'type'        => isset(Donation::TYPES[$type]) ? $type : '',
            'status'      => in_array($status, Donation::STATUSES, true) ? $status : '',
            'q'           => trim($_GET['q'] ?? ''),
        ];
    }

    private function filtersFromPost()
    {
        return array_filter([
            'association' => (int) ($_POST['f_association'] ?? 0) ?: null,
            'type'        => $_POST['f_type'] ?? null,
            'status'      => $_POST['f_status'] ?? null,
            'q'           => $_POST['f_q'] ?? null,
        ], fn($v) => $v !== null && $v !== '');
    }
}
