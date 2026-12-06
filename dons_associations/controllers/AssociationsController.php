<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Association.php';

/** Back office: CRUD of partner associations with goal tracking. */
class AssociationsController extends Controller
{
    protected $page   = 'associations';
    protected $title  = "Associations | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $rows = $this->db->query(
            'SELECT a.*, c.name AS category_name, c.emoji AS category_emoji
             FROM associations a LEFT JOIN categories c ON c.id = a.category_id ORDER BY a.id DESC'
        )->fetchAll();

        $recvStmt = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE association_id = ? AND status IN ('confirmed', 'delivered')");
        $cntStmt  = $this->db->prepare('SELECT COUNT(*) FROM donations WHERE association_id = ?');

        $associations = [];
        foreach ($rows as $row) {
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
            $associations[]     = $a;
        }

        $stats = [
            'total'    => count($associations),
            'active'   => count(array_filter($associations, fn($a) => (int) $a['active'] === 1)),
            'received' => round((float) $this->db->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status IN ('confirmed', 'delivered')")->fetchColumn(), 2),
            'donors'   => (int) $this->db->query('SELECT COUNT(DISTINCT LOWER(donor_email)) FROM donations')->fetchColumn(),
        ];

        $edit = null;
        if (isset($_GET['edit'])) {
            $es = $this->db->prepare('SELECT * FROM associations WHERE id = ? LIMIT 1');
            $es->execute([(int) $_GET['edit']]);
            if ($er = $es->fetch()) {
                $edit = Association::fromArray($er)->toArray();
            }
        }

        $categories = $this->db->query("SELECT * FROM categories WHERE type = 'association' ORDER BY id ASC")->fetchAll();

        $this->render('BackOffice/associations', [
            'associations' => $associations,
            'stats'        => $stats,
            'edit'         => $edit,
            'categories'   => $categories,
            'flash'        => takeFlash(),
        ]);
    }

    public function save()
    {
        if ($this->isPost()) {
            $id = (int) ($_POST['association_id'] ?? 0);
            $this->checkCsrf('associations', $id ? ['edit' => $id] : []);

            $data = [
                'name'        => trim($_POST['name'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'category_id' => (int) ($_POST['category_id'] ?? 0),
                'email'       => trim($_POST['email'] ?? ''),
                'phone'       => trim($_POST['phone'] ?? ''),
                'address'     => trim($_POST['address'] ?? ''),
                'logo'        => trim($_POST['logo'] ?? ''),
                'goal_amount' => round((float) str_replace(',', '.', (string) ($_POST['goal_amount'] ?? '1000')), 2),
                'active'      => isset($_POST['active']) ? 1 : 0,
            ];

            $catChk = $this->db->prepare("SELECT id FROM categories WHERE id = ? AND type = 'association' LIMIT 1");
            $catChk->execute([$data['category_id']]);

            $error = null;
            if (mb_strlen($data['name']) < 3) {
                $error = 'The name must have at least 3 characters.';
            } elseif (!$catChk->fetch()) {
                $error = 'Please choose a category (add association categories in Categories).';
            } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email.';
            } elseif ($data['phone'] !== '' && !preg_match('/^[0-9 +]{8,15}$/', $data['phone'])) {
                $error = 'The phone must contain 8 to 15 digits.';
            } elseif ($data['logo'] !== '' && !filter_var($data['logo'], FILTER_VALIDATE_URL)) {
                $error = 'The logo must be a link (https://...) or stay empty.';
            } elseif ($data['goal_amount'] < 10) {
                $error = 'The donation goal must be at least 10 DT.';
            } elseif (mb_strlen($data['description']) < 10) {
                $error = 'The description must have at least 10 characters.';
            } else {
                $dup = $this->db->prepare('SELECT id FROM associations WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1');
                $dup->execute([$data['name'], $id]);
                if ($dup->fetch()) {
                    $error = 'An association with this name already exists.';
                }
            }

            if ($error) {
                flash($error, true);
                $this->redirect('associations', $id ? ['edit' => $id] : []);
            }

            $chk = $id ? $this->db->prepare('SELECT id FROM associations WHERE id = ? LIMIT 1') : null;
            if ($chk) {
                $chk->execute([$id]);
            }
            if ($chk && $chk->fetch()) {
                $this->db->prepare(
                    'UPDATE associations SET category_id = ?, name = ?, description = ?, email = ?, phone = ?, address = ?, logo = ?, goal_amount = ?, active = ? WHERE id = ?'
                )->execute([
                    $data['category_id'], $data['name'], $data['description'], $data['email'],
                    $data['phone'], $data['address'], $data['logo'], $data['goal_amount'], $data['active'], $id,
                ]);
                flash('Association updated');
            } else {
                $this->db->prepare(
                    'INSERT INTO associations (category_id, name, description, email, phone, address, logo, goal_amount, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $data['category_id'], $data['name'], $data['description'], $data['email'],
                    $data['phone'], $data['address'], $data['logo'], $data['goal_amount'], $data['active'], date('Y-m-d H:i:s'),
                ]);
                flash('Association created');
            }
        }
        $this->redirect('associations');
    }

    public function toggle()
    {
        if ($this->isPost()) {
            $this->checkCsrf('associations');
            $id = (int) ($_POST['association_id'] ?? 0);
            $s  = $this->db->prepare('SELECT active FROM associations WHERE id = ? LIMIT 1');
            $s->execute([$id]);
            if ($row = $s->fetch()) {
                $next = (int) $row['active'] === 1 ? 0 : 1;
                $this->db->prepare('UPDATE associations SET active = ? WHERE id = ?')->execute([$next, $id]);
                flash($next === 0 ? 'Association hidden' : 'Association visible');
            }
        }
        $this->redirect('associations');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('associations');
            $id  = (int) ($_POST['association_id'] ?? 0);
            $cnt = $this->db->prepare('SELECT COUNT(*) FROM donations WHERE association_id = ?');
            $cnt->execute([$id]);
            if ((int) $cnt->fetchColumn() > 0) {
                flash('This association has received donations: hide it instead of deleting it.', true);
            } else {
                $this->db->prepare('DELETE FROM associations WHERE id = ?')->execute([$id]);
                flash('Association deleted');
            }
        }
        $this->redirect('associations');
    }
}
