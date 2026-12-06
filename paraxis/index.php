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

    // ---------- Front office : Customer support (member 1) ----------
    case 'support':
        require_once __DIR__ . '/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->index();
        break;
    case 'create-ticket':
        require_once __DIR__ . '/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->create();
        break;
    case 'customer-reply':
        require_once __DIR__ . '/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->reply();
        break;
    case 'ticket-review':
        require_once __DIR__ . '/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->review();
        break;
    case 'ticket-review-submit':
        require_once __DIR__ . '/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->submitReview();
        break;
    case 'reviews':
        require_once __DIR__ . '/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->reviews();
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

    // ---------- Front office : Donations & associations (member 3) ----------
    case 'donations':
        require_once __DIR__ . '/controllers/DonationsController.php';
        $controller = new DonationsController();
        $controller->index();
        break;
    case 'donate':
        require_once __DIR__ . '/controllers/DonationsController.php';
        $controller = new DonationsController();
        $controller->donate();
        break;
    case 'my-donations':
        require_once __DIR__ . '/controllers/DonationsController.php';
        $controller = new DonationsController();
        $controller->mine();
        break;
    case 'donation-cancel':
        require_once __DIR__ . '/controllers/DonationsController.php';
        $controller = new DonationsController();
        $controller->cancel();
        break;
    case 'donation-receipt':
        require_once __DIR__ . '/controllers/DonationsController.php';
        $controller = new DonationsController();
        $controller->receipt();
        break;

    // ---------- Front office : Health advice (member 4) ----------
    case 'health-advice':
        require_once __DIR__ . '/controllers/HealthAdviceController.php';
        $controller = new HealthAdviceController();
        $controller->index();
        break;
    case 'article':
        require_once __DIR__ . '/controllers/HealthAdviceController.php';
        $controller = new HealthAdviceController();
        $controller->show();
        break;
    case 'add-comment':
        require_once __DIR__ . '/controllers/HealthAdviceController.php';
        $controller = new HealthAdviceController();
        $controller->comment();
        break;

    // ---------- Front office : Health quiz (member 5) ----------
    case 'quiz':
        require_once __DIR__ . '/controllers/HealthQuizController.php';
        $controller = new HealthQuizController();
        $controller->index();
        break;
    case 'quiz-play':
        require_once __DIR__ . '/controllers/HealthQuizController.php';
        $controller = new HealthQuizController();
        $controller->show();
        break;
    case 'quiz-submit':
        require_once __DIR__ . '/controllers/HealthQuizController.php';
        $controller = new HealthQuizController();
        $controller->submit();
        break;

    // ---------- Front office : Events & workshops (member 6) ----------
    case 'events':
        require_once __DIR__ . '/controllers/EventsController.php';
        $controller = new EventsController();
        $controller->index();
        break;
    case 'event-register':
        require_once __DIR__ . '/controllers/EventsController.php';
        $controller = new EventsController();
        $controller->register();
        break;
    case 'my-registrations':
        require_once __DIR__ . '/controllers/EventsController.php';
        $controller = new EventsController();
        $controller->mine();
        break;
    case 'registration-cancel':
        require_once __DIR__ . '/controllers/EventsController.php';
        $controller = new EventsController();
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

    // ---------- Back office : Support tickets (member 1) ----------
    case 'admin':
        require_once __DIR__ . '/controllers/AdminController.php';
        $controller = new AdminController();
        $controller->index();
        break;
    case 'admin-reply':
        require_once __DIR__ . '/controllers/AdminController.php';
        $controller = new AdminController();
        $controller->reply();
        break;
    case 'ticket-status':
        require_once __DIR__ . '/controllers/AdminController.php';
        $controller = new AdminController();
        $controller->status();
        break;
    case 'ticket-delete':
        require_once __DIR__ . '/controllers/AdminController.php';
        $controller = new AdminController();
        $controller->delete();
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

    // ---------- Back office : Donations & associations (member 3) ----------
    case 'associations':
        require_once __DIR__ . '/controllers/AssociationsController.php';
        $controller = new AssociationsController();
        $controller->index();
        break;
    case 'association-save':
        require_once __DIR__ . '/controllers/AssociationsController.php';
        $controller = new AssociationsController();
        $controller->save();
        break;
    case 'association-toggle':
        require_once __DIR__ . '/controllers/AssociationsController.php';
        $controller = new AssociationsController();
        $controller->toggle();
        break;
    case 'association-delete':
        require_once __DIR__ . '/controllers/AssociationsController.php';
        $controller = new AssociationsController();
        $controller->delete();
        break;
    case 'donations-admin':
        require_once __DIR__ . '/controllers/DonationsAdminController.php';
        $controller = new DonationsAdminController();
        $controller->index();
        break;
    case 'donation-status':
        require_once __DIR__ . '/controllers/DonationsAdminController.php';
        $controller = new DonationsAdminController();
        $controller->status();
        break;
    case 'donation-delete':
        require_once __DIR__ . '/controllers/DonationsAdminController.php';
        $controller = new DonationsAdminController();
        $controller->delete();
        break;

    // ---------- Back office : Health advice (member 4) ----------
    case 'articles':
        require_once __DIR__ . '/controllers/ArticlesController.php';
        $controller = new ArticlesController();
        $controller->index();
        break;
    case 'article-create':
        require_once __DIR__ . '/controllers/ArticlesController.php';
        $controller = new ArticlesController();
        $controller->create();
        break;
    case 'article-status':
        require_once __DIR__ . '/controllers/ArticlesController.php';
        $controller = new ArticlesController();
        $controller->status();
        break;
    case 'article-delete':
        require_once __DIR__ . '/controllers/ArticlesController.php';
        $controller = new ArticlesController();
        $controller->delete();
        break;
    case 'comments':
        require_once __DIR__ . '/controllers/CommentsController.php';
        $controller = new CommentsController();
        $controller->index();
        break;
    case 'comment-approve':
        require_once __DIR__ . '/controllers/CommentsController.php';
        $controller = new CommentsController();
        $controller->approve();
        break;
    case 'comment-mask':
        require_once __DIR__ . '/controllers/CommentsController.php';
        $controller = new CommentsController();
        $controller->mask();
        break;
    case 'comment-delete':
        require_once __DIR__ . '/controllers/CommentsController.php';
        $controller = new CommentsController();
        $controller->delete();
        break;

    // ---------- Back office : Health quiz (member 5) ----------
    case 'quizzes':
        require_once __DIR__ . '/controllers/QuizzesController.php';
        $controller = new QuizzesController();
        $controller->index();
        break;
    case 'quiz-create':
        require_once __DIR__ . '/controllers/QuizzesController.php';
        $controller = new QuizzesController();
        $controller->create();
        break;
    case 'quiz-status':
        require_once __DIR__ . '/controllers/QuizzesController.php';
        $controller = new QuizzesController();
        $controller->status();
        break;
    case 'quiz-delete':
        require_once __DIR__ . '/controllers/QuizzesController.php';
        $controller = new QuizzesController();
        $controller->delete();
        break;
    case 'quiz-questions':
        require_once __DIR__ . '/controllers/QuizQuestionsController.php';
        $controller = new QuizQuestionsController();
        $controller->index();
        break;
    case 'question-create':
        require_once __DIR__ . '/controllers/QuizQuestionsController.php';
        $controller = new QuizQuestionsController();
        $controller->create();
        break;
    case 'question-delete':
        require_once __DIR__ . '/controllers/QuizQuestionsController.php';
        $controller = new QuizQuestionsController();
        $controller->delete();
        break;

    // ---------- Back office : Events & workshops (member 6) ----------
    case 'events-admin':
        require_once __DIR__ . '/controllers/EventsAdminController.php';
        $controller = new EventsAdminController();
        $controller->index();
        break;
    case 'event-save':
        require_once __DIR__ . '/controllers/EventsAdminController.php';
        $controller = new EventsAdminController();
        $controller->save();
        break;
    case 'event-delete':
        require_once __DIR__ . '/controllers/EventsAdminController.php';
        $controller = new EventsAdminController();
        $controller->delete();
        break;
    case 'event-reminders':
        require_once __DIR__ . '/controllers/EventsAdminController.php';
        $controller = new EventsAdminController();
        $controller->sendReminders();
        break;
    case 'registrations':
        require_once __DIR__ . '/controllers/RegistrationsController.php';
        $controller = new RegistrationsController();
        $controller->index();
        break;
    case 'registrations-export':
        require_once __DIR__ . '/controllers/RegistrationsController.php';
        $controller = new RegistrationsController();
        $controller->exportCsv();
        break;
    case 'registration-toggle':
        require_once __DIR__ . '/controllers/RegistrationsController.php';
        $controller = new RegistrationsController();
        $controller->toggle();
        break;
    case 'registration-delete':
        require_once __DIR__ . '/controllers/RegistrationsController.php';
        $controller = new RegistrationsController();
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

    default:
        http_response_code(404);
        require_once __DIR__ . '/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
}
