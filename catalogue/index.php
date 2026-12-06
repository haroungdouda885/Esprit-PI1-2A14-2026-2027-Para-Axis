<?php
/**
 * Front controller (single entry point) for the front office AND the back office.
 * URL format: index.php?action=<action key>
 */

// 1. Secure session configuration (must precede session_start)
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// ini_set('session.cookie_secure', '1'); // Enable when served over HTTPS
session_start();

// 2. Session expiration due to inactivity (30 minutes)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. HTTP security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline' https://www.google.com https://www.gstatic.com; frame-src https://www.google.com; img-src 'self' data: https:;");

// 4. Core helpers, database connection, and shared services
require_once __DIR__ . '/helpers/helpers.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/services/Auth.php';
require_once __DIR__ . '/services/Security.php';

// Restore login from "Remember me" cookie if present
Auth::restore();

// 5. Routing via action parameter
$action = $_GET['action'] ?? ($_GET['page'] ?? 'home');
if (!is_string($action) || $action === '') {
    $action = 'home';
}

// Admins can browse the front office in read-only mode, but customer actions are blocked server-side
const CUSTOMER_ACTIONS = [
    'bag-add', 'bag', 'bag-update', 'checkout', 'my-orders', 'order-cancel',
    'donate', 'my-donations', 'donation-cancel',
    'add-comment',
    'quiz-submit',
    'event-register', 'my-registrations', 'registration-cancel',
    'create-ticket', 'customer-reply', 'ticket-review-submit',
];
if (isAdmin() && in_array($action, CUSTOMER_ACTIONS, true)) {
    flash('Admin view is read-only: customer actions are disabled for admins.', true);
    $back = parse_url($_SERVER['HTTP_REFERER'] ?? '');
    $same = ($back['host'] ?? '') === ($_SERVER['HTTP_HOST'] ?? '')
         || ($back['host'] ?? '') === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    header('Location: ' . ($same && !empty($back['query']) ? 'index.php?' . $back['query'] : 'index.php?action=home'));
    exit;
}

