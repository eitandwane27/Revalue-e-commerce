<?php
require_once __DIR__ . '/../config/store_mode.php';
require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/listing.php';

function checkUniquePieces(array $items): void
{
    $seen = [];
    foreach ($items as $item) {
        if ((int)$item['quantity'] !== 1 || isset($seen[$item['product_id']])) {
            throw new InvalidArgumentException('Each piece is unique. Please remove all copies of ' . $item['name'] . ' and add it once.');
        }
        $seen[$item['product_id']] = true;
    }
}

function checkoutItems(mysqli $conn, int $userId, ?array $cartIds = null, bool $lock = false): array
{
    $sql = 'SELECT c.id AS cart_id, i.id AS product_id, i.name, i.size, i.price, i.image, c.quantity,
                   i.category, i.condition_grade, i.wear_notes, i.chest_width, i.back_length,
                   i.sleeve_length, i.waist_width, i.rise, i.inseam
            FROM cart c
            JOIN inventory i ON i.id = c.product_id
            WHERE c.user_id = ?';
    $params = [$userId];
    if ($cartIds !== null) {
        $placeholders = implode(', ', array_fill(0, count($cartIds), '?'));
        // Include duplicate legacy rows for each selected piece so a partial
        // selection cannot sidestep the one-garment check.
        $sql .= " AND c.product_id IN
                  (SELECT product_id FROM cart WHERE user_id = ? AND id IN ($placeholders))";
        $params = array_merge($params, [$userId], $cartIds);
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

function savePaymentReceipt(array $upload): string
{
    $extension = match ((new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name'])) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => throw new InvalidArgumentException('Upload a JPEG, PNG, GIF or WebP receipt.'),
    };
    $target = 'uploads/gcash_' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!is_dir(appFilePath('uploads')) && !mkdir(appFilePath('uploads'), 0755, true) && !is_dir(appFilePath('uploads'))) {
        throw new RuntimeException('Cannot create the receipt directory.');
    }
    if (!move_uploaded_file($upload['tmp_name'], appFilePath($target))) {
        throw new RuntimeException('Cannot save the receipt.');
    }
    return $target;
}

function placeOrder(mysqli $conn, int $userId, array $reviewedItems, string $address, string $payment, ?array $upload, int $expectedRevision): ?int
{
    $receipt = null;
    $conn->begin_transaction();

    try {
        $mode = readStoreMode($conn, true);
        requireStoreRevision($mode, $expectedRevision);
        if ($mode['demo']) {
            throw new StoreModeException('Store mode changed. Please reload the page.');
        }
        $items = checkoutItems($conn, $userId, array_column($reviewedItems, 'cart_id'), true);
        checkUniquePieces($items);
        if ($items !== $reviewedItems) {
            $conn->rollback();
            return null;
        }

        if ($payment === 'Online Payment') {
            if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null)) {
                throw new InvalidArgumentException('Please upload your GCash payment receipt.');
            }
            $receipt = savePaymentReceipt($upload);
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
        if ($receipt !== null) {
            unlink(appFilePath($receipt));
        }
        throw $error;
    }
}
