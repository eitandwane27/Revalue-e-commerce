<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
startAccountSession($conn);

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'method_not_allowed']);
        exit;
    }

    $senderId = sessionUserId();
    if ($senderId <= 0 || !validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code($senderId <= 0 ? 401 : 403);
        echo json_encode(['success' => false, 'error' => $senderId <= 0 ? 'sign_in_required' : 'invalid_token']);
        exit;
    }
    $body = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
    if ($body === '') {
        echo json_encode(['success' => false, 'error' => 'empty']);
        exit;
    }

    $receiverId = isAdmin($conn)
        ? filter_var($_POST['to'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : supportAdminId($conn);
    if (!$receiverId || $receiverId === $senderId) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'no_receiver']);
        exit;
    }

    // Resolve display names (fallback to email)
    $nameSql = "SELECT id, COALESCE(NULLIF(Full_name,''), E_mail) AS display_name FROM users WHERE id IN (?, ?) ORDER BY id";
    $ns = $conn->prepare($nameSql);
    $ns->bind_param('ii', $senderId, $receiverId);
    $ns->execute();
    $nr = $ns->get_result();
    $senderName = '';
    $receiverName = '';
    while ($row = $nr->fetch_assoc()) {
        if ((int)$row['id'] === $senderId) $senderName = $row['display_name'];
        if ((int)$row['id'] === $receiverId) $receiverName = $row['display_name'];
    }
    $ns->close();
    if ($nr->num_rows !== 2) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'user_missing']);
        exit;
    }

    // Check if denormalized name columns exist; insert accordingly
    $hasSenderName = false; $hasReceiverName = false;
    if ($resCols = $conn->query("SHOW COLUMNS FROM messages LIKE 'sender_name'")) {
        $hasSenderName = $resCols->num_rows > 0; $resCols->close();
    }
    if ($resColr = $conn->query("SHOW COLUMNS FROM messages LIKE 'receiver_name'")) {
        $hasReceiverName = $resColr->num_rows > 0; $resColr->close();
    }

    if ($hasSenderName && $hasReceiverName) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, sender_name, receiver_id, receiver_name, body, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param('isiss', $senderId, $senderName, $receiverId, $receiverName, $body);
    } else {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, body, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param('iis', $senderId, $receiverId, $body);
    }
    $stmt->execute();
    $insertedId = $stmt->insert_id;
    $stmt->close();

    echo json_encode(['success' => true, 'id' => (int)$insertedId]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
?>

