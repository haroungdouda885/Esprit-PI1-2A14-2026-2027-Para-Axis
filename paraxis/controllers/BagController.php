<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../services/Cart.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../services/Security.php';
require_once __DIR__ . '/../services/StockAlertService.php';

/**
 * Front office: shopping bag + checkout (order + order lines + payment).
 * All payments are SIMULATED: no bank, no payment provider, card numbers are never stored.
 */
class BagController extends Controller
{
    protected $page   = 'bag';
    protected $title  = "Bag | Par'Axis";
    protected $layout = 'FrontOffice';

    private const DECLINED_CARD = '4000000000000002';

    public function __construct()
    {
        parent::__construct();
        $this->blockAdmin();
    }

    public function index($data = [])
    {
        $user    = currentUser();
        $address = $data['address'] ?? '';
        if ($address === '' && $user) {
            $def = $this->db->prepare('SELECT street, city, governorate FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC LIMIT 1');
            $def->execute([(int) $user['id']]);
            if ($row = $def->fetch()) {
                $address = $row['street'] . ', ' . $row['city'] . ', ' . $row['governorate'];
            }
        }

        $this->render('FrontOffice/bag', $data + [
            'lines'   => Cart::lines(),
            'total'   => Cart::total(),
            'user'    => $user,
            'methods' => Payment::METHODS,
            'flash'   => takeFlash(),
            'address' => $address,
            'method'  => 'card',
        ], 'FrontOffice/bag-scripts');
    }

    public function update()
    {
        if ($this->isPost()) {
            $this->checkCsrf('bag');
            $id   = (int) ($_POST['product_id'] ?? 0);
            $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row     = $stmt->fetch();
            $product = $row ? Product::fromArray($row) : null;

            if ($product) {
                $next = Cart::quantity($product->getId()) + (int) ($_POST['delta'] ?? 0);
                if ($next > $product->getStock()) {
                    flash('Only ' . $product->getStock() . ' left in stock', true);
                } else {
                    Cart::set($product->getId(), $next);
                }
            }
        }
        $this->redirect('bag');
    }

    public function checkout()
    {
        $user = currentUser();
        if (!$this->isPost()) {
            $this->redirect('bag');
        }
        $this->checkCsrf('bag');
        if (!$user) {
            $this->redirect('login', ['next' => 'bag']);
        }
        if (!isVerified()) {
            flash('Please confirm your email address before placing an order.', true);
            $this->redirect('verify-email');
        }

        $lines   = Cart::lines();
        $address = trim($_POST['address'] ?? '');
        $method  = $_POST['method'] ?? 'card';

        $error = $this->checkoutError($lines, $address, $method);
        if ($error) {
            $this->index(['error' => $error, 'address' => $address, 'method' => $method]);
            return;
        }

        $total      = Cart::total();
        $now        = date('Y-m-d H:i:s');
        $productIds = array_map(fn($l) => (int) $l['product']['id'], $lines);
        $stockSnap  = StockAlertService::snapshotStocks($this->db, $productIds);

        $this->db->beginTransaction();
        try {
            // 1. Order
            $this->db->prepare(
                'INSERT INTO orders (user_id, customer_name, customer_email, shipping_address, total, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([(int) $user['id'], $user['name'], $user['email'], $address, $total, 'pending', $now]);
            $orderId = (int) $this->db->lastInsertId();

            // 2. Order lines + stock decrement
            $lineStmt  = $this->db->prepare(
                'INSERT INTO order_lines (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stockStmt = $this->db->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?');

            foreach ($lines as $l) {
                $pid = (int) $l['product']['id'];
                $qty = (int) $l['qty'];
                $lineStmt->execute([
                    $orderId,
                    $pid,
                    $l['product']['name'],
                    (float) $l['product']['price'],
                    $qty,
                    $l['line_total'],
                ]);
                $stockStmt->execute([$qty, $pid]);
            }

            // 3. Payment
            $paid = $method === 'card';
            $this->db->prepare(
                'INSERT INTO payments (order_id, amount, method, status, paid_at, transaction_reference) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                $orderId,
                $total,
                $method,
                $paid ? 'paid' : 'pending',
                $paid ? $now : null,
                $paid ? 'DEMO-' . time() : null,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            $this->index(['error' => 'Could not save your order. Please try again.', 'address' => $address, 'method' => $method]);
            return;
        }

        StockAlertService::notifyIfDroppedBelowThreshold($this->db, $stockSnap);
        Cart::clear();
        $this->redirect('my-orders', ['ordered' => $orderId]);
    }

    private function checkoutError($lines, $address, $method)
    {
        if (!$lines) {
            return 'Your bag is empty';
        }
        if ($address === '') {
            return 'Enter a delivery address';
        }
        if (!isset(Payment::METHODS[$method])) {
            return 'Choose a payment method';
        }
        foreach ($lines as $l) {
            if ((int) $l['product']['stock'] < (int) $l['qty']) {
                return 'Insufficient stock for ' . $l['product']['name'];
            }
        }
        if ($method === 'card') {
            $number = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
            if (!$this->validCard($number, trim($_POST['expiry'] ?? ''), trim($_POST['cvv'] ?? ''))) {
                return 'Enter valid demo card details and a future expiry date';
            }
            if ($number === self::DECLINED_CARD) {
                return 'Demo payment declined. Try 4242 4242 4242 4242.';
            }
        }
        return null;
    }

    private function validCard($number, $expiry, $cvv)
    {
        if (!preg_match('/^\d{16}$/', $number) || !preg_match('/^\d{3,4}$/', $cvv)
            || !preg_match('/^(\d{2})\/(\d{2})$/', $expiry, $m)) {
            return false;
        }

        $sum    = 0;
        $double = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $digit = (int) $number[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $double = !$double;
        }

        $month = (int) $m[1];
        $year  = 2000 + (int) $m[2];
        $now   = (int) date('Y') * 12 + (int) date('n');

        return $sum % 10 === 0 && $month >= 1 && $month <= 12 && $year * 12 + $month >= $now;
    }
}
