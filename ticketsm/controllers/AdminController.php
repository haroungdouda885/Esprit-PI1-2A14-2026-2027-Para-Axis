<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../models/TicketReply.php';
require_once __DIR__ . '/../services/TicketService.php';

/** BACK office — Support tickets. Admins only. */
class AdminController extends Controller
{
    protected $page   = 'admin';
    protected $title  = "Support tickets | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $autoClosed = TicketService::autoCloseStaleTickets($this->db);

        $statusFilter   = $_GET['status'] ?? '';
        $priorityFilter = $_GET['priority'] ?? '';
        if (!in_array($statusFilter, ['open', 'answered', 'closed'], true)) {
            $statusFilter = '';
        }
        if (!isset(Ticket::PRIORITIES[$priorityFilter])) {
            $priorityFilter = '';
        }

        $where  = [];
        $params = [];
        if ($statusFilter !== '') {
            $where[]  = 't.status = ?';
            $params[] = $statusFilter;
        }
        if ($priorityFilter !== '') {
            $where[]  = 't.priority = ?';
            $params[] = $priorityFilter;
        }

        $sql = 'SELECT t.*, p.name AS p_name, p.emoji AS p_emoji, trv.rating AS review_rating, trv.target_type AS review_target
                FROM tickets t
                LEFT JOIN products p ON p.id = t.product_id
                LEFT JOIN ticket_reviews trv ON trv.ticket_id = t.id'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY (t.status = 'closed') ASC, FIELD(t.priority, 'urgent', 'high', 'normal', 'low'), t.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $rStmt   = $this->db->prepare('SELECT * FROM ticket_replies WHERE ticket_id = ? ORDER BY id ASC');
        $tickets = [];
        foreach ($rows as $row) {
            $t            = Ticket::fromArray($row)->toArray();
            $t['product'] = $row['p_name'] ? ['name' => $row['p_name'], 'emoji' => $row['p_emoji']] : null;
            $t['review']  = $row['review_rating'] ? ['rating' => (int) $row['review_rating'], 'target_type' => $row['review_target']] : null;
            $rStmt->execute([$t['id']]);
            $t['replies'] = array_map(fn($rr) => TicketReply::fromArray($rr)->toArray(), $rStmt->fetchAll());
            $tickets[]    = $t;
        }

        $cntRow = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'open') AS open_cnt,
                    SUM(status = 'answered') AS answered_cnt,
                    SUM(status = 'closed') AS closed_cnt,
                    SUM(auto_closed = 1) AS auto_closed_cnt,
                    SUM(status <> 'closed' AND priority IN ('urgent', 'high')) AS priority_cnt
             FROM tickets"
        )->fetch();

        $flash = takeFlash();
        if (!$flash && $autoClosed > 0) {
            $flash = [
                'message' => $autoClosed . ' inactive ticket(s) (7+ days without customer reply) automatically closed & review email sent.',
                'error'   => false,
            ];
        }

        $this->render('BackOffice/admin', [
            'tickets'        => $tickets,
            'counts'         => array_map('intval', $cntRow ?: []),
            'statusFilter'   => $statusFilter,
            'priorityFilter' => $priorityFilter,
            'priorities'     => Ticket::PRIORITIES,
            'issueTypes'     => Ticket::ISSUE_TYPES,
            'flash'          => $flash,
        ]);
    }

    public function reply()
    {
        if ($this->isPost()) {
            $this->checkCsrf('admin');
            $id      = (int) ($_POST['ticket_id'] ?? 0);
            $message = trim($_POST['message'] ?? '');
            $chk     = $this->db->prepare('SELECT id FROM tickets WHERE id = ? LIMIT 1');
            $chk->execute([$id]);

            if ($message !== '' && $chk->fetch()) {
                $now = date('Y-m-d H:i:s');
                $this->db->beginTransaction();
                $this->db->prepare(
                    "INSERT INTO ticket_replies (ticket_id, message, author_role, created_at) VALUES (?, ?, 'admin', ?)"
                )->execute([$id, $message, $now]);
                $this->db->prepare("UPDATE tickets SET status = 'answered', answered_at = ? WHERE id = ?")
                    ->execute([$now, $id]);
                $this->db->commit();
                flash('Reply sent (status: answered). Auto-closes in 7 days if customer does not reply.');
            }
        }
        $this->redirect('admin');
    }

    public function status()
    {
        if ($this->isPost()) {
            $this->checkCsrf('admin');
            $id     = (int) ($_POST['ticket_id'] ?? 0);
            $status = $_POST['status'] ?? 'open';
            if (!in_array($status, ['open', 'answered', 'closed'], true)) {
                $status = 'open';
            }

            $chk = $this->db->prepare('SELECT status FROM tickets WHERE id = ? LIMIT 1');
            $chk->execute([$id]);
            $prev = $chk->fetchColumn();

            if ($prev !== false) {
                if ($status === 'closed' && $prev !== 'closed') {
                    $res = TicketService::closeAndInviteReview($this->db, $id, false);
                    $msg = 'Ticket #' . $id . ' closed.';
                    if (!empty($res['link'])) {
                        $msg .= showDebug()
                            ? ' Rating email sent! Dev link: ' . $res['link']
                            : ' Rating invitation email sent to the customer.';
                    }
                    flash($msg);
                } elseif ($status === 'answered') {
                    $this->db->prepare('UPDATE tickets SET status = ?, answered_at = COALESCE(answered_at, NOW()), closed_at = NULL WHERE id = ?')
                        ->execute([$status, $id]);
                    flash('Ticket #' . $id . ' marked as answered.');
                } else {
                    $this->db->prepare('UPDATE tickets SET status = ?, closed_at = NULL WHERE id = ?')
                        ->execute([$status, $id]);
                    flash('Ticket #' . $id . ' reopened.');
                }
            }
        }
        $this->redirect('admin');
    }

    public function delete()
    {
        if ($this->isPost()) {
            $this->checkCsrf('admin');
            $id = (int) ($_POST['ticket_id'] ?? 0);
            $this->db->prepare('DELETE FROM tickets WHERE id = ?')->execute([$id]);
            flash('Ticket deleted');
        }
        $this->redirect('admin');
    }
}
