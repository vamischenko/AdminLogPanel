<?php

require_once __DIR__ . '/../config/database.php';

class DataLog {
    public static function getByAccountId($accountId, $page = 1, $limit = 20, $orderBy = 'created_at', $orderDir = 'DESC', $search = '', $dateFrom = '', $dateTo = '') {
        $db = Database::getInstance()->getConnection();
        $offset = ($page - 1) * $limit;

        $whereClauses = ['account_id = :account_id'];
        $params = ['account_id' => $accountId, 'limit' => $limit, 'offset' => $offset];

        if (!empty($search)) {
            $whereClauses[] = 'info_text ILIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        if (!empty($dateFrom)) {
            $whereClauses[] = 'created_at >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if (!empty($dateTo)) {
            $whereClauses[] = 'created_at <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        $whereSQL = implode(' AND ', $whereClauses);
        $allowedOrderBy = ['created_at', 'country', 'account_log_id'];
        $orderBy = in_array($orderBy, $allowedOrderBy) ? $orderBy : 'created_at';
        $orderDir = strtoupper($orderDir) === 'ASC' ? 'ASC' : 'DESC';

        $stmt = $db->prepare(
            "SELECT * FROM data_logs
             WHERE $whereSQL
             ORDER BY $orderBy $orderDir
             LIMIT :limit OFFSET :offset"
        );

        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countByAccountId($accountId, $search = '', $dateFrom = '', $dateTo = '') {
        $db = Database::getInstance()->getConnection();

        $whereClauses = ['account_id = :account_id'];
        $params = ['account_id' => $accountId];

        if (!empty($search)) {
            $whereClauses[] = 'info_text ILIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        if (!empty($dateFrom)) {
            $whereClauses[] = 'created_at >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if (!empty($dateTo)) {
            $whereClauses[] = 'created_at <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        $whereSQL = implode(' AND ', $whereClauses);

        $stmt = $db->prepare("SELECT COUNT(*) as count FROM data_logs WHERE $whereSQL");
        $stmt->execute($params);
        $result = $stmt->fetch();

        return (int)$result['count'];
    }

    public static function getAll($page = 1, $limit = 20, $orderBy = 'created_at', $orderDir = 'DESC', $search = '', $dateFrom = '', $dateTo = '') {
        $db = Database::getInstance()->getConnection();
        $offset = ($page - 1) * $limit;

        $whereClauses = [];
        $params = ['limit' => $limit, 'offset' => $offset];

        if (!empty($search)) {
            $whereClauses[] = 'dl.info_text ILIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        if (!empty($dateFrom)) {
            $whereClauses[] = 'dl.created_at >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if (!empty($dateTo)) {
            $whereClauses[] = 'dl.created_at <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        $whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
        $allowedOrderBy = ['id', 'created_at', 'country', 'account_id'];
        $orderBy = in_array($orderBy, $allowedOrderBy) ? $orderBy : 'created_at';
        $orderDir = strtoupper($orderDir) === 'ASC' ? 'ASC' : 'DESC';

        $stmt = $db->prepare(
            "SELECT dl.*, a.login as account_login
             FROM data_logs dl
             JOIN accounts a ON dl.account_id = a.id
             $whereSQL
             ORDER BY dl.$orderBy $orderDir
             LIMIT :limit OFFSET :offset"
        );

        $stmt->execute($params);
        return ['data' => $stmt->fetchAll()];
    }

    public static function countAll($search = '', $dateFrom = '', $dateTo = '') {
        $db = Database::getInstance()->getConnection();

        $whereClauses = [];
        $params = [];

        if (!empty($search)) {
            $whereClauses[] = 'info_text ILIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        if (!empty($dateFrom)) {
            $whereClauses[] = 'created_at >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if (!empty($dateTo)) {
            $whereClauses[] = 'created_at <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        $whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

        $stmt = $db->prepare("SELECT COUNT(*) as count FROM data_logs $whereSQL");
        $stmt->execute($params);
        $result = $stmt->fetch();

        return (int)$result['count'];
    }

    public static function delete($id) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('DELETE FROM data_logs WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public static function create($accountId, $logId, $ipAddress, $country, $countryTrue, $infoText) {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare(
            'INSERT INTO data_logs (account_id, log_id, ip_address, country, country_true, info_text)
             VALUES (:account_id, :log_id, :ip_address, :country, :country_true, :info_text)
             RETURNING *'
        );

        $stmt->execute([
            'account_id' => $accountId,
            'log_id' => $logId,
            'ip_address' => $ipAddress,
            'country' => $country,
            'country_true' => $countryTrue,
            'info_text' => $infoText
        ]);

        return $stmt->fetch();
    }

    public static function getStatsByCountry() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query(
            'SELECT country, COUNT(*) as count
             FROM data_logs
             GROUP BY country
             ORDER BY count DESC'
        );
        return $stmt->fetchAll();
    }

    public static function getStatsByAccount() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query(
            'SELECT a.login, COUNT(dl.id) as count
             FROM accounts a
             LEFT JOIN data_logs dl ON a.id = dl.account_id
             GROUP BY a.id, a.login
             ORDER BY count DESC'
        );
        return $stmt->fetchAll();
    }

    public static function getStatsByDate($days = 30) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            'SELECT DATE(created_at) as date, COUNT(*) as count
             FROM data_logs
             WHERE created_at >= NOW() - INTERVAL \':days days\'
             GROUP BY DATE(created_at)
             ORDER BY date DESC'
        );
        $stmt->execute(['days' => $days]);
        return $stmt->fetchAll();
    }
}
