<?php

function sessionUserId(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function startAccountSession(mysqli $conn): void
{
    session_start();
    validateAccountSession($conn);
}

function validateAccountSession(mysqli $conn): void
{
    $userId = sessionUserId();
    if ($userId <= 0) {
        return;
    }

    $stmt = $conn->prepare('SELECT password_reset_version FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$account || (int) $account['password_reset_version'] !== ($_SESSION['password_reset_version'] ?? 0)) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

function isAdmin(mysqli $conn): bool
{
    $userId = sessionUserId();
    if ($userId <= 0 || ($_SESSION['admin_authenticated'] ?? false) !== true) {
        return false;
    }

    $stmt = $conn->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ($user['role'] ?? null) === 'admin';
}

function supportAdminId(mysqli $conn): int
{
    $result = $conn->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
    return (int) ($result->fetch_assoc()['id'] ?? 0);
}

function requireAdminPage(mysqli $conn): void
{
    header('Cache-Control: no-store');
    if (sessionUserId() <= 0) {
        header('Location: ../store.php', true, 303);
        exit;
    }
    if (!isAdmin($conn)) {
        http_response_code(403);
        exit('Administrator access required.');
    }
}

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function validCsrfToken(mixed $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function requirePostToken(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('POST required.');
    }
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Reload the page and try again.');
    }
}
