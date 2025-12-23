<?php

require_once __DIR__ . '/../models/Account.php';

class AuthMiddleware {
    public static function check() {
        if (!isset($_COOKIE['auth_token'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $token = $_COOKIE['auth_token'];
        $account = Account::findByToken($token);

        if (!$account) {
            self::invalidateAuth();
            http_response_code(401);
            echo json_encode(['error' => 'Invalid token']);
            exit;
        }

        if ($account['is_blocked']) {
            self::clearCookies();
            http_response_code(403);
            echo json_encode(['error' => 'Account blocked']);
            exit;
        }

        $_SESSION['account_id'] = $account['id'];
        $_SESSION['is_admin'] = $account['is_admin'];
        return $account;
    }

    public static function requireAdmin() {
        $account = self::check();

        if (!$account['is_admin']) {
            http_response_code(403);
            echo json_encode(['error' => 'Admin access required']);
            exit;
        }

        return $account;
    }

    private static function invalidateAuth() {
        if (isset($_COOKIE['auth_token'])) {
            $token = $_COOKIE['auth_token'];
            $accountId = Account::getAccountIdByToken($token);

            if ($accountId) {
                Account::blockAccount($accountId);
            }
        }

        self::clearCookies();
    }

    private static function clearCookies() {
        if (isset($_COOKIE['auth_token'])) {
            setcookie('auth_token', '', time() - 3600, '/');
            unset($_COOKIE['auth_token']);
        }
    }

    public static function getCurrentAccountId() {
        return $_SESSION['account_id'] ?? null;
    }

    public static function isAdmin() {
        return $_SESSION['is_admin'] ?? false;
    }
}
