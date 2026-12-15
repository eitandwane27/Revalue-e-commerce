<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../../revalue/config/store_mode.php';

$migration = __DIR__ . '/../../database/migrations/004_store_settings.sql';
$initial = ['demo' => true, 'revision' => 1];
check(readStoreMode($db) === $initial, 'fresh install');
$db->query('DROP TABLE store_settings');
expectFailure(fn() => readStoreMode($db), 'Checkout temporarily unavailable');
importSql($db, $migration);
check(readStoreMode($db) === $initial, 'upgrade');
setStoreMode($db, true, 1);
check(readStoreMode($db) === $initial, 'unchanged');
setStoreMode($db, false, 1);
importSql($db, $migration);
check(readStoreMode($db) === ['demo' => false, 'revision' => 2], 'migration preserves live');
setStoreMode($db, true, 2);
expectFailure(fn() => setStoreMode($db, false, 1), 'reload');
$db->begin_transaction();
$mode = readStoreMode($db, true);
check($mode === ['demo' => true, 'revision' => 3], 'off then on');
expectFailure(fn() => requireStoreRevision($mode, 1), 'reload');
$db->rollback();
foreach (['demo_mode = 2', 'demo_mode = 0, revision = 0'] as $invalid) {
    $db->query("UPDATE store_settings SET $invalid");
    expectFailure(fn() => readStoreMode($db), 'Checkout temporarily unavailable');
}
$db->query('DELETE FROM store_settings');
expectFailure(fn() => readStoreMode($db), 'Checkout temporarily unavailable');
echo "Store mode tests passed\n";
