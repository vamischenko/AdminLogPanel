#!/usr/bin/env php
<?php

if (php_sapi_name() !== 'cli') {
    die("This script should be run from CLI\n");
}

if ($argc < 2) {
    echo "Usage: php generate_password.php <password>\n";
    echo "Example: php generate_password.php mypassword123\n";
    exit(1);
}

$password = $argv[1];
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: $password\n";
echo "Hash: $hash\n";
echo "\nUse this hash in SQL INSERT statements for the password_hash column.\n";
