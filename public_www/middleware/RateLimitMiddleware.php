<?php

class RateLimitMiddleware {
    private static $limits = [
        'login' => ['max' => 5, 'window' => 300],
        'api' => ['max' => 100, 'window' => 60]
    ];

    public static function check($type = 'api') {
        if (!isset(self::$limits[$type])) {
            $type = 'api';
        }

        $limit = self::$limits[$type];
        $key = self::getKey($type);

        if (!isset($_SESSION['rate_limit'])) {
            $_SESSION['rate_limit'] = [];
        }

        $now = time();

        if (!isset($_SESSION['rate_limit'][$key])) {
            $_SESSION['rate_limit'][$key] = [
                'count' => 1,
                'start' => $now
            ];
            return;
        }

        $data = $_SESSION['rate_limit'][$key];

        if ($now - $data['start'] > $limit['window']) {
            $_SESSION['rate_limit'][$key] = [
                'count' => 1,
                'start' => $now
            ];
            return;
        }

        if ($data['count'] >= $limit['max']) {
            $remaining = $limit['window'] - ($now - $data['start']);
            http_response_code(429);
            header('Retry-After: ' . $remaining);
            echo json_encode([
                'error' => 'Too many requests',
                'retry_after' => $remaining
            ]);
            exit;
        }

        $_SESSION['rate_limit'][$key]['count']++;
    }

    private static function getKey($type) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        return $type . '_' . $ip;
    }

    public static function cleanup() {
        if (!isset($_SESSION['rate_limit'])) {
            return;
        }

        $now = time();
        foreach ($_SESSION['rate_limit'] as $key => $data) {
            if ($now - $data['start'] > 3600) {
                unset($_SESSION['rate_limit'][$key]);
            }
        }
    }
}
