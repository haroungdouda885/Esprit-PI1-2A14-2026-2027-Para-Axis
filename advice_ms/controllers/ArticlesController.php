<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Event.php';

class ArticlesController extends Controller
{
    protected $page   = 'articles';
    protected $title  = "Articles | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $rows = $this->db->query(
            'SELECT a.*, e.title AS event_title,
                    (SELECT COUNT(*) FROM article_comments c WHERE c.article_id = a.id) AS comment_count
             FROM articles a LEFT JOIN events e ON e.id = a.event_id ORDER BY a.id DESC'
        )->fetchAll();

        $articles = [];
        foreach ($rows as $row) {
            $a                  = Article::fromArray($row)->toArray();
            $a['comment_count'] = (int) ($row['comment_count'] ?? 0);
            $a['event']         = $row['event_title'] ? ['title' => $row['event_title']] : null;
            $articles[]         = $a;
        }

        $events = array_map(
            fn($r) => Event::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM events ORDER BY event_date DESC')->fetchAll()
        );

        $this->render('BackOffice/articles', [
            'articles' => $articles,
            'events'   => $events,
            'flash'    => takeFlash(),
        ]);
    }

    public function create()
    {
        if ($this->isPost()) {
            $this->checkCsrf('articles');
            $title   = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            if ($title !== '' && $content !== '') {
                $eventId = (int) ($_POST['event_id'] ?? 0);
                $evOk    = false;
                if ($eventId > 0) {
                    $es = $this->db->prepare('SELECT id FROM events WHERE id = ? LIMIT 1');
                    $es->execute([$eventId]);
                    $evOk = (bool) $es->fetch();
                }

                $this->db->prepare(
                    'INSERT INTO articles (event_id, title, author, emoji, published, content, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $evOk ? $eventId : null,
                    $title,
                    trim($_POST['author'] ?? '') ?: 'Pharmacy team',
                    trim($_POST['emoji'] ?? '') ?: '📝',
                    isset($_POST['published']) ? 1 : 0,
                    $content,
                    date('Y-m-d H:i:s'),
                ]);
                flash('Article added');
            }
        }
        $this->redirect('articles');
    }

    public function status()
    {
        if ($this->isPost()) {
            $this->checkCsrf('articles');
            $published = ($_POST['published'] ?? '0') === '1' ? 1 : 0;
            $id        = (int) ($_POST['article_id'] ?? 0);
            $this->db->prepare('UPDATE articles SET published = ? WHERE id = ?')->execute([$published, $id]);
            flash('Article status updated');
        }
        $this->redirect('articles');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('articles');
            $id = (int) ($_POST['article_id'] ?? 0);
            $this->db->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
            flash('Article deleted');
        }
        $this->redirect('articles');
    }
}