switch ($action) {
    // ---------- Front office : Home (shared) ----------
    case 'home':
        require_once __DIR__ . '/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;

    // ---------- Front office : Catalog (member 2) ----------
    case 'shop':
        require_once __DIR__ . '/controllers/ShopController.php';
        $controller = new ShopController();
        $controller->index();
        break;
    case 'product':
        require_once __DIR__ . '/controllers/ShopController.php';
        $controller = new ShopController();
        $controller->show();
        break;

    // ---------- Front office : Orders and payments (member 3) ----------
    case 'bag-add':
        require_once __DIR__ . '/controllers/ShopController.php';
        $controller = new ShopController();
        $controller->add();
        break;
    case 'bag':
        require_once __DIR__ . '/controllers/BagController.php';
        $controller = new BagController();
        $controller->index();
        break;
    case 'bag-update':
        require_once __DIR__ . '/controllers/BagController.php';
        $controller = new BagController();
        $controller->update();
        break;
    case 'checkout':
        require_once __DIR__ . '/controllers/BagController.php';
        $controller = new BagController();
        $controller->checkout();
        break;
    case 'my-orders':
        require_once __DIR__ . '/controllers/MyOrdersController.php';
        $controller = new MyOrdersController();
        $controller->index();
        break;
    case 'order-cancel':
        require_once __DIR__ . '/controllers/MyOrdersController.php';
        $controller = new MyOrdersController();
        $controller->cancel();
        break;

    // ---------- Users module : Sign up + email verification ----------
    case 'signup':
        require_once __DIR__ . '/controllers/SignupController.php';
        $controller = new SignupController();
        $controller->signup();
        break;
    case 'verify-email':
        require_once __DIR__ . '/controllers/SignupController.php';
        $controller = new SignupController();
        $controller->verify();
        break;
    case 'resend-verification':
        require_once __DIR__ . '/controllers/SignupController.php';
        $controller = new SignupController();
        $controller->resend();
        break;

    // ---------- Users module : Login / logout ----------
    case 'login':
        require_once __DIR__ . '/controllers/LoginController.php';
        $controller = new LoginController();
        $controller->login();
        break;
    case 'logout':
        require_once __DIR__ . '/controllers/LoginController.php';
        $controller = new LoginController();
        $controller->logout();
        break;

    // ---------- Users module : Forgot / reset password ----------
    case 'forgot-password':
        require_once __DIR__ . '/controllers/PasswordResetController.php';
        $controller = new PasswordResetController();
        $controller->forgot();
        break;
    case 'reset-password':
        require_once __DIR__ . '/controllers/PasswordResetController.php';
        $controller = new PasswordResetController();
        $controller->reset();
        break;

    // ---------- Users module : CAPTCHA ----------
    case 'captcha':
        require_once __DIR__ . '/controllers/CaptchaController.php';
        $controller = new CaptchaController();
        $controller->image();
        break;

    // ---------- Users module : My account ----------
    case 'my-account':
        require_once __DIR__ . '/controllers/ProfileController.php';
        $controller = new ProfileController();
        $controller->index();
        break;
    case 'profile-update':
        require_once __DIR__ . '/controllers/ProfileController.php';
        $controller = new ProfileController();
        $controller->update();
        break;
    case 'change-password':
        require_once __DIR__ . '/controllers/ProfileController.php';
        $controller = new ProfileController();
        $controller->password();
        break;
    case 'address-save':
        require_once __DIR__ . '/controllers/ProfileController.php';
        $controller = new ProfileController();
        $controller->saveAddress();
        break;
    case 'address-default':
        require_once __DIR__ . '/controllers/ProfileController.php';
        $controller = new ProfileController();
        $controller->setDefaultAddress();
        break;
    case 'address-delete':
        require_once __DIR__ . '/controllers/ProfileController.php';
        $controller = new ProfileController();
        $controller->deleteAddress();
        break;
    case 'account-delete':
        require_once __DIR__ . '/controllers/ProfileController.php';
        $controller = new ProfileController();
        $controller->deleteAccount();
        break;

    // ---------- Back office : Catalog (member 2) ----------
    case 'categories':
        require_once __DIR__ . '/controllers/CategoriesController.php';
        $controller = new CategoriesController();
        $controller->index();
        break;
    case 'category-create':
        require_once __DIR__ . '/controllers/CategoriesController.php';
        $controller = new CategoriesController();
        $controller->create();
        break;
    case 'category-delete':
        require_once __DIR__ . '/controllers/CategoriesController.php';
        $controller = new CategoriesController();
        $controller->delete();
        break;
    case 'products':
        require_once __DIR__ . '/controllers/ProductsController.php';
        $controller = new ProductsController();
        $controller->index();
        break;
    case 'product-create':
        require_once __DIR__ . '/controllers/ProductsController.php';
        $controller = new ProductsController();
        $controller->create();
        break;
    case 'product-stock':
        require_once __DIR__ . '/controllers/ProductsController.php';
        $controller = new ProductsController();
        $controller->stock();
        break;
    case 'product-delete':
        require_once __DIR__ . '/controllers/ProductsController.php';
        $controller = new ProductsController();
        $controller->delete();
        break;

    // ---------- Back office : Orders and payments (member 3) ----------
    case 'orders':
        require_once __DIR__ . '/controllers/OrdersController.php';
        $controller = new OrdersController();
        $controller->index();
        break;
    case 'order-status':
        require_once __DIR__ . '/controllers/OrdersController.php';
        $controller = new OrdersController();
        $controller->status();
        break;
    case 'payment-status':
        require_once __DIR__ . '/controllers/OrdersController.php';
        $controller = new OrdersController();
        $controller->payment();
        break;
    case 'order-delete':
        require_once __DIR__ . '/controllers/OrdersController.php';
        $controller = new OrdersController();
        $controller->delete();
        break;

    // ---------- Back office : Users management ----------
    case 'users-admin':
        require_once __DIR__ . '/controllers/UsersAdminController.php';
        $controller = new UsersAdminController();
        $controller->index();
        break;
    case 'user-create':
        require_once __DIR__ . '/controllers/UsersAdminController.php';
        $controller = new UsersAdminController();
        $controller->create();
        break;
    case 'user-block':
        require_once __DIR__ . '/controllers/UsersAdminController.php';
        $controller = new UsersAdminController();
        $controller->block();
        break;
    case 'user-role':
        require_once __DIR__ . '/controllers/UsersAdminController.php';
        $controller = new UsersAdminController();
        $controller->role();
        break;
    case 'user-verify':
        require_once __DIR__ . '/controllers/UsersAdminController.php';
        $controller = new UsersAdminController();
        $controller->verify();
        break;
    case 'user-delete':
        require_once __DIR__ . '/controllers/UsersAdminController.php';
        $controller = new UsersAdminController();
        $controller->delete();
        break;

    // ---------- Back office : Overview ----------
    case 'overview':
        require_once __DIR__ . '/controllers/OverviewController.php';
        $controller = new OverviewController();
        $controller->index();
        break;


    // ---------- Other team modules (not included in this project): the menu stays, the page is empty ----------
    case 'support':
    case 'create-ticket':
    case 'customer-reply':
    case 'ticket-review':
    case 'ticket-review-submit':
    case 'reviews':
    case 'donations':
    case 'donate':
    case 'my-donations':
    case 'donation-cancel':
    case 'donation-receipt':
    case 'health-advice':
    case 'article':
    case 'add-comment':
    case 'quiz':
    case 'quiz-play':
    case 'quiz-submit':
    case 'events':
    case 'event-register':
    case 'my-registrations':
    case 'registration-cancel':
        require_once __DIR__ . '/controllers/Controller.php';
        $currentPage = $action;
        $bagCount    = Cart::count();
        require __DIR__ . '/views/FrontOffice/placeholder.php';
        break;
    case 'admin':
    case 'admin-reply':
    case 'ticket-status':
    case 'ticket-delete':
    case 'associations':
    case 'association-save':
    case 'association-toggle':
    case 'association-delete':
    case 'donations-admin':
    case 'donation-status':
    case 'donation-delete':
    case 'articles':
    case 'article-create':
    case 'article-status':
    case 'article-delete':
    case 'comments':
    case 'comment-approve':
    case 'comment-mask':
    case 'comment-delete':
    case 'quizzes':
    case 'quiz-create':
    case 'quiz-status':
    case 'quiz-delete':
    case 'quiz-questions':
    case 'question-create':
    case 'question-delete':
    case 'events-admin':
    case 'event-save':
    case 'event-delete':
    case 'event-reminders':
    case 'registrations':
    case 'registrations-export':
    case 'registration-toggle':
    case 'registration-delete':
        require_once __DIR__ . '/controllers/Controller.php';
        Controller::requireRole('admin', ['admin' => 1]);
        $currentPage = $action;
        require __DIR__ . '/views/BackOffice/placeholder.php';
        break;

    default:
        http_response_code(404);
        require_once __DIR__ . '/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
}
