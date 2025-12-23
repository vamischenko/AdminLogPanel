<?php

require_once __DIR__ . '/../models/Account.php';

class AuthController {
    public function login() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['login']) || !isset($data['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Login and password required']);
            return;
        }

        $account = Account::findByLogin($data['login']);

        if (!$account || !password_verify($data['password'], $account['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            return;
        }

        if ($account['is_blocked']) {
            http_response_code(403);
            echo json_encode(['error' => 'Account is blocked']);
            return;
        }

        $token = Account::generateToken($account['id'], $account['password_hash']);

        setcookie('auth_token', $token, [
            'expires' => time() + 86400,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        require_once __DIR__ . '/../middleware/CsrfMiddleware.php';
        $csrfToken = CsrfMiddleware::generateToken();

        echo json_encode([
            'success' => true,
            'account' => [
                'id' => $account['id'],
                'login' => $account['login'],
                'is_admin' => $account['is_admin']
            ],
            'csrf_token' => $csrfToken
        ]);
    }

    public function logout() {
        setcookie('auth_token', '', time() - 3600, '/');
        echo json_encode(['success' => true]);
    }

    public function me() {
        require_once __DIR__ . '/../middleware/AuthMiddleware.php';
        $account = AuthMiddleware::check();

        echo json_encode([
            'id' => $account['id'],
            'login' => $account['login'],
            'is_admin' => $account['is_admin']
        ]);
    }
}
