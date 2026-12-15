<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/store_mode.php';

startAccountSession($conn);
requireAdminPage($conn);
header('Cache-Control: private, no-store');
requirePostToken();

$revision = filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT);
$flag = $_POST['demo_mode'] ?? null;
if (!$revision || $revision < 1 || !in_array($flag, ['0', '1'], true)) {
    http_response_code(422);
    exit('Choose a valid setting.');
}
if ($flag === '0' && ($_POST['confirm_live'] ?? null) !== '1') {
    http_response_code(422);
    exit('Confirm live checkout first.');
}
try {
    setStoreMode($conn, $flag === '1', $revision);
} catch (StoreModeException $error) {
    http_response_code(409);
    echo htmlspecialchars($error->getMessage());
    exit(' <a href="admin.php#settings">Return to Store Settings</a>');
}
header('Location: admin.php#settings', true, 303);
exit;
