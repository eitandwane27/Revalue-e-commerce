<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../../revalue/orders/demo_orders.php';
require __DIR__ . '/../../revalue/orders/order_workflow.php';

$_SESSION = ['user_id' => 1];
$mode = readStoreMode($db);
syncDemoSession(1, $mode);
$buy = function () use ($db, $mode) {
    addDemoProduct($db, 106);
    $review = createCheckoutReview($db, 1, $mode, null);
    return placeDemoOrder($db, $review, 'Demo address', 'GCash', 100);
};
$ref = $buy();
$order = findDemoOrder($ref);
check(demoOrderStatus($order, 114) === 'Pending', 'pending');
check(demoOrderStatus($order, 115) === 'Delivered', 'delivered');
expectFailure(fn() => receiveDemoOrder($ref, 114), 'delivered');
expectFailure(fn() => receiveDemoOrder('1', 115), 'expired');
$_FILES = ['productImage' => ['error' => 0]];
expectFailure(fn() => receiveDemoOrder($ref, 115), 'upload');
$_FILES = [];
receiveDemoOrder($ref, 115);
receiveDemoOrder($ref, 116);
check(demoOrderStatus(findDemoOrder($ref), 116) === 'Completed' && count($_SESSION['demo']['orders']) === 1, 'received once');
$ana = $_SESSION;
$_SESSION['user_id'] = 2;
check(!findDemoOrder($ref), 'foreign');
$_SESSION = [];
check(!findDemoOrder($ref), 'expired');
$_SESSION = $ana;
for ($i = 0; $i < 10; $i++) {
    $last = $buy();
}
check(!findDemoOrder($ref) && findDemoOrder($last) && count($_SESSION['demo']['orders']) === 10, 'latest ten');
$receive = fn(int $revision) => changeOrderStatus($db, 1, 1, false, 'receive', null, $revision);
expectFailure(fn() => $receive(1), 'reload');
setStoreMode($db, false, 1);
expectFailure(fn() => $receive(1), 'reload');
check($db->query('SELECT status FROM orders WHERE id=1')->fetch_row()[0] === 'Delivered', 'real order unchanged');
check($receive(2) === 'Completed', 'live order received');
echo "Tracking tests passed\n";
