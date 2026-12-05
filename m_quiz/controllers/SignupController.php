<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../services/Mailer.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/Security.php';

/**
 * Sign up + email verification controller (prepared PDO queries + User entity).
 * Routes: signup, verify-email, resend-verification
 */
class SignupController extends Controller
{
    protected $page   = 'login';
    protected $title  = "Sign up | Par'Axis";
    protected $layout = 'FrontOffice';

    private function findUserByEmail($email)
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    private function findUserById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    public function signup()
    {
        $message    = '';
        $name       = $email = $phone = '';
        $next       = safeNext();
        $done       = false;
        $mailFailed = false;

        if ($this->isPost()) {
            $name     = trim($_POST['name'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $phone    = trim($_POST['phone'] ?? '');
            $phoneOk  = normalizeTnPhone($phone);
            $password = $_POST['password'] ?? '';
            $confirm  = $_POST['confirmPassword'] ?? '';

            if ($err = Security::checkForm()) {
                $message = $err;
            } elseif (mb_strlen($name) < 2) {
                $message = 'Your name must have at least 2 characters.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message = 'Please enter a valid email address.';
            } elseif ($phoneOk === null) {
                $message = 'Please enter a valid Tunisian phone number (8 digits, e.g. 22 123 456).';
            } elseif ($err = Security::passwordError($password, $confirm)) {
                $message = $err;
            } elseif ($this->findUserByEmail($email)) {
                $message = 'An account with this email already exists. Please log in.';
            } else {
                try {
                    $token = bin2hex(random_bytes(32));
                    $user  = new User();
                    $user->setName($name);
                    $user->setEmail(strtolower($email));
                    $user->setPhone($phoneOk);
                    $user->setPasswordHash(password_hash($password, PASSWORD_DEFAULT));
                    $user->setRole('customer'); // forced to customer
                    $user->setIsVerified(0);
                    $user->setVerifyToken(hash('sha256', $token));

                    $stmt = $this->db->prepare(
                        'INSERT INTO users (name, email, phone, password_hash, role, is_verified, verify_token) VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $user->getName(),
                        $user->getEmail(),
                        $user->getPhone(),
                        $user->getPasswordHash(),
                        $user->getRole(),
                        $user->getIsVerified(),
                        $user->getVerifyToken(),
                    ]);
                    $created = $this->findUserById((int) $this->db->lastInsertId());

                    $link = baseUrl() . '/index.php?action=verify-email&token=' . $token;
                    $mailFailed = !Mailer::send($email, "Confirm your Par'Axis account", Mailer::template(
                        'Welcome to Par\'Axis, ' . $created->getName() . '!',
                        'Please confirm your email address to activate your account and place orders.',
                        'Confirm my email',
                        $link
                    ));
                    loginUser($created->toArray());
                    $done = true;
                } catch (PDOException $e) {
                    $message = 'An account with this email already exists. Please log in.';
                }
            }
        }

        $this->render('auth/signup', [
            'message'    => $message,
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone,
            'next'       => $next,
            'done'       => $done,
            'mailFailed' => $mailFailed,
            'mailError'  => ($mailFailed && showDebug()) ? Mailer::$lastError : '',
        ]);
    }

    public function verify()
    {
        $this->title = "Confirm your email | Par'Axis";
        $token = $_GET['token'] ?? '';
        $flash = takeFlash();

        if (is_string($token) && $token !== '') {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE verify_token = ? LIMIT 1');
            $stmt->execute([hash('sha256', $token)]);
            $userId = $stmt->fetchColumn();

            if ($userId) {
                $this->db->prepare('UPDATE users SET is_verified = 1, verify_token = NULL WHERE id = ?')->execute([(int) $userId]);
                if ((int) (currentUser()['id'] ?? 0) === (int) $userId) {
                    $_SESSION['demo_user']['is_verified'] = 1;
                }
                $state = 'success';
            } else {
                $state = 'invalid';
            }
        } elseif (currentUser() && !isVerified()) {
            $state = 'pending';
        } else {
            $this->redirect('home');
        }

        $this->render('auth/verify-email', ['state' => $state, 'flash' => $flash]);
    }

    public function resend()
    {
        $u = currentUser();
        if (!$u || !$this->isPost()) {
            $this->redirect('login');
        }
        if ($err = Security::checkForm(false)) {
            flash($err, true);
            $this->redirect('verify-email');
        }
        $user = $this->findUserById((int) $u['id']);
        if ($user && !$user->getIsVerified()) {
            $token = bin2hex(random_bytes(32));
            $this->db->prepare('UPDATE users SET is_verified = 0, verify_token = ? WHERE id = ?')
                ->execute([hash('sha256', $token), $user->getId()]);

            $link = baseUrl() . '/index.php?action=verify-email&token=' . $token;
            $sent = Mailer::send($user->getEmail(), "Confirm your Par'Axis account", Mailer::template(
                'Confirm your email', 'Click the button to activate your account.', 'Confirm my email', $link
            ));
            if ($sent) {
                flash('A new confirmation email was sent to ' . $user->getEmail() . '.');
            } else {
                flash('Sorry, the email could not be sent right now. Please try again in a few minutes.'
                    . (showDebug() ? ' Reason: ' . Mailer::$lastError : ''), true);
            }
        }
        $this->redirect('verify-email');
    }
}
