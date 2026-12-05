<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../services/Auth.php';
require_once __DIR__ . '/../services/Mailer.php';
require_once __DIR__ . '/../models/PasswordReset.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/Security.php';

/**
 * Forgot / reset password controller (prepared PDO queries + entities).
 * Routes: forgot-password, reset-password
 */
class PasswordResetController extends Controller
{
    protected $page   = 'login';
    protected $title  = "Forgot password | Par'Axis";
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

    public function forgot()
    {
        $message = '';
        $error   = false;
        $email   = '';
        $sent    = false;

        if ($this->isPost()) {
            $email = trim($_POST['email'] ?? '');

            if ($err = Security::checkForm()) {
                $message = $err;
                $error   = true;
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message = 'Please enter a valid email address.';
                $error   = true;
            } else {
                $user = $this->findUserByEmail($email);
                if ($user && !$user->getIsBlocked()) {
                    $token   = bin2hex(random_bytes(32));
                    $minutes = 60;
                    $this->db->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user->getId()]);
                    $this->db->prepare(
                        "INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE))"
                    )->execute([$user->getId(), hash('sha256', $token)]);

                    $link = baseUrl() . '/index.php?action=reset-password&token=' . $token;
                    Mailer::send($user->getEmail(), "Reset your Par'Axis password", Mailer::template(
                        'Reset your password',
                        'We received a request to reset your password. This link is valid for 60 minutes and can be used once.',
                        'Choose a new password',
                        $link
                    ));
                }
                $sent = true;
            }
        }

        $this->render('auth/forgot-password', [
            'message' => $message,
            'error'   => $error,
            'email'   => $email,
            'sent'    => $sent,
        ]);
    }

    public function reset()
    {
        $this->title = "New password | Par'Axis";
        $token = $_POST['token'] ?? $_GET['token'] ?? '';
        $token = is_string($token) ? $token : '';

        $reset = null;
        if ($token !== '') {
            $stmt = $this->db->prepare('SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > NOW() LIMIT 1');
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch();
            if ($row) {
                $reset = PasswordReset::fromArray($row);
            }
        }
        $message = '';

        if ($reset && $this->isPost()) {
            $password = $_POST['password'] ?? '';
            $confirm  = $_POST['confirmPassword'] ?? '';

            if ($err = Security::checkForm(false)) {
                $message = $err;
            } elseif ($err = Security::passwordError($password, $confirm)) {
                $message = $err;
            } else {
                $userId = $reset->getUserId();
                $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                $this->db->prepare('UPDATE password_resets SET used = 1 WHERE id = ?')
                    ->execute([$reset->getId()]);
                Auth::deleteTokensForUser($userId);

                if ($owner = $this->findUserById($userId)) {
                    Mailer::sendPasswordChanged($owner->getEmail(), $owner->getName());
                }
                flash('Your password was updated. You can log in now.');
                $this->redirect('login');
            }
        }

        $this->render('auth/reset-password', ['valid' => $reset !== null, 'token' => $token, 'message' => $message]);
    }
}
