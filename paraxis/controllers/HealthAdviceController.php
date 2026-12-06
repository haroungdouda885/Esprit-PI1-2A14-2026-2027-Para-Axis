<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/ArticleComment.php';
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../services/ModerationService.php';

/** Front office of the Health advice module. */
class HealthAdviceController extends Controller
{
    protected $page   = 'health-advice';
    protected $title  = "Health advice | Par'Axis";
    protected $layout = 'FrontOffice';

    public function index()
    {
        $rows     = $this->db->query('SELECT * FROM articles WHERE published = 1 ORDER BY views DESC, id ASC')->fetchAll();
        $articles = array_map(fn($r) => Article::fromArray($r)->toArray(), $rows);

        $this->render('FrontOffice/health-advice', ['articles' => $articles]);
    }

    public function show()
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare('SELECT * FROM articles WHERE id = ? AND published = 1 LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->redirect('health-advice');
        }

        // Increment view counter once per session per article
        if (empty($_SESSION['viewed_articles'][$id])) {
            $this->db->prepare('UPDATE articles SET views = views + 1 WHERE id = ?')->execute([$id]);
            $_SESSION['viewed_articles'][$id] = true;
            $row['views'] = (int) ($row['views'] ?? 0) + 1;
        }

        $article = Article::fromArray($row)->toArray();

        $event = null;
        if (!empty($article['event_id'])) {
            $evStmt = $this->db->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
            $evStmt->execute([(int) $article['event_id']]);
            if ($evRow = $evStmt->fetch()) {
                $event = Event::fromArray($evRow)->toArray();
            }
        }

        $cStmt = $this->db->prepare("SELECT * FROM article_comments WHERE article_id = ? AND status = 'approved' ORDER BY id ASC");
        $cStmt->execute([$article['id']]);
        $comments = array_map(fn($r) => ArticleComment::fromArray($r)->toArray(), $cStmt->fetchAll());

        $this->title = $article['title'] . " | Par'Axis";

        $this->render('FrontOffice/article', [
            'article'  => $article,
            'event'    => $event,
            'comments' => $comments,
            'user'     => currentUser(),
            'sent'     => isset($_GET['sent']),
            'flash'    => takeFlash(),
        ]);
    }

    public function comment()
    {
        $articleId = (int) ($_POST['article_id'] ?? 0);
        if ($this->isPost()) {
            $this->checkCsrf($articleId ? 'article' : 'health-advice', $articleId ? ['id' => $articleId] : []);
        }

        $stmt = $this->db->prepare('SELECT id, published FROM articles WHERE id = ? LIMIT 1');
        $stmt->execute([$articleId]);
        $article = $stmt->fetch();

        $user    = currentUser();
        $content = trim($_POST['content'] ?? '');

        if ($this->isPost() && $user && $article && (int) $article['published'] === 1 && $content !== '') {
            $mod = ModerationService::inspect($content);
            if ($mod['flagged']) {
                $reason = 'Auto-flagged profanity: ' . implode(', ', $mod['matches']);
                $this->db->prepare(
                    "INSERT INTO article_comments (article_id, user_id, author, content, status, flagged_reason, created_at)
                     VALUES (?, ?, ?, ?, 'flagged', ?, ?)"
                )->execute([$articleId, (int) $user['id'], $user['name'], $content, $reason, date('Y-m-d H:i:s')]);
                flash('Your comment triggered our automatic moderation filter and is pending moderator review.', true);
                $this->redirect('article', ['id' => $articleId]);
            }

            $this->db->prepare(
                "INSERT INTO article_comments (article_id, user_id, author, content, status, created_at)
                 VALUES (?, ?, ?, ?, 'approved', ?)"
            )->execute([$articleId, (int) $user['id'], $user['name'], $content, date('Y-m-d H:i:s')]);
            $this->redirect('article', ['id' => $articleId, 'sent' => 1]);
        }

        $article ? $this->redirect('article', ['id' => $articleId]) : $this->redirect('health-advice');
    }
}
