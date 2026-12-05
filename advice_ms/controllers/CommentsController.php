<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/ArticleComment.php';
require_once __DIR__ . '/../services/ModerationService.php';

class CommentsController extends Controller
{
    protected $page   = 'comments';
    protected $title  = "Comments | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $statusFilter = $_GET['status'] ?? '';
        if (!in_array($statusFilter, ['approved', 'flagged', 'rejected'], true)) {
            $statusFilter = '';
        }

        $sql = 'SELECT c.*, a.title AS article_title FROM article_comments c LEFT JOIN articles a ON a.id = c.article_id';
        $params = [];
        if ($statusFilter !== '') {
            $sql     .= ' WHERE c.status = ?';
            $params[] = $statusFilter;
        }
        $sql .= " ORDER BY (c.status = 'flagged') DESC, c.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $comments = [];
        foreach ($stmt->fetchAll() as $row) {
            $c                  = ArticleComment::fromArray($row)->toArray();
            $c['article_title'] = $row['article_title'] ?? '—';
            $comments[]         = $c;
        }

        $cntRow = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'flagged') AS flagged,
                    SUM(status = 'approved') AS approved
             FROM article_comments"
        )->fetch();

        $this->render('BackOffice/comments', [
            'comments'     => $comments,
            'statusFilter' => $statusFilter,
            'counts'       => array_map('intval', $cntRow ?: []),
            'flash'        => takeFlash(),
        ]);
    }

    public function approve()
    {
        if ($this->isPost()) {
            $this->checkCsrf('comments');
            $id = (int) ($_POST['comment_id'] ?? 0);
            $this->db->prepare("UPDATE article_comments SET status = 'approved', flagged_reason = NULL WHERE id = ?")->execute([$id]);
            flash('Comment approved');
        }
        $this->redirect('comments');
    }

    public function mask()
    {
        if ($this->isPost()) {
            $this->checkCsrf('comments');
            $id   = (int) ($_POST['comment_id'] ?? 0);
            $stmt = $this->db->prepare('SELECT content FROM article_comments WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            if ($row = $stmt->fetch()) {
                $clean = ModerationService::mask($row['content']);
                $this->db->prepare("UPDATE article_comments SET content = ?, status = 'approved', flagged_reason = NULL WHERE id = ?")
                    ->execute([$clean, $id]);
                flash('Profanity masked and comment approved');
            }
        }
        $this->redirect('comments');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('comments');
            $id = (int) ($_POST['comment_id'] ?? 0);
            $this->db->prepare('DELETE FROM article_comments WHERE id = ?')->execute([$id]);
            flash('Comment deleted');
        }
        $this->redirect('comments');
    }
}
