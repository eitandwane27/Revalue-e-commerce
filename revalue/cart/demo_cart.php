<?php
require_once __DIR__ . '/../config/store_mode.php';
require_once __DIR__ . '/../orders/checkout.php';

class CartException extends RuntimeException {}

function syncDemoSession(int $userId, array $mode): void
{
    if (($_SESSION['demo']['owner'] ?? null) !== $userId ||
        ($_SESSION['demo']['revision'] ?? null) !== $mode['revision']) {
        unset($_SESSION['checkout_review']);
        $_SESSION['demo'] = [
            'owner' => $userId, 'revision' => $mode['revision'],
            'cart' => [], 'orders' => [],
        ];
    }
}

function demoCartItems(mysqli $conn, ?array $cartIds = null): array
{
    $cart = $_SESSION['demo']['cart'];
    $ids = array_keys($cart);
    if ($cartIds !== null) {
        $ids = array_values(array_intersect($ids, $cartIds));
    }
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT id AS cart_id, id AS product_id, name, size, price, image, category,
                            condition_grade, wear_notes, chest_width, back_length, sleeve_length, waist_width, rise, inseam
                            FROM inventory WHERE id IN ($placeholders) ORDER BY id");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $items = [];
    foreach ($stmt->get_result() as $item) {
        $item['quantity'] = $cart[$item['cart_id']];
        $items[] = $item;
    }
    return $items;
}

function activeCartItems(mysqli $conn, int $userId, array $mode): array
{
    syncDemoSession($userId, $mode);
    return $mode['demo'] ? demoCartItems($conn) : checkoutItems($conn, $userId);
}

function addDemoProduct(mysqli $conn, int $productId): void
{
    $stmt = $conn->prepare('SELECT id FROM inventory WHERE id = ?');
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    if (!$stmt->get_result()->num_rows) {
        throw new CartException('Product unavailable.');
    }
    $cart = &$_SESSION['demo']['cart'];
    $cart[$productId] = 1;
}

function removeDemoCartItems(array $cartIds): void
{
    foreach ($cartIds as $id) {
        unset($_SESSION['demo']['cart'][$id]);
    }
}

function changeCart(mysqli $conn, int $userId, int $revision, string $action, int $id): void
{
    $conn->begin_transaction();
    try {
        $mode = readStoreMode($conn, true);
        syncDemoSession($userId, $mode);
        requireStoreRevision($mode, $revision);
        if ($mode['demo']) {
            if ($action === 'add') {
                addDemoProduct($conn, $id);
            } elseif (isset($_SESSION['demo']['cart'][$id])) {
                removeDemoCartItems([$id]);
            } else {
                throw new CartException('Item not found or already removed.');
            }
        } elseif ($action === 'add') {
            // Serialize adds across tabs, including the first insert for a garment.
            $stmt = $conn->prepare('SELECT id FROM inventory WHERE id = ? FOR UPDATE');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if (!$stmt->get_result()->num_rows) {
                throw new CartException('Product unavailable.');
            }
            $stmt = $conn->prepare('SELECT id FROM cart WHERE user_id = ? AND product_id = ? FOR UPDATE');
            $stmt->bind_param('ii', $userId, $id);
            $stmt->execute();
            if (!$stmt->get_result()->num_rows) {
                $stmt = $conn->prepare('INSERT INTO cart (user_id, product_id) VALUES (?, ?)');
                $stmt->bind_param('ii', $userId, $id);
                $stmt->execute();
            }
        } else {
            $column = $action === 'remove_cart' ? 'id' : 'product_id';
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND $column = ?");
            $stmt->bind_param('ii', $userId, $id);
            $stmt->execute();
            if (!$stmt->affected_rows) {
                throw new CartException('Item not found or already removed.');
            }
        }
        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}
