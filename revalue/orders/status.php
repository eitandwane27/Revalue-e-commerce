<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/order_workflow.php';
require_once __DIR__ . '/demo_orders.php';
session_start();

$action = $orderAction ?? ($_POST['action'] ?? null);
$returnToDashboard = $_SERVER['REQUEST_METHOD'] === 'POST'
    && $action === 'receive'
    && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')
    && sessionUserId() > 0;

function sendOrderStatus(int $httpStatus, array $result, bool $returnToDashboard): never
{
    header('Cache-Control: private, no-store');
    if ($returnToDashboard) {
        $_SESSION['order_status_notice'] = $result;
        header('Location: ../account/userDashboard.php?section=orders', true, 303);
        exit;
    }
    http_response_code($httpStatus);
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        throw new OrderStatusException('POST required.', 405);
    }

    if (sessionUserId() <= 0) {
        throw new OrderStatusException('Sign in to update an order.', 401);
    }
    require __DIR__ . '/../config/db.php';
    validateAccountSession($conn);
    $userId = sessionUserId();
    if ($userId <= 0) {
        throw new OrderStatusException('Sign in to update an order.', 401);
    }
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        throw new OrderStatusException('Reload the page and try again.', 403);
    }
    if (!is_string($action)) {
        throw new OrderStatusException('Choose a valid order action.', 422);
    }

    $revision = filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    if ($action === 'receive') {
        $confirmation = $_POST['confirmation'] ?? null;
        if (!is_string($confirmation) || strtoupper(trim($confirmation)) !== 'RECEIVED') {
            throw new OrderStatusException("Type 'RECEIVED' to confirm.", 422);
        }
        $mode = readStoreMode($conn);
        syncDemoSession($userId, $mode);
        requireStoreRevision($mode, $revision);
        if ($mode['demo']) {
            $reference = $_POST['order_id'] ?? null;
            if (!is_string($reference)) {
                throw new OrderStatusException('Choose a valid demo order.', 422);
            }
            receiveDemoOrder($reference, time());
            sendOrderStatus(200, ['success' => true, 'status' => 'Completed'], $returnToDashboard);
        }
    }

    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($orderId === false) {
        throw new OrderStatusException('Choose a valid order.', 422);
    }
    $admin = $action !== 'receive' && isAdmin($conn);
    $status = changeOrderStatus($conn, $orderId, $userId, $admin, $action, $_FILES['productImage'] ?? null, $revision);
    sendOrderStatus(200, ['success' => true, 'status' => $status], $returnToDashboard);
} catch (OrderStatusException $error) {
    sendOrderStatus($error->getCode(), ['success' => false, 'error' => $error->getMessage()], $returnToDashboard);
} catch (StoreModeException | CheckoutException $error) {
    sendOrderStatus(409, ['success' => false, 'error' => $error->getMessage()], $returnToDashboard);
} catch (Throwable $error) {
    error_log('Order status update failed: ' . $error->getMessage());
    sendOrderStatus(500, ['success' => false, 'error' => 'We could not update the order. Please try again.'], $returnToDashboard);
}
