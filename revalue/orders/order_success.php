<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paths.php';
startAccountSession($conn);
header('Cache-Control: private, no-store');

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../store.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? 'Customer';
require_once __DIR__ . '/demo_orders.php';
try {
    $mode = readStoreMode($conn);
} catch (StoreModeException $error) {
    http_response_code(503);
    exit('Checkout temporarily unavailable');
}
$demo = $mode['demo'];
$cartCount = array_sum(array_column(activeCartItems($conn, $user_id, $mode), 'quantity'));
$order = null;
if ($demo && !isset($_GET['id']) && is_string($_GET['demo_id'] ?? null)) {
    $snapshot = findDemoOrder($_GET['demo_id']);
    if ($snapshot) {
        $order = demoOrderView($snapshot, time());
        $orderItems = $order['items'];
    }
} elseif (!$demo && !isset($_GET['demo_id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id) {
        $stmt = $conn->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');
        $stmt->bind_param('ii', $id, $user_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        if ($order) {
            $items = $conn->prepare('SELECT product_name AS name, product_image AS image, size, quantity, price
                                    FROM order_items WHERE order_id=? ORDER BY id');
            $items->bind_param('i', $id);
            $items->execute();
            $orderItems = $items->get_result()->fetch_all(MYSQLI_ASSOC);
        }
    }
}
if (!$order) {
    http_response_code(404);
}
$order_id = htmlspecialchars((string) ($order['id'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $order ? "Order #$order_id" : "Order unavailable" ?> | Re-Value.PH</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;display=swap">
  <link rel="stylesheet" href="../assets/motion/motion.css">
  <link rel="stylesheet" href="../assets/css/styles.css">
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <link rel="stylesheet" href="../assets/css/order.css">
  <script defer src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
  <script defer src="../assets/js/shop-motion.js"></script>
  <script defer src="../assets/js/user.js"></script>
  <?php require __DIR__ . '/../partials/store-history.php'; ?>
  <link rel="stylesheet" href="../assets/css/links.css">
</head>
<body data-delivery-delay="<?= $order['delivery_delay'] ?? 0 ?>">
  <?php if ($mode['demo'] ?? false): ?>
    <aside class="demo-banner" aria-label="Store notice">Demo only. No payment or shipment.</aside>
  <?php endif; ?>
  <?php require __DIR__ . '/../account/account-header.php'; ?>
  <main class="wrap receipt" id="main" tabindex="-1">
    <?php if ($order): ?>
      <div class="summary">
        <div class="summary-copy">
          <p class="receipt-ref" style="overflow-wrap:anywhere">Order #<?= $order_id ?> &middot; <?= date('M j, Y', strtotime($order['order_date'])) ?></p>
          <h1 class="section-title"><?= $demo ? 'Demo order' : 'Order' ?> <span>placed.</span></h1>
          <?php if ($demo): ?><p>Demo order placed. No payment or shipment will occur.</p><?php endif; ?>
          <p>Thank you, <?= htmlspecialchars($full_name) ?>. You can follow your order in your account.</p>
          <div class="actions">
            <a class="btn btn--primary" href="../account/userDashboard.php?section=orders">My orders</a>
            <a class="btn btn--secondary" href="../store.php">Continue shopping</a>
          </div>
        </div>
        <figure><img src="../assets/images/home-thrift-tops.webp" alt=""></figure>
      </div>
      <div class="receipt-grid">
        <section class="panel">
          <h2 class="section-title">Items ordered</h2>
          <?php foreach ($orderItems as $item): ?>
            <div class="receipt-line">
              <img width="64" height="80" src="<?= htmlspecialchars(storedImageUrl($item['image'] ?: 'uploads/default.jpg')) ?>" alt="">
              <div>
                <h3><?= htmlspecialchars($item['name']) ?></h3>
                <p>Size <?= htmlspecialchars($item['size'] ?: 'N/A') ?> &middot; Qty <?= (int) $item['quantity'] ?></p>
              </div>
              <strong>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></strong>
            </div>
          <?php endforeach; ?>
          <?php if (!$orderItems): ?><p>No items found for this order.</p><?php endif; ?>
          <div class="spread receipt-total">Order total <strong>₱<?= number_format($order['total_amount'], 2) ?></strong></div>
        </section>
        <section class="panel">
          <h2 class="section-title">Delivery</h2>
          <dl>
            <div><dt>Order status</dt><dd><?= htmlspecialchars($order['status'] ?? 'Pending') ?></dd></div>
            <div><dt>Shipping address</dt><dd><?= nl2br(htmlspecialchars($order['shipping_address'] ?? 'Unavailable')) ?></dd></div>
            <div><dt>Payment</dt><dd><?= htmlspecialchars($order['payment_method']) ?></dd></div>
          </dl>
          <?php if ($demo && $order['status'] === 'Pending'): ?>
            <p>Demo delivery takes 15 seconds. Refresh to check the status.</p>
          <?php elseif (!$demo && in_array(strtolower($order['status'] ?? ''), ['pending', 'processing'], true)): ?>
            <p>Estimated delivery in 3–5 business days.</p>
          <?php endif; ?>
        </section>
      </div>
    <?php else: ?>
      <h1 class="section-title"><?= $demo || isset($_GET['demo_id']) ? 'Demo order expired.' : 'Order unavailable' ?></h1>
      <p>We couldn’t find this order in your account.</p>
    <?php endif; ?>
    <a class="receipt-back" href="../account/userDashboard.php">← Back to dashboard</a>
  </main>
</body>
</html>
