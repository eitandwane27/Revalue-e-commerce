<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
startAccountSession($conn);
requireAdminPage($conn);
requirePostToken();

// Check if ID is provided
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    header("Location: admin.php?deleted=error#products", true, 303);
    exit();
}

// Delete product
$stmt = $conn->prepare("DELETE FROM inventory WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute() && $stmt->affected_rows === 1) {
    header("Location: admin.php?deleted=success#products", true, 303);
    exit();
} else {
    header("Location: admin.php?deleted=error#products", true, 303);
    exit();
}
?>
