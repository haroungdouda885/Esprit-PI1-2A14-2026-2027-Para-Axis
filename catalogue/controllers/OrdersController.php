<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderLine.php';
require_once __DIR__ . '/../models/Payment.php';

/** Back office: orders and payments. */
class OrdersController extends Controller
{
    protected $page   = 'orders';
    protected $title  = "Orders | Par'Axis Back office";
    protected $layout = 'BackOffice';

    public function __construct()
    {
        parent::__construct();
        $this->requireAdmin();
    }

    public function index()
    {
        $filter = $_GET['status'] ?? 'All';
        if (!in_array($filter, Order::STATUSES, true)) {
            $filter = 'All';
        }

        if ($filter !== 'All') {
            $stmt = $this->db->prepare('SELECT * FROM orders WHERE status = ? ORDER BY id DESC');
            $stmt->execute([$filter]);
            $orderRows = $stmt->fetchAll();
        } else {
            $orderRows = $this->db->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
        }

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

        $pending = (int) $this->db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();

        $this->render('BackOffice/orders', [
            'orders'      => $orders,
            'filter'      => $filter,
            'statuses'    => Order::STATUSES,
            'payStatuses' => Payment::STATUSES,
            'pending'     => $pending,
            'flash'       => takeFlash(),
        ]);
    }

    public function status()
    {
        $filter = $_POST['filter'] ?? 'All';
        if ($this->isPost()) {
            $this->checkCsrf('orders', in_array($filter, Order::STATUSES, true) ? ['status' => $filter] : []);
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $status  = $_POST['status'] ?? '';

            $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
            $stmt->execute([$orderId]);
            $row = $stmt->fetch();

            if ($row && in_array($status, Order::STATUSES, true) && $status !== $row['status']) {
                $this->db->beginTransaction();
                if ($status === 'cancelled') {
                    $this->adjustOrderStock($orderId, +1);
                    $this->db->prepare('UPDATE orders SET status = ?, cancelled_at = ? WHERE id = ?')
                        ->execute([$status, date('Y-m-d H:i:s'), $orderId]);
                } elseif ($row['status'] === 'cancelled') {
                    $this->adjustOrderStock($orderId, -1);
                    $this->db->prepare('UPDATE orders SET status = ?, cancelled_at = NULL WHERE id = ?')
                        ->execute([$status, $orderId]);
                } else {
                    $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')
                        ->execute([$status, $orderId]);
                }
                $this->db->commit();
                flash('Order #' . $orderId . ' → ' . $status);
            }
        }
        $this->back();
    }

    public function payment()
    {
        $filter = $_POST['filter'] ?? 'All';
        if ($this->isPost()) {
            $this->checkCsrf('orders', in_array($filter, Order::STATUSES, true) ? ['status' => $filter] : []);
            $paymentId = (int) ($_POST['payment_id'] ?? 0);
            $status    = $_POST['status'] ?? '';

            if ($paymentId && in_array($status, Payment::STATUSES, true)) {
                if ($status === 'paid') {
                    $this->db->prepare('UPDATE payments SET status = ?, paid_at = ? WHERE id = ?')
                        ->execute([$status, date('Y-m-d H:i:s'), $paymentId]);
                } else {
                    $this->db->prepare('UPDATE payments SET status = ? WHERE id = ?')
                        ->execute([$status, $paymentId]);
                }
                flash('Payment updated');
            }
        }
        $this->back();
    }

    public function delete()
    {
        $filter = $_POST['filter'] ?? 'All';
        if ($this->isPost()) {
            $this->checkCsrf('orders', in_array($filter, Order::STATUSES, true) ? ['status' => $filter] : []);
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $this->db->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
            flash('Order deleted');
        }
        $this->back();
    }

    private function adjustOrderStock($orderId, $direction)
    {
        $lines = $this->db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = ?');
        $lines->execute([$orderId]);
        $upd = $this->db->prepare('UPDATE products SET stock = GREATEST(0, stock + ?) WHERE id = ?');
        foreach ($lines->fetchAll() as $l) {
            if (!empty($l['product_id'])) {
                $upd->execute([$direction * (int) $l['quantity'], (int) $l['product_id']]);
            }
        }
    }

    private function back()
    {
        $filter = $_POST['filter'] ?? 'All';
        $this->redirect('orders', in_array($filter, Order::STATUSES, true) ? ['status' => $filter] : []);
    }
}
