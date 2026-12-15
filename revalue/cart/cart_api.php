<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/demo_cart.php';

function serveCart(string $route): void
{
    require __DIR__ . '/../config/db.php';
    startAccountSession($conn);
    header('Cache-Control: private, no-store');
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $dashboard = $post && $route === 'remove' && isset($_POST['dashboard']);
    $userId = sessionUserId();
    try {
        if (!$userId) {
            throw new CartException('Please log in to use your cart.');
        }
        if (!$post && $route === 'remove') {
            header('Allow: POST');
            http_response_code(405);
            throw new CartException('POST required.');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'GET' &&
            ($route === 'drawer' || ($_GET['action'] ?? '') === 'get_cart')) {
            $mode = readStoreMode($conn);
            $items = array_reverse(activeCartItems($conn, $userId, $mode));
            $response = [
                'success' => true, 'revision' => $mode['revision'], 'count' => count($items),
                'total' => checkoutTotal($items), 'items' => [],
            ];
            foreach ($items as $item) {
                if ($route === 'drawer') {
                    unset($item['product_id']);
                    $item['total'] = $item['price'] * $item['quantity'];
                } else {
                    unset($item['cart_id']);
                }
                $response['items'][] = $item;
            }
        } elseif ($post && $route !== 'drawer') {
            if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
                throw new StoreModeException('Please reload the page.');
            }
            $key = $route === 'remove' ? 'cart_id' : 'product_id';
            $id = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new CartException('Invalid cart item.');
            }
            $action = $route === 'remove' ? 'remove_cart' :
                (($_POST['action'] ?? '') === 'remove' ? 'remove_product' : 'add');
            $revision = filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT);
            changeCart($conn, $userId, $revision ?: 0, $action, $id);
            $response = ['success' => true, 'revision' => $revision,
                'message' => $action === 'add' ? 'Added to cart successfully' : 'Removed from cart successfully'];
        } else {
            throw new CartException('Invalid request.');
        }
    } catch (StoreModeException | CartException $error) {
        $response = ['success' => false, 'message' => $error->getMessage(),
            'reload' => $error instanceof StoreModeException];
    } catch (Throwable $error) {
        error_log($error->getMessage());
        $response = ['success' => false, 'message' => 'Checkout temporarily unavailable'];
    }

    if ($dashboard) {
        if (!$response['success']) {
            $_SESSION['order_error'] = $response['message'];
        }
        header('Location: ../account/userDashboard.php?section=cart', true, 303);
        return;
    }
    header('Content-Type: application/json');
    echo json_encode($response);
}
