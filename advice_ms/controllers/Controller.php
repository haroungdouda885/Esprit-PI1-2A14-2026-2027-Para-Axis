<?php

require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/Cart.php';
require_once __DIR__ . '/../services/Security.php';

abstract class Controller
{
    protected $db;

    /** Key of the current page, used by the sidebar / navbar for the active state */
    protected $page = 'shop';

    /** Title displayed in <title> */
    protected $title = "Par'Axis";

    /** Layout used: 'BackOffice' or 'FrontOffice' */
    protected $layout = 'FrontOffice';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * Renders a view directly (each view includes its own header/top and footer/bottom
     * partials from views/FrontOffice/includes/ or views/BackOffice/partials/).
     */
    protected function render($view, $data = [], $scriptsView = null)
    {
        $views        = __DIR__ . '/../views/';
        $extraScripts = $scriptsView ? $this->capture($views . $scriptsView . '.php', $data) : '';

        $title       = $this->title;
        $pageTitle   = $this->title;
        $currentPage = $this->page;
        $user        = currentUser();
        $isAdmin     = isAdmin();
        $bagCount    = $this->layout === 'FrontOffice' ? Cart::count() : 0;

        extract($data, EXTR_SKIP);
        require $views . $view . '.php';
    }

    /** Runs a view file and returns its HTML instead of printing it. */
    protected function capture($__file, $data = [])
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $__file;
        return ob_get_clean();
    }

    /** Redirects to another page of the application. */
    protected function redirect($page, $params = [])
    {
        $query = $params ? '&' . http_build_query($params) : '';
        header('Location: index.php?action=' . $page . $query);
        exit;
    }

    protected function isPost()
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    public static function isAuthenticated()
    {
        return !empty($_SESSION['user_id']) || !empty($_SESSION['demo_user']);
    }

    public static function hasRole($role)
    {
        return self::isAuthenticated() && (currentUser()['role'] ?? '') === $role;
    }

    public static function requireAuth($redirectPage = 'login', $params = [])
    {
        if (!self::isAuthenticated()) {
            $query = $params ? '&' . http_build_query($params) : '';
            header('Location: index.php?action=' . $redirectPage . $query);
            exit;
        }
    }

    public static function requireRole($role, $loginParams = [])
    {
        self::requireAuth('login', $loginParams);
        if ((currentUser()['role'] ?? '') !== $role) {
            http_response_code(403);
            die('Access denied: you do not have the required permissions.');
        }
    }

    /** Back office = admins only: unauthenticated -> login, wrong role -> HTTP 403. */
    protected function requireAdmin()
    {
        self::requireRole('admin', ['admin' => 1]);
    }

    /** Shop, bag and "My orders" are for customers: the admin has no shop window, he goes to the back office. */
    protected function blockAdmin()
    {
        if (isAdmin()) {
            $this->redirect('overview');
        }
    }

    /** Verifies CSRF on POST requests; flashes an error and redirects on failure. */
    protected function checkCsrf($redirectPage, $params = [])
    {
        if (!Security::verifyCsrf()) {
            flash('Invalid security token. Please try again.', true);
            $this->redirect($redirectPage, $params);
        }
    }
}
