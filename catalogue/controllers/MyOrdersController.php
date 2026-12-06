<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderLine.php';
require_once __DIR__ . '/../models/Payment.php';

/** Front office: the customer's order history + cancellation of pending / processing orders. */
class MyOrdersController extends Controller
{
    protected $page   = 'my-orders';
    protected $title  = "My orders | Par'Axis";
    protected $layout = 'FrontOffice';

    public function __construct()
    {
        parent::__construct();
        $this->blockAdmin();
        if (!currentUser()) {
            $this->redirect('login', ['next' => 'my-orders']);
        }
    }

    public function index()
    {
        $user = currentUser();
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([(int) $user['id']]);
        $orderRows = $stmt->fetchAll();

        $lineStmt = $this->db->prepare('SELECT * FROM order_lines WHERE order_id = ?');
        $payStmt  = $this->db->prepare('SELECT * FROM payments WHERE order_id = ? LIMIT 1');

        $orders = [];
        foreach ($orderRows as $row) {
            $o = Order::fromArray($row)->toArray();
            $lineStmt->execute([$o['id']]);
            $o['items'] = array_map(fn($lr) => OrderLine::fromArray($lr)->toArray(), $lineStmt->fetchAll());
            $payStmt->execute([$o['id']]);
            $payRow       = $payStmt->fetch();
            $o['payment'] = $payRow ? Payment::fromArray($payRow)->toArray() : null;
            $orders[]     = $o;
        }

        $this->render('FrontOffice/my-orders', [
            'user'    => $user,
            'orders'  => $orders,
            'ordered' => isset($_GET['ordered']),
            'flash'   => takeFlash(),
        ]);
    }

    public function cancel()
    {
        $user = currentUser();
        if ($this->isPost()) {
            $this->checkCsrf('my-orders');
        }

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $stmt    = $this->db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        $row   = $stmt->fetch();
        $order = $row ? Order::fromArray($row) : null;

        if (!$this->isPost() || ($user['role'] ?? '') !== 'customer') {
            flash('Sign in with your customer account to cancel an order.', true);
        } elseif (!$order || $order->getUserId() !== (int) $user['id']) {
            flash('Order not found in your account.', true);
        } elseif (!in_array($order->getStatus(), Order::CANCELLABLE, true)) {
            flash('This order can no longer be cancelled.', true);
        } else {
            $this->db->beginTransaction();
            $linesStmt = $this->db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = ?');
            $linesStmt->execute([$order->getId()]);
            $stockStmt = $this->db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($linesStmt->fetchAll() as $line) {
                if (!empty($line['product_id'])) {
                    $stockStmt->execute([(int) $line['quantity'], (int) $line['product_id']]);
                }
            }

            $payStmt = $this->db->prepare('SELECT * FROM payments WHERE order_id = ? LIMIT 1');
            $payStmt->execute([$order->getId()]);
            if ($pRow = $payStmt->fetch()) {
                $wasPaid = $pRow['status'] === 'paid';
                if ($wasPaid) {
                    $this->db->prepare("UPDATE payments SET status = 'refunded', refunded_at = ? WHERE id = ?")
                        ->execute([date('Y-m-d H:i:s'), (int) $pRow['id']]);
                } else {
                    $this->db->prepare("UPDATE payments SET status = 'failed' WHERE id = ?")
                        ->execute([(int) $pRow['id']]);
                }
            }

            $this->db->prepare("UPDATE orders SET status = 'cancelled', cancelled_at = ? WHERE id = ?")
                ->execute([date('Y-m-d H:i:s'), $order->getId()]);
            $this->db->commit();
            flash('Order #' . $order->getId() . ' cancelled.');
        }
        $this->redirect('my-orders');
    }
}
