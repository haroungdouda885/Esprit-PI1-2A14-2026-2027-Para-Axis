<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../models/TicketReply.php';
require_once __DIR__ . '/../models/TicketReview.php';
require_once __DIR__ . '/../services/TicketService.php';

/** FRONT office — Customer support & post-closure reviews. */
class SupportController extends Controller
{
    protected $page   = 'support';
    protected $title  = "Support | Par'Axis";
    protected $layout = 'FrontOffice';

    public function index()
    {
        TicketService::autoCloseStaleTickets($this->db);

        $user    = currentUser();
        $tickets = [];

        if ($user) {
            $tStmt = $this->db->prepare(
                'SELECT t.*, p.id AS p_id, p.name AS p_name, p.emoji AS p_emoji,
                        trv.id AS review_id, trv.rating AS review_rating, trv.target_type AS review_target
                 FROM tickets t
                 LEFT JOIN products p ON p.id = t.product_id
                 LEFT JOIN ticket_reviews trv ON trv.ticket_id = t.id
                 WHERE t.customer_email = ?
                 ORDER BY t.id DESC'
            );
            $tStmt->execute([$user['email'] ?? '']);

            $rStmt = $this->db->prepare('SELECT * FROM ticket_replies WHERE ticket_id = ? ORDER BY id ASC');
            foreach ($tStmt->fetchAll() as $row) {
                $t            = Ticket::fromArray($row)->toArray();
                $t['product'] = $row['p_id'] ? ['id' => (int) $row['p_id'], 'name' => $row['p_name'], 'emoji' => $row['p_emoji']] : null;
                $t['review']  = $row['review_id'] ? ['id' => (int) $row['review_id'], 'rating' => (int) $row['review_rating'], 'target_type' => $row['review_target']] : null;
                $rStmt->execute([$t['id']]);
                $t['replies'] = array_map(fn($rr) => TicketReply::fromArray($rr)->toArray(), $rStmt->fetchAll());
                $tickets[]    = $t;
            }
        }

        $products = array_map(
            fn($r) => Product::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM products ORDER BY id ASC')->fetchAll()
        );

        $this->render('FrontOffice/support', [
            'user'       => $user,
            'tickets'    => $tickets,
            'products'   => $products,
            'issueTypes' => Ticket::ISSUE_TYPES,
            'selected'   => (int) ($_GET['product'] ?? 0),
            'flash'      => takeFlash(),
        ]);
    }

    public function create()
    {
        $user = currentUser();
        if ($this->isPost()) {
            $this->checkCsrf('support');
            if ($user) {
                $subject   = trim($_POST['subject'] ?? '');
                $message   = trim($_POST['message'] ?? '');
                $issueType = $_POST['issue_type'] ?? 'general';
                if (!isset(Ticket::ISSUE_TYPES[$issueType])) {
                    $issueType = 'general';
                }

                $productId = (int) ($_POST['product_id'] ?? 0);
                $pOk       = false;
                if ($productId > 0) {
                    $ps = $this->db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
                    $ps->execute([$productId]);
                    $pOk = (bool) $ps->fetch();
                }

                if ($subject !== '' && $message !== '') {
                    $priority = TicketService::classifyPriority($issueType, $subject, $message);
                    $this->db->prepare(
                        "INSERT INTO tickets (user_id, product_id, customer_name, customer_email, issue_type, priority, subject, message, status, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open', ?)"
                    )->execute([
                        isset($user['id']) ? (int) $user['id'] : null,
                        $pOk ? $productId : null,
                        $user['name'] ?? 'Customer',
                        $user['email'] ?? '',
                        $issueType,
                        $priority,
                        $subject,
                        $message,
                        date('Y-m-d H:i:s'),
                    ]);
                    flash('Support ticket submitted (Priority: ' . ucfirst($priority) . ').');
                }
            }
        }
        $this->redirect('support');
    }

