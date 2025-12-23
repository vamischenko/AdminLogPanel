<?php

class GeoIP {
    private static $apiUrl = 'http://ip-api.com/json/';

    public static function getCountry($ip) {
        $url = self::$apiUrl . $ip;

        $context = stream_context_create([
            'http' => [
                'timeout' => 5,
                'ignore_errors' => true
            ]
        ]);

        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            return null;
        }

        $data = json_decode($response, true);

        if (!$data || $data['status'] !== 'success') {
            return null;
        }

        return $data['countryCode'];
    }

    public static function checkCountry($ip, $expectedCountry) {
        $actualCountry = self::getCountry($ip);

        if ($actualCountry === null) {
            return false;
        }

        return strtoupper($actualCountry) === strtoupper($expectedCountry);
    }
}
