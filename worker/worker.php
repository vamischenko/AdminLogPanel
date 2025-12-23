<?php

require_once __DIR__ . '/../public_www/config/database.php';
require_once __DIR__ . '/../public_www/models/DataLog.php';
require_once __DIR__ . '/GeoIP.php';

class Worker {
    private $testDir;
    private $accountId;

    public function __construct($accountId = 2) {
        $this->testDir = __DIR__ . '/test';
        $this->accountId = $accountId;
    }

    public function generate($count = 10) {
        echo "Starting data generation...\n";
        echo "Generating $count records for account ID: {$this->accountId}\n\n";

        $folders = $this->getTestFolders();

        if (empty($folders)) {
            echo "Error: No test folders found in {$this->testDir}\n";
            return;
        }

        echo "Found " . count($folders) . " test folders\n\n";

        $generated = 0;
        $folderIndex = 0;

        for ($i = 0; $i < $count; $i++) {
            $folder = $folders[$folderIndex % count($folders)];
            $folderIndex++;

            echo "Processing folder: $folder\n";

            $data = $this->readFolderData($folder);

            if (!$data) {
                echo "  Skipping - invalid data\n\n";
                continue;
            }

            echo "  IP: {$data['ip']}\n";
            echo "  Country (file): {$data['country']}\n";
            echo "  Info length: " . strlen($data['info']) . " chars\n";

            echo "  Checking GeoIP... ";
            $countryTrue = GeoIP::checkCountry($data['ip'], $data['country']);
            $actualCountry = GeoIP::getCountry($data['ip']);
            echo ($countryTrue ? 'MATCH' : 'MISMATCH') . " (actual: $actualCountry)\n";

            try {
                $log = DataLog::create(
                    $this->accountId,
                    'LOG-' . uniqid(),
                    $data['ip'],
                    $data['country'],
                    $countryTrue,
                    $data['info']
                );

                echo "  Created: ID={$log['id']}, AccountLogID={$log['account_log_id']}\n";
                $generated++;
            } catch (Exception $e) {
                echo "  Error: " . $e->getMessage() . "\n";
            }

            echo "\n";
            usleep(200000);
        }

        echo "Generation complete!\n";
        echo "Successfully generated: $generated records\n";
    }

    private function getTestFolders() {
        $folders = [];

        if (!is_dir($this->testDir)) {
            return $folders;
        }

        $items = scandir($this->testDir);

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $this->testDir . '/' . $item;

            if (is_dir($path)) {
                $folders[] = $path;
            }
        }

        return $folders;
    }

    private function readFolderData($folder) {
        $infoFile = $folder . '/info.txt';
        $countryFile = $folder . '/country.txt';

        if (!file_exists($infoFile) || !file_exists($countryFile)) {
            return null;
        }

        $info = file_get_contents($infoFile);
        $countryContent = file_get_contents($countryFile);

        if (!preg_match('/ip:\s*([0-9.]+)/i', $countryContent, $ipMatch)) {
            return null;
        }

        if (!preg_match('/Country:\s*([A-Z]{2,3})/i', $countryContent, $countryMatch)) {
            return null;
        }

        return [
            'ip' => $ipMatch[1],
            'country' => strtoupper($countryMatch[1]),
            'info' => substr($info, 0, 1000)
        ];
    }
}

if (php_sapi_name() === 'cli') {
    $count = isset($argv[1]) ? (int)$argv[1] : 10;
    $accountId = isset($argv[2]) ? (int)$argv[2] : 2;

    $worker = new Worker($accountId);
    $worker->generate($count);
} else {
    echo "This script should be run from CLI\n";
    echo "Usage: php worker.php [count] [account_id]\n";
    echo "Example: php worker.php 50 2\n";
}
