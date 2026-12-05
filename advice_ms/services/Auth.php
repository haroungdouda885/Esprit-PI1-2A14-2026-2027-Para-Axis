<?php

require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AuthToken.php';
require_once __DIR__ . '/../models/User.php';

/**
 * "Remember me" cookie service (selector + secret; only sha256 hash stored in `auth_tokens`).
 * Auth::restore() is called once per request in index.php.
 */
class Auth
{
    private const COOKIE = 'paraxis_remember';
    private const DAYS   = 30;

    /** Creates the cookie + database row for this user */
    public static function remember($userId)
    {
        $userId    = (int) $userId;
        $selector  = bin2hex(random_bytes(9)); // 18 characters
        $validator = bin2hex(random_bytes(32));
        $days      = max(1, self::DAYS);

        Database::query(
            "INSERT INTO auth_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL {$days} DAY))",
            [$userId, $selector, hash('sha256', $validator)]
        );
        self::setCookie($selector . ':' . $validator, time() + self::DAYS * 86400);
    }

    /** Logs the user in again from the cookie (if valid). The token is rotated on each use. */
    public static function restore()
    {
        if (currentUser() || empty($_COOKIE[self::COOKIE]) || !is_string($_COOKIE[self::COOKIE])) {
            return;
        }
        [$selector, $validator] = array_pad(explode(':', $_COOKIE[self::COOKIE], 2), 2, '');
        $row = Database::query('SELECT * FROM auth_tokens WHERE selector = ? AND expires_at > NOW()', [$selector])->fetch();

        if ($row) {
            $token = AuthToken::fromArray($row);
            if (hash_equals($token->getTokenHash(), hash('sha256', $validator))) {
                $userRow = Database::query('SELECT * FROM users WHERE id = ?', [$token->getUserId()])->fetch();
                if ($userRow) {
                    $user = User::fromArray($userRow);
                    if (!$user->getIsBlocked()) {
                        Database::query('DELETE FROM auth_tokens WHERE selector = ?', [$selector]);
                        loginUser($user->toArray());
                        self::remember($user->getId());
                        return;
                    }
                }
            }
        }
        self::forget();
    }

    /** Removes the cookie and its database row (logout) */
    public static function forget()
    {
        if (!empty($_COOKIE[self::COOKIE]) && is_string($_COOKIE[self::COOKIE])) {
            $selector = explode(':', $_COOKIE[self::COOKIE], 2)[0];
            Database::query('DELETE FROM auth_tokens WHERE selector = ?', [$selector]);
        }
        self::setCookie('', time() - 3600);
        unset($_COOKIE[self::COOKIE]);
    }

    public static function deleteTokensForUser($userId)
    {
        Database::query('DELETE FROM auth_tokens WHERE user_id = ?', [(int) $userId]);
    }

    private static function setCookie($value, $expires)
    {
        setcookie(self::COOKIE, (string) $value, [
            'expires'  => (int) $expires,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
