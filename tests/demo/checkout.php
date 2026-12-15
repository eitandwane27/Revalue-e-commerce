<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../../revalue/orders/demo_orders.php';

function snapshot(mysqli $db): array
{
    $data = [scandir(appFilePath('uploads'))];
    foreach (['users', 'inventory', 'cart', 'orders', 'order_items'] as $table) {
        $data[$table] = $db->query("SELECT * FROM $table ORDER BY id")->fetch_all(MYSQLI_ASSOC);
    }
    return $data;
}

$original = snapshot($db);
$_SESSION = ['user_id' => 2];
$mode = readStoreMode($db);
syncDemoSession(2, $mode);
check(checkoutAddresses($db, 2, true) === ['Demo address'], 'no saved address');
check(checkoutAddresses($db, 2, false) === [], 'no placeholder live');
addDemoProduct($db, 107);
addDemoProduct($db, 106);
$review = createCheckoutReview($db, 2, $mode, [106]);
$place = fn() => placeDemoOrder($db, $review, 'Demo address', 'Cash on Delivery', 100);
$_FILES = ['forged' => ['error' => UPLOAD_ERR_OK]];
expectFailure($place, 'upload');
$_FILES = [];
$ref = $place();
check(str_starts_with($ref, 'DEMO-') && count($_SESSION['demo']['orders']) === 1, 'COD');
expectFailure($place, 'expired');
check(array_column(demoCartItems($db), 'product_id') === [107], 'unselected');
addDemoProduct($db, 106);
$all = createCheckoutReview($db, 2, $mode, null);
check(count($all['items']) === 2, 'all items');
$pay = fn() => placeDemoOrder($db, $all, 'Demo address', 'GCash', 110);
$db->query("UPDATE inventory SET condition_grade='Excellent' WHERE id=106");
expectFailure($pay, 'changed');
$db->query('UPDATE inventory SET condition_grade=NULL WHERE id=106');
$db->query('UPDATE inventory SET price=1 WHERE id=106');
expectFailure($pay, 'changed');
$db->query('UPDATE inventory SET price=350 WHERE id=106');
$cash = $pay();
check(!demoCartItems($db) && $_SESSION['demo']['orders'][$cash]['payment'] === 'Simulated GCash', 'GCash');
check(snapshot($db) === $original, 'shopping and uploads unchanged');
addDemoProduct($db, 108);
$deleted = createCheckoutReview($db, 2, $mode, null);
$db->query('DELETE FROM inventory WHERE id=108');
expectFailure(fn() => placeDemoOrder($db, $deleted, 'Demo address', 'GCash', 120), 'changed');
setStoreMode($db, false, 1);
expectFailure(fn() => placeDemoOrder($db, $deleted, 'Demo address', 'GCash', 120), 'reload');
$live = checkoutItems($db, 1);
$db->query('UPDATE cart SET quantity=2 WHERE user_id=1');
expectFailure(fn() => createCheckoutReview($db, 1, readStoreMode($db), null), 'remove');
$db->query('UPDATE cart SET quantity=1 WHERE user_id=1');
$db->query('INSERT INTO cart (user_id, product_id) VALUES (1,107)');
expectFailure(fn() => createCheckoutReview($db, 1, readStoreMode($db), null), 'remove');
expectFailure(fn() => createCheckoutReview($db, 1, readStoreMode($db), [106]), 'remove');
expectFailure(fn() => placeOrder($db, 1, $live, 'Sample', 'Cash on Delivery', null, 2), 'remove');
$db->query('DELETE FROM cart WHERE id<>106 AND user_id=1');
$db->query("UPDATE inventory SET wear_notes='Light wear' WHERE id=107");
check(placeOrder($db, 1, $live, 'Sample', 'Cash on Delivery', null, 2) === null, 'wear changed');
$db->query('UPDATE inventory SET wear_notes=NULL WHERE id=107');
$buy = fn() => placeOrder($db, 1, $live, 'Sample', 'Cash on Delivery', null, 2);
setStoreMode($db, true, 2);
expectFailure($buy, 'reload');
setStoreMode($db, false, 3);
expectFailure($buy, 'reload');
check(checkoutItems($db, 1) === $live, 'stale live cart');
check(placeOrder($db, 1, $live, 'Sample', 'Cash on Delivery', null, 4) > 1, 'live COD');
check(!checkoutItems($db, 1), 'sold item removed');
echo "Checkout tests passed\n";
