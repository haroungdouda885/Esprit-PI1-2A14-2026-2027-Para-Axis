<?php

require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Security toolbox: CSRF token, CAPTCHA (built-in image or Google reCAPTCHA),
 * brute force protection, and password validation.
 */
class Security
{
    // ---------- CSRF ----------
    public static function csrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** Hidden input to put inside every POST form */
    public static function csrfField()
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf()
    {
        $sent = $_POST['csrf_token'] ?? '';
        return is_string($sent) && $sent !== '' && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
    }

    // ---------- CAPTCHA (built-in image, or Google reCAPTCHA) ----------
    private const CAPTCHA_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function captchaDriver()
    {
        $driver = (string) config('captcha.driver', 'builtin');
        if ($driver === 'recaptcha' && (empty(config('recaptcha.site_key')) || empty(config('recaptcha.secret_key')))) {
            return 'builtin';
        }
        return in_array($driver, ['builtin', 'recaptcha', 'off'], true) ? $driver : 'builtin';
    }

    public static function captchaEnabled()
    {
        return self::captchaDriver() !== 'off';
    }

    public static function captchaWidget()
    {
        $driver = self::captchaDriver();
        if ($driver === 'off') {
            return '';
        }
        if ($driver === 'recaptcha') {
            return '<script src="https://www.google.com/recaptcha/api.js" async defer></script>'
                 . '<div class="g-recaptcha" data-sitekey="' . e(config('recaptcha.site_key')) . '"></div>';
        }
        $src = 'index.php?action=captcha&amp;t=' . bin2hex(random_bytes(4));
        return '<label for="captcha">Security check</label>'
             . '<div class="captcha-box">'
             . '<img class="captcha-img" src="' . $src . '" width="180" height="60" alt="Security code: type the letters you see">'
             . '<button type="button" class="captcha-refresh" data-captcha-refresh title="Show another image" aria-label="Show another image">&#x21bb;</button>'
             . '</div>'
             . '<input id="captcha" name="captcha" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="10" placeholder="Type the letters of the image">';
    }

    public static function newCaptchaCode()
    {
        $length = max(4, min(8, (int) config('captcha.length', 5)));
        $code   = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::CAPTCHA_CHARS[random_int(0, strlen(self::CAPTCHA_CHARS) - 1)];
        }
        $_SESSION['captcha'] = ['hash' => hash('sha256', $code), 'time' => time()];
        return $code;
    }

    public static function verifyCaptcha()
    {
        $driver = self::captchaDriver();
        if ($driver === 'off') {
            return true;
        }
        if ($driver === 'builtin') {
            $saved = $_SESSION['captcha'] ?? null;
            unset($_SESSION['captcha']);
            $typed = strtoupper(preg_replace('/\s+/', '', (string) ($_POST['captcha'] ?? '')));
            return is_array($saved) && $typed !== ''
                && time() - (int) $saved['time'] <= (int) config('captcha.ttl', 600)
                && hash_equals($saved['hash'], hash('sha256', $typed));
        }

        $response = $_POST['g-recaptcha-response'] ?? '';
        if (!is_string($response) || $response === '') {
            return false;
        }
        $context = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query([
                'secret'   => config('recaptcha.secret_key'),
                'response' => $response,
                'remoteip' => self::clientIp(),
            ]),
            'timeout' => 5,
        ]]);
        $raw = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
        if ($raw === false) {
            return false;
        }
        $data = json_decode($raw, true);
        return !empty($data['success']);
    }

    public static function checkForm($captcha = true)
    {
        if (!self::verifyCsrf()) {
            return 'Invalid security token. Please reload the page and try again.';
        }
        if ($captcha && !self::verifyCaptcha()) {
            return self::captchaDriver() === 'builtin'
                ? 'The security code is not correct. Please type the letters of the new image.'
                : 'Please confirm that you are not a robot.';
        }
        return null;
    }

    // ---------- Brute force protection (table `login_attempts`) ----------
    public static function clientIp()
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function lockoutMinutes()
    {
        return (int) config('security.lockout_minutes', 15);
    }

    public static function isLockedOut($email)
    {
        $max     = (int) config('security.max_attempts', 5);
        $minutes = max(1, self::lockoutMinutes());
        $email   = strtolower(trim((string) $email));

        $byEmail = (int) Database::query(
            "SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL {$minutes} MINUTE)",
            [$email]
        )->fetchColumn();

        $byIp = (int) Database::query(
            "SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL {$minutes} MINUTE)",
            [self::clientIp()]
        )->fetchColumn();

        return $byEmail >= $max || $byIp >= $max * 4;
    }

    public static function recordFailure($email)
    {
        Database::query(
            'INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)',
            [strtolower(trim((string) $email)), self::clientIp()]
        );
    }

    public static function clearAttempts($email)
    {
        Database::query('DELETE FROM login_attempts WHERE email = ?', [strtolower(trim((string) $email))]);
    }

    // ---------- Password rules ----------
    public static function passwordError($password, $confirm)
    {
        $password = (string) $password;
        $confirm  = (string) $confirm;
        if (strlen($password) < 8) {
            return 'The password must have at least 8 characters.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return 'The password must contain at least one letter and one number.';
        }
        if ($password !== $confirm) {
            return 'The passwords do not match.';
        }
        return null;
    }
}
