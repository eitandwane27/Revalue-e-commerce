<?php

require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/store_mode.php';

class OrderStatusException extends RuntimeException
{
}

function saveDeliveryProof(?array $upload): ?string
{
    if ($upload === null || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        throw new OrderStatusException('The delivery photo could not be uploaded.', 422);
    }

    $extension = match ((new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name'])) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => throw new OrderStatusException('Upload a JPEG, PNG, GIF or WebP photo.', 422),
    };
    $directory = 'uploads/proofs';
    if (!is_dir(appFilePath($directory)) && !mkdir(appFilePath($directory), 0755, true) && !is_dir(appFilePath($directory))) {
        throw new RuntimeException('Cannot create the delivery proof directory.');
    }
    $path = $directory . '/delivery_' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($upload['tmp_name'], appFilePath($path))) {
        throw new RuntimeException('Cannot save the delivery proof.');
    }
    return $path;
}

function changeOrderStatus(mysqli $conn, int $orderId, int $userId, bool $admin, string $action, ?array $proofUpload, int $expectedRevision): string
{
    [$from, $to] = match ($action) {
        'deliver' => ['Pending', 'Delivered'],
        'cancel' => ['Pending', 'Cancelled'],
        'receive' => ['Delivered', 'Completed'],
        default => throw new OrderStatusException('Choose a valid order action.', 422),
    };
    $requireOwner = $action === 'receive';
    if (!$requireOwner && !$admin) {
        throw new OrderStatusException('Administrator access required.', 403);
    }

    $proof = null;
    $conn->begin_transaction();
    try {
        if ($requireOwner) {
            $mode = readStoreMode($conn, true);
            requireStoreRevision($mode, $expectedRevision);
            if ($mode['demo']) {
                throw new StoreModeException('Store mode changed. Please reload the page.');
            }
        }
        $select = $conn->prepare('SELECT user_id, status FROM orders WHERE id = ? FOR UPDATE');
        $select->bind_param('i', $orderId);
        $select->execute();
        $order = $select->get_result()->fetch_assoc();
        $select->close();

        if (!$order || ($requireOwner && (int) $order['user_id'] !== $userId)) {
            throw new OrderStatusException('Order not found.', 404);
        }
        if ($order['status'] !== $to) {
            if ($order['status'] !== $from) {
                throw new OrderStatusException('This order can no longer be updated that way.', 409);
            }

            if ($requireOwner) {
                $proof = saveDeliveryProof($proofUpload);
            }
            $update = $conn->prepare('UPDATE orders SET status = ?, proof_of_delivery = COALESCE(?, proof_of_delivery) WHERE id = ?');
            $update->bind_param('ssi', $to, $proof, $orderId);
            $update->execute();
            $update->close();
        }

        $conn->commit();
        return $to;
    } catch (Throwable $error) {
        try {
            $conn->rollback();
        } finally {
            if ($proof !== null) {
                unlink(appFilePath($proof));
            }
        }
        throw $error;
    }
}
