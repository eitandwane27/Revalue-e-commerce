<?php

$localConfigPath = __DIR__ . '/db.local.php';
$localDatabase = is_file($localConfigPath) ? require $localConfigPath : [];

$conn = mysqli_connect(
    $localDatabase['host'] ?? (getenv('REVALUE_DB_HOST') ?: 'localhost'),
    $localDatabase['user'] ?? (getenv('REVALUE_DB_USER') ?: 'root'),
    $localDatabase['password'] ?? (string) getenv('REVALUE_DB_PASSWORD'),
    $localDatabase['name'] ?? (getenv('REVALUE_DB_NAME') ?: 'revalue'),
    (int) ($localDatabase['port'] ?? (getenv('REVALUE_DB_PORT') ?: ini_get('mysqli.default_port')))
);
if (mysqli_connect_errno()) {
    echo "Failed to connect: " . mysqli_connect_error();
}
