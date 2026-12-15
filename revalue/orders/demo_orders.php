<?php
require_once __DIR__ . '/../cart/demo_cart.php';

class CheckoutException extends RuntimeException {}

function checkoutAddresses(mysqli $conn, int $userId, bool $demo): array
{
    $stmt = $conn->prepare('SELECT address, address2, address3 FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $addresses = $stmt->get_result()->fetch_row() ?: [];
    $valid = $demo ? ['Demo address'] : [];
    foreach ($addresses as $address) {
        if (!in_array(strtolower(trim($address ?? '')), ['', 'not provided', 'demo address'], true)) {
            $valid[] = $address;
        }
    }
    return $valid;
}

function createCheckoutReview(mysqli $conn, int $userId, array $mode, ?array $cartIds): array
{
    $items = $mode['demo'] ? demoCartItems($conn, $cartIds) : checkoutItems($conn, $userId, $cartIds);
    checkUniquePieces($items);
    if (!$items || ($cartIds !== null && count($items) !== count($cartIds))) {
        throw new CheckoutException('Some selected items are no longer in your cart. Review your cart to continue.');
    }
    return $_SESSION['checkout_review'] = [
        'user_id' => $userId, 'demo' => $mode['demo'], 'revision' => $mode['revision'],
        'token' => bin2hex(random_bytes(32)), 'items' => $items,
    ];
}

function placeDemoOrder(mysqli $conn, array $review, string $address, string $payment, int $now): string
{
    $conn->begin_transaction();
    try {
        $mode = readStoreMode($conn, true);
        requireStoreRevision($mode, $review['revision']);
        if (!$mode['demo'] || !$review['demo'] || $review !== ($_SESSION['checkout_review'] ?? null)
            || $review['user_id'] !== (int) ($_SESSION['user_id'] ?? 0)
            || $review['user_id'] !== $_SESSION['demo']['owner']
            || $mode['revision'] !== $_SESSION['demo']['revision']) {
            throw new CheckoutException('This checkout review has expired.');
        }
        if ($_FILES) {
            throw new CheckoutException('File uploads are unavailable in demo mode.');
        }
        if (!in_array($address, checkoutAddresses($conn, $review['user_id'], true), true)
            || !in_array($payment, ['Cash on Delivery', 'GCash'], true)) {
            throw new CheckoutException('Choose a valid payment method and shipping address.');
        }
        $ids = array_column($review['items'], 'cart_id');
        $items = demoCartItems($conn, $ids);
        checkUniquePieces($items);
        if (!$items || $items !== $review['items']) {
            throw new CheckoutException('Your cart changed. Review the available items before placing your order.');
        }
        $ref = 'DEMO-' . bin2hex(random_bytes(16));
        $order = [
            'reference' => $ref, 'created_at' => $now, 'items' => $items,
            'total' => checkoutTotal($items), 'address' => $address,
            'payment' => $payment === 'GCash' ? 'Simulated GCash' : $payment, 'completed' => false,
        ];
        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }

    unset($_SESSION['checkout_review']);
    removeDemoCartItems($ids);
    $orders = &$_SESSION['demo']['orders'];
    $orders[$ref] = $order;
    if (count($orders) > 10) {
        array_shift($orders);
    }
    return $ref;
}

const DEMO_DELIVERY_SECONDS = 15;

function demoOrderStatus(array $order, int $now): string
{
    if ($order['completed']) {
        return 'Completed';
    }
    return $now >= $order['created_at'] + DEMO_DELIVERY_SECONDS ? 'Delivered' : 'Pending';
}

function findDemoOrder(string $reference): ?array
{
    if (!isset($_SESSION['user_id']) || ($_SESSION['demo']['owner'] ?? null) !== (int) $_SESSION['user_id']
        || !str_starts_with($reference, 'DEMO-')) {
        return null;
    }
    return $_SESSION['demo']['orders'][$reference] ?? null;
}

function receiveDemoOrder(string $reference, int $now): void
{
    if ($_FILES) {
        throw new CheckoutException('File uploads are unavailable in demo mode.');
    }
    $order = findDemoOrder($reference);
    if (!$order) {
        throw new CheckoutException('Demo order expired.');
    }
    if (demoOrderStatus($order, $now) === 'Pending') {
        throw new CheckoutException('Wait until the demo order is delivered.');
    }
    $_SESSION['demo']['orders'][$reference]['completed'] = true;
}

function demoOrderView(array $order, int $now): array
{
    $status = demoOrderStatus($order, $now);
    return [
        'id' => $order['reference'], 'order_date' => date('Y-m-d H:i:s', $order['created_at']),
        'status' => $status, 'total_amount' => $order['total'],
        'shipping_address' => $order['address'], 'payment_method' => $order['payment'],
        'items' => $order['items'],
        'delivery_delay' => $status === 'Pending' ? $order['created_at'] + DEMO_DELIVERY_SECONDS - $now : null,
    ];
}
