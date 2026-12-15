<?php
if (PHP_SAPI !== 'cli') {
    exit(1);
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectFailure(callable $action, string $message): void
{
    try {
        $action();
    } catch (RuntimeException | InvalidArgumentException $e) {
        check(strpos($e->getMessage(), $message) !== false, $e->getMessage());
        return;
    }
    throw new RuntimeException("Expected failure containing $message");
}

function importSql(mysqli $db, string $path): void
{
    $db->multi_query(file_get_contents($path));
    while ($db->more_results()) {
        $db->next_result();
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('127.0.0.1', 'root', '', null, 33948);
$dbName = 'demo_test_' . bin2hex(random_bytes(8));
$db->query("CREATE DATABASE `$dbName`");
register_shutdown_function(static function () use ($db, $dbName): void {
    $db->rollback();
    $db->query("DROP DATABASE `$dbName`");
});
$db->select_db($dbName);
importSql($db, __DIR__ . '/../../database/schema.sql');
importSql($db, __DIR__ . '/seed.sql');
