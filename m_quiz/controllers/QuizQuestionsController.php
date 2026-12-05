<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Quiz.php';
require_once __DIR__ . '/../models/QuizQuestion.php';

class QuizQuestionsController extends Controller
{
    protected $page   = 'quiz-questions';
    protected $title  = "Quiz questions | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $rows = $this->db->query(
            'SELECT qq.*, q.title AS quiz_title, p.name AS product_name, p.emoji AS product_emoji, a.title AS article_title
             FROM quiz_questions qq
             LEFT JOIN quizzes q ON q.id = qq.quiz_id
             LEFT JOIN products p ON p.id = qq.product_id
             LEFT JOIN articles a ON a.id = qq.article_id
             ORDER BY qq.id DESC'
        )->fetchAll();

        $questions = [];
        foreach ($rows as $row) {
            $qq                  = QuizQuestion::fromArray($row)->toArray();
            $qq['quiz_title']    = $row['quiz_title'] ?? '—';
            $qq['product_label'] = $row['product_name'] ? ($row['product_emoji'] . ' ' . $row['product_name']) : '—';
            $qq['article_label'] = $row['article_title'] ?? '—';
            $questions[]         = $qq;
        }

        $quizzes = array_map(
            fn($r) => Quiz::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM quizzes ORDER BY id ASC')->fetchAll()
        );
        $products = array_map(
            fn($r) => Product::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM products ORDER BY name ASC')->fetchAll()
        );
        $articles = array_map(
            fn($r) => Article::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM articles WHERE published = 1 ORDER BY title ASC')->fetchAll()
        );

        $this->render('BackOffice/quiz-questions', [
            'questions' => $questions,
            'quizzes'   => $quizzes,
            'products'  => $products,
            'articles'  => $articles,
            'flash'     => takeFlash(),
        ]);
    }

    public function create()
    {
        if ($this->isPost()) {
            $this->checkCsrf('quiz-questions');
            $quizId   = (int) ($_POST['quiz_id'] ?? 0);
            $question = trim($_POST['question'] ?? '');
            $options  = [];
            foreach (QuizQuestion::OPTIONS as $o) {
                $options['option_' . $o] = trim($_POST['option_' . $o] ?? '');
            }
            $correct   = $_POST['correct_option'] ?? '';
            $productId = (int) ($_POST['product_id'] ?? 0);
            $articleId = (int) ($_POST['article_id'] ?? 0);

            $qChk = $this->db->prepare('SELECT id FROM quizzes WHERE id = ? LIMIT 1');
            $qChk->execute([$quizId]);

            $pOk = false;
            if ($productId > 0) {
                $ps = $this->db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
                $ps->execute([$productId]);
                $pOk = (bool) $ps->fetch();
            }
            $aOk = false;
            if ($articleId > 0) {
                $as = $this->db->prepare('SELECT id FROM articles WHERE id = ? LIMIT 1');
                $as->execute([$articleId]);
                $aOk = (bool) $as->fetch();
            }

            if ($qChk->fetch() && $question !== '' && !in_array('', $options, true)
                && in_array($correct, QuizQuestion::OPTIONS, true)) {
                $this->db->prepare(
                    'INSERT INTO quiz_questions (quiz_id, product_id, article_id, question, option_a, option_b, option_c, correct_option)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $quizId,
                    $pOk ? $productId : null,
                    $aOk ? $articleId : null,
                    $question,
                    $options['option_a'],
                    $options['option_b'],
                    $options['option_c'],
                    $correct,
                ]);
                flash('Question added');
            }
        }
        $this->redirect('quiz-questions');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('quiz-questions');
            $id = (int) ($_POST['question_id'] ?? 0);
            $this->db->prepare('DELETE FROM quiz_questions WHERE id = ?')->execute([$id]);
            flash('Question deleted');
        }
        $this->redirect('quiz-questions');
    }
}
