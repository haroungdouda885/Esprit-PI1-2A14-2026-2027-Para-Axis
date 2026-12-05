<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../services/Auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/Security.php';

/**
 * Login / logout controller (prepared PDO queries + User entity).
 * Routes: login, logout
 */
class LoginController extends Controller
{
    protected $page   = 'login';
    protected $title  = "Login | Par'Axis";
    protected $layout = 'FrontOffice';

    private function findUserByEmail($email)
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    public function login()
    {
        $message = isset($_GET['admin']) ? 'Back office access: log in with an admin account.' : '';
        $error   = false;
        $email   = '';
        $next    = safeNext();

        if ($flash = takeFlash()) {
            $message = $flash['message'];
            $error   = !empty($flash['error']);
        }

        if ($this->isPost()) {
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $error    = true;

            if ($err = Security::checkForm()) {
                $message = $err;
            } elseif ($email === '' || $password === '') {
                $message = 'Please fill in your email and password.';
            } elseif (Security::isLockedOut($email)) {
                $message = 'Too many failed attempts. Please try again in ' . Security::lockoutMinutes() . ' minutes.';
            } else {
                $user = $this->findUserByEmail($email);
                if ($user && password_verify($password, $user->getPasswordHash())) {
                    if ($user->getIsBlocked()) {
                        $message = 'This account has been blocked. Please contact support.';
                    } else {
                        Security::clearAttempts($email);
                        loginUser($user->toArray());
                        if (!empty($_POST['remember'])) {
                            Auth::remember($user->getId());
                        }
                        $this->redirect($user->getRole() === 'admin' ? 'overview' : $next);
                    }
                } else {
                    Security::recordFailure($email);
                    $message = 'Incorrect email or password.';
                }
            }
        }

        $this->render('auth/login', ['message' => $message, 'error' => $error, 'email' => $email, 'next' => $next]);
    }

    public function logout()
    {
        Auth::forget();
        logoutUser();
        $this->redirect('home');
    }
}
