<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Category.php';

/**
 * Back office: categories of the shop (type 'product') and associations (type 'association').
 */
class CategoriesController extends Controller
{
    protected $page   = 'categories';
    protected $title  = "Categories | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $type = $_GET['type'] ?? '';
        if (!isset(Category::TYPES[$type])) {
            $type = '';
        }

        if ($type === '') {
            $rows = $this->db->query('SELECT * FROM categories ORDER BY id DESC')->fetchAll();
        } else {
            $stmt = $this->db->prepare('SELECT * FROM categories WHERE type = ? ORDER BY id DESC');
            $stmt->execute([$type]);
            $rows = $stmt->fetchAll();
        }

        $categories = [];
        foreach ($rows as $row) {
            $c = Category::fromArray($row)->toArray();
            if ($c['type'] === 'association') {
                $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM associations WHERE category_id = ?');
            } else {
                $cntStmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            }
            $cntStmt->execute([$c['id']]);
            $c['item_count'] = (int) $cntStmt->fetchColumn();
            $categories[]    = $c;
        }

        $countRow = $this->db->query(
            "SELECT COUNT(*) AS all_cnt, SUM(type = 'product') AS prod_cnt, SUM(type = 'association') AS assoc_cnt FROM categories"
        )->fetch();

        $edit = null;
        if (isset($_GET['edit'])) {
            $es = $this->db->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
            $es->execute([(int) $_GET['edit']]);
            if ($er = $es->fetch()) {
                $edit = Category::fromArray($er)->toArray();
            }
        }

        $this->render('BackOffice/categories', [
            'categories' => $categories,
            'type'       => $type,
            'types'      => Category::TYPES,
            'counts'     => [
                ''            => (int) ($countRow['all_cnt'] ?? 0),
                'product'     => (int) ($countRow['prod_cnt'] ?? 0),
                'association' => (int) ($countRow['assoc_cnt'] ?? 0),
            ],
            'edit'       => $edit,
            'flash'      => takeFlash(),
        ]);
    }

    public function create()
    {
        $back = ['type' => $_POST['type'] ?? ''];
        if ($this->isPost()) {
            $this->checkCsrf('categories', $back);
            $id   = (int) ($_POST['category_id'] ?? 0);
            $old  = null;
            if ($id) {
                $s = $this->db->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
                $s->execute([$id]);
                if ($r = $s->fetch()) {
                    $old = Category::fromArray($r);
                }
            }

            $data = [
                'type'        => $_POST['type'] ?? '',
                'name'        => trim($_POST['name'] ?? ''),
                'emoji'       => trim($_POST['emoji'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
            ];

            $error = null;
            if (!isset(Category::TYPES[$data['type']])) {
                $error = 'Please choose the type: product or association.';
            } elseif (mb_strlen($data['name']) < 2) {
                $error = 'The name must have at least 2 characters.';
            } elseif (mb_strlen($data['emoji']) > 4) {
                $error = 'The emoji must be 1 emoji (or empty).';
            } elseif ($old && $old->getType() !== $data['type']) {
                $tbl = $old->getType() === 'association' ? 'associations' : 'products';
                $cs  = $this->db->prepare("SELECT COUNT(*) FROM {$tbl} WHERE category_id = ?");
                $cs->execute([$id]);
                if ((int) $cs->fetchColumn() > 0) {
                    $error = 'This category is used: its type cannot be changed.';
                }
            }

            if (!$error) {
                $dup = $this->db->prepare('SELECT id FROM categories WHERE type = ? AND LOWER(name) = LOWER(?) AND id <> ? LIMIT 1');
                $dup->execute([$data['type'], $data['name'], $id]);
                if ($dup->fetch()) {
                    $error = 'This category already exists.';
                }
            }

            if ($error) {
                flash($error, true);
                $this->redirect('categories', $id ? ['edit' => $id] : $back);
            }

            if ($old) {
                $this->db->prepare('UPDATE categories SET type = ?, name = ?, emoji = ?, description = ? WHERE id = ?')
                    ->execute([$data['type'], $data['name'], $data['emoji'], $data['description'], $id]);
                flash('Category updated');
            } else {
                $this->db->prepare('INSERT INTO categories (type, name, emoji, description) VALUES (?, ?, ?, ?)')
                    ->execute([$data['type'], $data['name'], $data['emoji'], $data['description']]);
                flash('Category added');
            }
        }
        $this->redirect('categories', $back);
    }

    public function delete()
    {
        $typeFilter = $_POST['type_filter'] ?? '';
        if ($this->isPost()) {
            $this->checkCsrf('categories', ['type' => $typeFilter]);
            $id = (int) ($_POST['category_id'] ?? 0);
            $s  = $this->db->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
            $s->execute([$id]);
            $row = $s->fetch();
            if ($row) {
                $c = Category::fromArray($row);
                if ($c->getType() === 'association') {
                    $chk = $this->db->prepare('SELECT COUNT(*) FROM associations WHERE category_id = ?');
                    $chk->execute([$id]);
                    if ((int) $chk->fetchColumn() > 0) {
                        flash('Associations use this category: give them another category first.', true);
                    } else {
                        $this->db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                        flash('Category deleted');
                    }
                } else {
                    $locked = $this->db->prepare(
                        'SELECT COUNT(*) FROM donation_items di JOIN products p ON p.id = di.product_id WHERE p.category_id = ?'
                    );
                    $locked->execute([$id]);
                    if ((int) $locked->fetchColumn() > 0) {
                        flash('A product of this category is part of a donation: the category cannot be deleted.', true);
                    } else {
                        $this->db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                        flash('Category and its products deleted');
                    }
                }
            }
        }
        $this->redirect('categories', ['type' => $typeFilter]);
    }
}
