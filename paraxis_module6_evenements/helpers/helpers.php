<?php
/* Small utility functions shared by the views and controllers. */

/** 'active' if this link is the current page */
function isActive($page, $currentPage)
{
    return $page === $currentPage ? 'active' : '';
}

/** Alias matching Workshop Template Integration naming */
function navActive($page, $currentPage)
{
    return isActive($page, $currentPage);
}

/** 'active' if the current page is one of the pages of a menu group */
function groupIsActive($pages, $currentPage)
{
    return in_array($currentPage, (array) $pages, true) ? 'active' : '';
}

/** Escape text before printing it (XSS protection) */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Logged-in user, or null */
function currentUser()
{
    return $_SESSION['demo_user'] ?? null;
}

/** Save the user in the session (without the password). Regenerates session ID against session fixation. */
function loginUser($u)
{
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int) $u['id'];
    $_SESSION['username']      = $u['name'];
    $_SESSION['role']          = $u['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['demo_user']     = [
        'id'          => (int) $u['id'],
        'name'        => $u['name'],
        'email'       => $u['email'],
        'phone'       => $u['phone'] ?? '',
        'role'        => $u['role'],
        'is_verified' => (int) ($u['is_verified'] ?? 0),
    ];
}

/** Log out cleanly by clearing $_SESSION, expiring the session cookie, and destroying the session. */
function logoutUser()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/** true when the logged-in user confirmed his email (Orders can use it to block checkout) */
function isVerified()
{
    return !empty(currentUser()['is_verified']);
}

/** true when the logged-in user is an admin */
function isAdmin()
{
    return (currentUser()['role'] ?? '') === 'admin';
}

/** 18.9 -> "18.900 TND" (Catalog / Orders) */
function money($amount)
{
    return number_format((float) $amount, 3, '.', ' ') . ' TND';
}

/** "2026-12-05T10:00" -> "Dec 5, 2026, 10:00" (Events) */
function fmtDate($date)
{
    return $date ? date('M j, Y, H:i', strtotime($date)) : '—';
}

/** One-time message shown on the next page (after a redirect) */
function flash($message, $error = false)
{
    $_SESSION['flash'] = ['message' => (string) $message, 'error' => (bool) $error];
}

/** Reads (and removes) the one-time message */
function takeFlash()
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Reads a value of config/config.php with dots: config('db.host'), config('recaptcha.site_key') */
function config($key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/config.php';
    }
    $value = $config;
    foreach (explode('.', (string) $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** "http://localhost/paraxis" (used to build the links sent by email) */
function baseUrl()
{
    return rtrim((string) config('app.url'), '/');
}

/** Page to open after login / sign up (?next=...), otherwise the shop. Only these pages are allowed. */
function safeNext()
{
    $allowed = ['bag', 'my-orders', 'events', 'my-registrations', 'support', 'reviews', 'health-advice', 'quiz', 'my-account', 'donations', 'my-donations'];
    $next    = $_POST['next'] ?? $_GET['next'] ?? '';
    return in_array($next, $allowed, true) ? $next : 'shop';
}

/** "22 123 456", "+216 22123456", "0021622123456" -> "+21622123456". Returns null if it is not a Tunisian number. */
function normalizeTnPhone($raw)
{
    $digits = preg_replace('/[\s.\-()]/', '', (string) $raw);
    return preg_match('/^(?:\+216|00216)?([2-579]\d{7})$/', $digits, $m) ? '+216' . $m[1] : null;
}

/** true in development: dev_show_links is on, OR the site is opened from this PC (localhost). Used to show why an email failed. */
function showDebug()
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return (bool) config('app.dev_show_links') || in_array($ip, ['127.0.0.1', '::1'], true);
}
