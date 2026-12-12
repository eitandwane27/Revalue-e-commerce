<?php

function checkoutItems(mysqli $conn, int $userId, ?array $cartIds = null, bool $lock = false): array
{
    $sql = 'SELECT c.id AS cart_id, i.id AS product_id, i.name, i.size, i.price, i.image, c.quantity
            FROM cart c
            JOIN inventory i ON i.id = c.product_id
            WHERE c.user_id = ?';
    $params = [$userId];
    if ($cartIds !== null) {
        $placeholders = implode(', ', array_fill(0, count($cartIds), '?'));
        $sql .= " AND c.id IN ($placeholders)";
        $params = array_merge($params, $cartIds);
    }
    $sql .= ' ORDER BY c.id';
    if ($lock) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function checkoutTotal(array $items): int
{
    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

function placeOrder(mysqli $conn, int $userId, array $reviewedItems, string $address, string $payment, ?string $receipt): ?int
{
    $conn->begin_transaction();

    try {
        $items = checkoutItems($conn, $userId, array_column($reviewedItems, 'cart_id'), true);
        if ($items !== $reviewedItems) {
            $conn->rollback();
            return null;
        }

        $total = checkoutTotal($items);
        $names = json_encode(array_column($items, 'name'), JSON_THROW_ON_ERROR);
        $images = json_encode(array_column($items, 'image'), JSON_THROW_ON_ERROR);
        $sizes = json_encode(array_column($items, 'size'), JSON_THROW_ON_ERROR);
        $prices = json_encode(array_column($items, 'price'), JSON_THROW_ON_ERROR);
        $order = $conn->prepare('INSERT INTO orders
            (user_id, total_amount, payment_method, payment_proof, shipping_address, product_names, product_images, product_sizes, product_prices)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $order->bind_param('iisssssss', $userId, $total, $payment, $receipt, $address, $names, $images, $sizes, $prices);
        $order->execute();
        $orderId = $order->insert_id;

        // Removing sold listings clears their cart rows. The new order lines use the reviewed snapshots.
        $productIds = array_values(array_unique(array_column($items, 'product_id')));
        $placeholders = implode(', ', array_fill(0, count($productIds), '?'));
        $remove = $conn->prepare("DELETE FROM inventory WHERE id IN ($placeholders)");
        $remove->bind_param(str_repeat('i', count($productIds)), ...$productIds);
        $remove->execute();

        $line = $conn->prepare('INSERT INTO order_items
            (order_id, product_id, product_name, product_image, size, quantity, price) VALUES (?, NULL, ?, ?, ?, ?, ?)');
        foreach ($items as $item) {
            $line->bind_param('isssii', $orderId, $item['name'], $item['image'], $item['size'], $item['quantity'], $item['price']);
            $line->execute();
        }

        $conn->commit();
        return $orderId;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}