    public function reply()
    {
        $user = currentUser();
        if ($this->isPost()) {
            $this->checkCsrf('support');
            if ($user) {
                $ticketId = (int) ($_POST['ticket_id'] ?? 0);
                $message  = trim($_POST['message'] ?? '');
                $stmt     = $this->db->prepare('SELECT * FROM tickets WHERE id = ? LIMIT 1');
                $stmt->execute([$ticketId]);
                $ticket = $stmt->fetch();

                if ($ticket
                    && ($ticket['customer_email'] ?? '') === ($user['email'] ?? '')
                    && ($ticket['status'] ?? 'open') !== 'closed'
                    && $message !== '') {
                    $this->db->beginTransaction();
                    $this->db->prepare(
                        "INSERT INTO ticket_replies (ticket_id, message, author_role, created_at) VALUES (?, ?, 'customer', ?)"
                    )->execute([$ticketId, $message, date('Y-m-d H:i:s')]);
                    // Re-escalate priority if new message contains urgent keywords, and mark back to open
                    $newPriority = TicketService::classifyPriority($ticket['issue_type'] ?? 'general', $ticket['subject'] ?? '', $message);
                    $rank        = ['low' => 1, 'normal' => 2, 'high' => 3, 'urgent' => 4];
                    $finalPrio   = ($rank[$newPriority] ?? 2) > ($rank[$ticket['priority'] ?? 'normal'] ?? 2)
                        ? $newPriority
                        : ($ticket['priority'] ?? 'normal');
                    $this->db->prepare("UPDATE tickets SET status = 'open', answered_at = NULL, priority = ? WHERE id = ?")
                        ->execute([$finalPrio, $ticketId]);
                    $this->db->commit();
                    flash('Reply sent.');
                }
            }
        }
        $this->redirect('support');
    }

    /** Displays the rating form accessed from the closure email link (?token=...) or customer's support history (?ticket_id=...). */
    public function review()
    {
        $this->title = "Rate Support or Product | Par'Axis";
        $token       = trim((string) ($_GET['token'] ?? ''));
        $ticketId    = (int) ($_GET['ticket_id'] ?? 0);
        $user        = currentUser();
        $ticket      = null;

        if ($token !== '') {
            $stmt = $this->db->prepare(
                'SELECT t.*, p.name AS product_name, p.emoji AS product_emoji
                 FROM tickets t LEFT JOIN products p ON p.id = t.product_id
                 WHERE t.review_token = ? AND t.status = ? LIMIT 1'
            );
            $stmt->execute([hash('sha256', $token), 'closed']);
            $ticket = $stmt->fetch() ?: null;
        } elseif ($ticketId > 0 && $user) {
            $stmt = $this->db->prepare(
                'SELECT t.*, p.name AS product_name, p.emoji AS product_emoji
                 FROM tickets t LEFT JOIN products p ON p.id = t.product_id
                 WHERE t.id = ? AND t.customer_email = ? AND t.status = ? LIMIT 1'
            );
            $stmt->execute([$ticketId, $user['email'] ?? '', 'closed']);
            $ticket = $stmt->fetch() ?: null;
        }

        $alreadyReviewed = false;
        if ($ticket) {
            $chk = $this->db->prepare('SELECT id FROM ticket_reviews WHERE ticket_id = ? LIMIT 1');
            $chk->execute([(int) $ticket['id']]);
            $alreadyReviewed = (bool) $chk->fetch();
        }

        $products = array_map(
            fn($r) => Product::fromArray($r)->toArray(),
            $this->db->query('SELECT * FROM products ORDER BY name ASC')->fetchAll()
        );

        $this->render('FrontOffice/ticket-review', [
            'ticket'          => $ticket,
            'token'           => $token,
            'alreadyReviewed' => $alreadyReviewed,
            'products'        => $products,
            'flash'           => takeFlash(),
        ]);
    }

