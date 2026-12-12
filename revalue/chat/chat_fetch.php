<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
startAccountSession($conn);

header('Content-Type: application/json');

try {
    $userA = sessionUserId();
    if ($userA <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'sign_in_required']);
        exit;
    }
    $since = isset($_GET['since']) ? (int)$_GET['since'] : 0;
    $partnerId = filter_var($_GET['partner'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $userB = isAdmin($conn) ? $partnerId : supportAdminId($conn);
    if (!$userB || $userA === $userB) {
        echo json_encode(['success' => true, 'messages' => []]);
        exit;
    }

    // Fetch messages with names resolved from users (fallback to email if name empty)
    $sql = "
        SELECT m.id,
               m.sender_id,
               COALESCE(NULLIF(us.Full_name, ''), us.E_mail) AS sender_name,
               m.receiver_id,
               COALESCE(NULLIF(ur.Full_name, ''), ur.E_mail) AS receiver_name,
               m.body,
               m.created_at
        FROM messages m
        JOIN users us ON us.id = m.sender_id
        JOIN users ur ON ur.id = m.receiver_id
        WHERE m.id > ? AND ((m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?))
        ORDER BY m.id ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiiii', $since, $userA, $userB, $userB, $userA);
    $stmt->execute();
    $res = $stmt->get_result();
    $messages = [];
    while ($m = $res->fetch_assoc()) {
        $messages[] = [
            'id' => (int)$m['id'],
            'sender_id' => (int)$m['sender_id'],
            'sender_name' => $m['sender_name'],
            'receiver_id' => (int)$m['receiver_id'],
            'receiver_name' => $m['receiver_name'],
            'body' => $m['body'],
            'created_at' => $m['created_at']
        ];
    }
    $stmt->close();

    echo json_encode(['success' => true, 'messages' => $messages]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
?>

