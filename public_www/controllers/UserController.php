<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/DataLog.php';

class UserController {
    public function getLogs() {
        AuthMiddleware::check();
        $accountId = AuthMiddleware::getCurrentAccountId();

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $orderBy = $_GET['order_by'] ?? 'created_at';
        $orderDir = $_GET['order_dir'] ?? 'DESC';
        $search = $_GET['search'] ?? '';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';

        $logs = DataLog::getByAccountId($accountId, $page, $limit, $orderBy, $orderDir, $search, $dateFrom, $dateTo);
        $total = DataLog::countByAccountId($accountId, $search, $dateFrom, $dateTo);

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
}