    /** Handles submission of a support or product review for a closed ticket. */
    public function submitReview()
    {
        if (!$this->isPost()) {
            $this->redirect('reviews');
        }
        $token    = trim((string) ($_POST['token'] ?? ''));
        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $backArgs = $token !== '' ? ['token' => $token] : ($ticketId ? ['ticket_id' => $ticketId] : []);
        $this->checkCsrf('ticket-review', $backArgs);

        $user   = currentUser();
        $ticket = null;

        if ($token !== '') {
            $stmt = $this->db->prepare('SELECT * FROM tickets WHERE review_token = ? AND status = ? LIMIT 1');
            $stmt->execute([hash('sha256', $token), 'closed']);
            $ticket = $stmt->fetch() ?: null;
        } elseif ($ticketId > 0 && $user) {
            $stmt = $this->db->prepare('SELECT * FROM tickets WHERE id = ? AND customer_email = ? AND status = ? LIMIT 1');
            $stmt->execute([$ticketId, $user['email'] ?? '', 'closed']);
            $ticket = $stmt->fetch() ?: null;
        }

        if (!$ticket) {
            flash('This review link is invalid or the ticket is not closed yet.', true);
            $this->redirect('reviews');
        }

        $chk = $this->db->prepare('SELECT id FROM ticket_reviews WHERE ticket_id = ? LIMIT 1');
        $chk->execute([(int) $ticket['id']]);
        if ($chk->fetch()) {
            flash('You have already submitted a review for this ticket.', true);
            $this->redirect('reviews');
        }

        $targetType = $_POST['target_type'] ?? 'support';
        if (!isset(TicketReview::TARGET_TYPES[$targetType])) {
            $targetType = 'support';
        }
        $rating  = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $comment = trim((string) ($_POST['comment'] ?? ''));

        if (mb_strlen($comment) < 5) {
            flash('Please write at least 5 characters in your review.', true);
            $this->redirect('ticket-review', $backArgs);
        }

        $productId = null;
        if ($targetType === 'product') {
            $chosenProduct = (int) ($_POST['product_id'] ?? ($ticket['product_id'] ?? 0));
            if ($chosenProduct > 0) {
                $pChk = $this->db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
                $pChk->execute([$chosenProduct]);
                if ($pChk->fetch()) {
                    $productId = $chosenProduct;
                }
            }
            if (!$productId) {
                flash('Please choose the product you would like to rate.', true);
                $this->redirect('ticket-review', $backArgs);
            }
        } elseif (!empty($ticket['product_id'])) {
            $productId = (int) $ticket['product_id'];
        }

        $this->db->beginTransaction();
        $this->db->prepare(
            'INSERT INTO ticket_reviews (ticket_id, user_id, product_id, reviewer_name, target_type, rating, comment, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            (int) $ticket['id'],
            $ticket['user_id'] ? (int) $ticket['user_id'] : ($user ? (int) $user['id'] : null),
            $productId,
            $ticket['customer_name'] ?: ($user['name'] ?? 'Customer'),
            $targetType,
            $rating,
            $comment,
            date('Y-m-d H:i:s'),
        ]);
        $this->db->prepare('UPDATE tickets SET review_token = NULL WHERE id = ?')->execute([(int) $ticket['id']]);
        $this->db->commit();

        flash('Thank you! Your ' . $targetType . ' review has been published.');
        $this->redirect('reviews');
    }

    /** Public Front Office page displaying all support & product reviews. */
    public function reviews()
    {
        $this->page  = 'reviews';
        $this->title = "Customer Reviews | Par'Axis";

        $target = $_GET['type'] ?? 'all';
        if (!in_array($target, ['all', 'support', 'product'], true)) {
            $target = 'all';
        }

        $sql = 'SELECT r.*, p.name AS product_name, p.emoji AS product_emoji
                FROM ticket_reviews r
                LEFT JOIN products p ON p.id = r.product_id';
        $params = [];
        if ($target !== 'all') {
            $sql     .= ' WHERE r.target_type = ?';
            $params[] = $target;
        }
        $sql .= ' ORDER BY r.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $reviews = [];
        foreach ($stmt->fetchAll() as $row) {
            $r = TicketReview::fromArray($row)->toArray();
            $r['product'] = $row['product_name'] ? ['id' => (int) $row['product_id'], 'name' => $row['product_name'], 'emoji' => $row['product_emoji']] : null;
            $reviews[] = $r;
        }

        $statsRow = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(ROUND(AVG(rating), 1), 0) AS avg_all,
                    COALESCE(ROUND(AVG(CASE WHEN target_type = 'support' THEN rating END), 1), 0) AS avg_support,
                    COALESCE(ROUND(AVG(CASE WHEN target_type = 'product' THEN rating END), 1), 0) AS avg_product,
                    SUM(target_type = 'support') AS cnt_support,
                    SUM(target_type = 'product') AS cnt_product
             FROM ticket_reviews"
        )->fetch();

        $distRows = $this->db->query(
            'SELECT rating, COUNT(*) AS cnt FROM ticket_reviews GROUP BY rating'
        )->fetchAll();
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($distRows as $dr) {
            $star = (int) $dr['rating'];
            if (isset($dist[$star])) {
                $dist[$star] = (int) $dr['cnt'];
            }
        }

        $this->render('FrontOffice/reviews', [
            'reviews' => $reviews,
            'target'  => $target,
            'stats'   => [
                'total'       => (int) ($statsRow['total'] ?? 0),
                'avg_all'     => (float) ($statsRow['avg_all'] ?? 0),
                'avg_support' => (float) ($statsRow['avg_support'] ?? 0),
                'avg_product' => (float) ($statsRow['avg_product'] ?? 0),
                'cnt_support' => (int) ($statsRow['cnt_support'] ?? 0),
                'cnt_product' => (int) ($statsRow['cnt_product'] ?? 0),
            ],
            'dist'  => $dist,
            'flash' => takeFlash(),
        ]);
    }
}
