<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Quiz.php';

class QuizzesController extends Controller
{
    protected $page   = 'quizzes';
    protected $title  = "Quizzes | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $rows = $this->db->query(
            'SELECT q.*, p.name AS p_name, p.emoji AS p_emoji,
                    (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
                    (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id) AS attempt_count
             FROM quizzes q LEFT JOIN products p ON p.id = q.product_id ORDER BY q.id DESC'
        )->fetchAll();

        $quizzes = [];
        foreach ($rows as $row) {
            $q                   = Quiz::fromArray($row)->toArray();
            $q['question_count'] = (int) ($row['question_count'] ?? 0);
            $q['attempt_count']  = (int) ($row['attempt_count'] ?? 0);
            $q['product']        = $row['p_name'] ? ['name' => $row['p_name'], 'emoji' => $row['p_emoji']] : null;
            $quizzes[]           = $q;
        }

        $products = array_map(
            fn($r) => Product::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM products ORDER BY id ASC')->fetchAll()
        );

        $this->render('BackOffice/quizzes', [
            'quizzes'  => $quizzes,
            'products' => $products,
            'flash'    => takeFlash(),
        ]);
    }

    public function create()
    {
        if ($this->isPost()) {
            $this->checkCsrf('quizzes');
            $title = trim($_POST['title'] ?? '');
            if ($title !== '') {
                $productId = (int) ($_POST['product_id'] ?? 0);
                $pOk       = false;
                if ($productId > 0) {
                    $ps = $this->db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
                    $ps->execute([$productId]);
                    $pOk = (bool) $ps->fetch();
                }

                $maxAttempts = max(0, (int) ($_POST['max_attempts'] ?? 3));
                $timePerQ    = max(0, (int) ($_POST['time_per_question'] ?? 30));

                $this->db->prepare(
                    'INSERT INTO quizzes (product_id, title, category, emoji, active, max_attempts, time_per_question, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $pOk ? $productId : null,
                    $title,
                    trim($_POST['category'] ?? '') ?: 'General',
                    trim($_POST['emoji'] ?? '') ?: '🧠',
                    isset($_POST['active']) ? 1 : 0,
                    $maxAttempts,
                    $timePerQ,
                    trim($_POST['description'] ?? ''),
                    date('Y-m-d H:i:s'),
                ]);
                flash('Quiz added');
            }
        }
        $this->redirect('quizzes');
    }

    public function status()
    {
        if ($this->isPost()) {
            $this->checkCsrf('quizzes');
            $active = ($_POST['active'] ?? '0') === '1' ? 1 : 0;
            $id     = (int) ($_POST['quiz_id'] ?? 0);
            $this->db->prepare('UPDATE quizzes SET active = ? WHERE id = ?')->execute([$active, $id]);
            flash('Quiz status updated');
        }
        $this->redirect('quizzes');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('quizzes');
            $id = (int) ($_POST['quiz_id'] ?? 0);
            $this->db->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$id]);
            flash('Quiz deleted');
        }
        $this->redirect('quizzes');
    }
}
