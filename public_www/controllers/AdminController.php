<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/Account.php';
require_once __DIR__ . '/../models/DataLog.php';

class AdminController {
    private function checkAdmin() {
        return AuthMiddleware::requireAdmin();
    }

    public function getAccounts() {
        $this->checkAdmin();
        $accounts = Account::getAll();
        echo json_encode($accounts);
    }

    public function createAccount() {
        $this->checkAdmin();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['login']) || !isset($data['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Login and password required']);
            return;
        }

        $isAdmin = isset($data['is_admin']) ? (bool)$data['is_admin'] : false;

        try {
            $account = Account::create($data['login'], $data['password'], $isAdmin);
            http_response_code(201);
            echo json_encode($account);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['error' => 'Account creation failed: ' . $e->getMessage()]);
        }
    }

    public function updateAccount($id) {
        $this->checkAdmin();
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            $account = Account::update($id, $data);

            if (!$account) {
                http_response_code(404);
                echo json_encode(['error' => 'Account not found']);
                return;
            }

            echo json_encode($account);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['error' => 'Update failed: ' . $e->getMessage()]);
        }
    }

    public function deleteAccount($id) {
        $this->checkAdmin();

        try {
            $result = Account::delete($id);

            if ($result) {
                echo json_encode(['success' => true]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Account not found']);
            }
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['error' => 'Delete failed: ' . $e->getMessage()]);
        }
    }

    public function getLogs() {
        $this->checkAdmin();

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $orderBy = $_GET['order_by'] ?? 'created_at';
        $orderDir = $_GET['order_dir'] ?? 'DESC';
        $search = $_GET['search'] ?? '';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';

        $logs = DataLog::getAll($page, $limit, $orderBy, $orderDir, $search, $dateFrom, $dateTo);
        $total = DataLog::countAll($search, $dateFrom, $dateTo);

        echo json_encode([
            'data' => $logs,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }

    public function deleteLog($id) {
        $this->checkAdmin();

        $result = DataLog::delete($id);

        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Log not found']);
        }
    }

    public function getStatistics() {
        $this->checkAdmin();

        $statsByCountry = DataLog::getStatsByCountry();
        $statsByAccount = DataLog::getStatsByAccount();
        $statsByDate = DataLog::getStatsByDate(30);

        echo json_encode([
            'by_country' => $statsByCountry,
            'by_account' => $statsByAccount,
            'by_date' => $statsByDate
        ]);
    }
}
