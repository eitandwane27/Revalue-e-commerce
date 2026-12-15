<?php

class StoreModeException extends RuntimeException {}

function storeUnavailable(Throwable $error): RuntimeException
{
    error_log('Store settings: ' . $error->getMessage());
    return new StoreModeException('Checkout temporarily unavailable');
}

function readStoreMode(mysqli $conn, bool $lock = false): array
{
    try {
        $sql = 'SELECT demo_mode, revision FROM store_settings WHERE id = 1';
        $result = $conn->query($sql . ($lock ? ' FOR UPDATE' : ''));
        if (!$result) {
            throw new RuntimeException($conn->error);
        }
        $row = $result->fetch_assoc();
        $flag = (string) ($row['demo_mode'] ?? '');
        $revision = filter_var($row['revision'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if (!in_array($flag, ['0', '1'], true) || $revision === false) {
            throw new RuntimeException('Missing or invalid store settings row');
        }
        return ['demo' => $flag === '1', 'revision' => $revision];
    } catch (Throwable $error) {
        throw storeUnavailable($error);
    }
}

function requireStoreRevision(array $mode, int $expectedRevision): void
{
    if ($mode['revision'] !== $expectedRevision) {
        throw new StoreModeException('Store mode changed. Please reload the page.');
    }
}

// Owns its transaction. Shopping writes lock the same row in their own transactions.
function setStoreMode(mysqli $conn, bool $demo, int $expectedRevision): void
{
    try {
        if (!$conn->begin_transaction()) {
            throw new RuntimeException($conn->error);
        }
        $mode = readStoreMode($conn, true);
        requireStoreRevision($mode, $expectedRevision);
        if ($mode['demo'] !== $demo) {
            $flag = (int) $demo;
            if (!$conn->query("UPDATE store_settings SET demo_mode = $flag, revision = revision + 1 WHERE id = 1")) {
                throw new RuntimeException($conn->error);
            }
        }
        if (!$conn->commit()) {
            throw new RuntimeException($conn->error);
        }
    } catch (Throwable $error) {
        $conn->rollback();
        if ($error instanceof StoreModeException) {
            throw $error;
        }
        throw storeUnavailable($error);
    }
}
