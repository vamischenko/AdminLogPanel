<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/DataLog.php';

class ExportController {
    public function exportAdminLogs() {
        AuthMiddleware::requireAdmin();

        $search = $_GET['search'] ?? '';
        $orderBy = $_GET['order_by'] ?? 'created_at';
        $orderDir = $_GET['order_dir'] ?? 'DESC';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';

        $logs = DataLog::getAll(1, 10000, $orderBy, $orderDir, $search, $dateFrom, $dateTo);

        $this->outputCSV($logs['data'], 'admin_logs.csv', true);
    }

    public function exportUserLogs() {
        AuthMiddleware::check();
        $accountId = AuthMiddleware::getCurrentAccountId();

        $search = $_GET['search'] ?? '';
        $orderBy = $_GET['order_by'] ?? 'created_at';
        $orderDir = $_GET['order_dir'] ?? 'DESC';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';

        $logs = DataLog::getByAccountId($accountId, 1, 10000, $orderBy, $orderDir, $search, $dateFrom, $dateTo);

        $this->outputCSV($logs['data'], 'my_logs.csv', false);
    }

    private function outputCSV($data, $filename, $includeAccount = false) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        if ($includeAccount) {
            fputcsv($output, ['ID', 'Account', 'Log ID', 'IP Address', 'Country', 'Country Valid', 'Info', 'Date']);
        } else {
            fputcsv($output, ['Log ID', 'IP Address', 'Country', 'Country Valid', 'Info', 'Date']);
        }

        foreach ($data as $row) {
            if ($includeAccount) {
                fputcsv($output, [
                    $row['id'],
                    $row['account_login'] ?? 'N/A',
                    $row['account_log_id'],
                    $row['ip_address'],
                    $row['country'],
                    $row['country_true'] ? 'Yes' : 'No',
                    $row['info_text'],
                    $row['created_at']
                ]);
            } else {
                fputcsv($output, [
                    $row['account_log_id'],
                    $row['ip_address'],
                    $row['country'],
                    $row['country_true'] ? 'Yes' : 'No',
                    $row['info_text'],
                    $row['created_at']
                ]);
            }
        }

        fclose($output);
        exit;
    }
}
