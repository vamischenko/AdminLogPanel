<?php

require_once __DIR__ . '/../config/database.php';

class Account {
    public static function findByLogin($login) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT * FROM accounts WHERE login = :login');
        $stmt->execute(['login' => $login]);
        return $stmt->fetch();
    }

    public static function findById($id) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT * FROM accounts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public static function findByToken($token) {
        list($accountId, $hash) = explode(':', $token . ':');

        if (!$accountId) {
            return null;
        }

        $account = self::findById($accountId);

        if (!$account) {
            return null;
        }

        $validHash = hash('sha256', $accountId . $account['password_hash']);

        if ($hash !== $validHash) {
            return null;
        }

        return $account;
    }

    public static function getAccountIdByToken($token) {
        list($accountId) = explode(':', $token . ':');
        return $accountId ?: null;
    }

    public static function generateToken($accountId, $passwordHash) {
        $hash = hash('sha256', $accountId . $passwordHash);
        return $accountId . ':' . $hash;
    }

    public static function blockAccount($accountId) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('UPDATE accounts SET is_blocked = TRUE WHERE id = :id');
        $stmt->execute(['id' => $accountId]);
    }

    public static function getAll() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query('SELECT id, login, is_admin, is_blocked, created_at FROM accounts ORDER BY id');
        return $stmt->fetchAll();
    }

    public static function create($login, $password, $isAdmin = false) {
        $db = Database::getInstance()->getConnection();
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare(
            'INSERT INTO accounts (login, password_hash, is_admin, is_blocked)
             VALUES (:login, :password_hash, :is_admin, FALSE)
             RETURNING id, login, is_admin, is_blocked, created_at'
        );

        $stmt->execute([
            'login' => $login,
            'password_hash' => $passwordHash,
            'is_admin' => $isAdmin
        ]);

        return $stmt->fetch();
    }

    public static function update($id, $data) {
        $db = Database::getInstance()->getConnection();
        $fields = [];
        $params = ['id' => $id];

        if (isset($data['login'])) {
            $fields[] = 'login = :login';
            $params['login'] = $data['login'];
        }

        if (isset($data['password'])) {
            $fields[] = 'password_hash = :password_hash';
            $params['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (isset($data['is_admin'])) {
            $fields[] = 'is_admin = :is_admin';
            $params['is_admin'] = $data['is_admin'];
        }

        if (isset($data['is_blocked'])) {
            $fields[] = 'is_blocked = :is_blocked';
            $params['is_blocked'] = $data['is_blocked'];
        }

        if (empty($fields)) {
            return self::findById($id);
        }

        $sql = 'UPDATE accounts SET ' . implode(', ', $fields) . ' WHERE id = :id RETURNING id, login, is_admin, is_blocked, created_at';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch();
    }

    public static function delete($id) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('DELETE FROM accounts WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
