<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paths.php';
startAccountSession($conn);

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../store.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? 'Customer';
$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    ?: ($_SESSION['order_success_id'] ?? null);

// Fetch latest order for this user
if (!$order_id) {
    $stmtOrder = $conn->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY order_date DESC, id DESC LIMIT 1");
    $stmtOrder->bind_param("i", $user_id);
} else {
    $stmtOrder = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
    $stmtOrder->bind_param("ii", $order_id, $user_id);
}
$stmtOrder->execute();
$orderResult = $stmtOrder->get_result();
$order = $orderResult->fetch_assoc();
$stmtOrder->close();


$cartQuery = $conn->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id=?");
$cartQuery->bind_param("i", $user_id);
$cartQuery->execute();
$cartQuery->bind_result($cartCount);
$cartQuery->fetch();
$cartQuery->close();

if ($order) {
    $order_id = (int) $order['id'];
    $orderItemsQuery = $conn->prepare("SELECT product_name, product_image, size, quantity, price FROM order_items WHERE order_id=? ORDER BY id");
    $orderItemsQuery->bind_param("i", $order_id);
    $orderItemsQuery->execute();
    $orderItems = $orderItemsQuery->get_result()->fetch_all(MYSQLI_ASSOC);
    $orderItemsQuery->close();
} else {
    http_response_code(404);
}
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
</head>
<body>
  <?php require __DIR__ . '/../account/account-header.php'; ?>
  <main class="wrap receipt" id="main" tabindex="-1">
    <?php if ($order): ?>
      <div class="summary">
        <div class="summary-copy">
          <p class="receipt-ref">Order #<?= $order_id ?> &middot; <?= date('M j, Y', strtotime($order['order_date'])) ?></p>
          <h1 class="section-title">Order <span>placed.</span></h1>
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
              <img width="64" height="80" src="<?= htmlspecialchars(storedImageUrl($item['product_image'] ?: 'uploads/default.jpg')) ?>" alt="">
              <div>
                <h3><?= htmlspecialchars($item['product_name']) ?></h3>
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
          </dl>
          <?php if (in_array(strtolower($order['status'] ?? ''), ['pending', 'processing'], true)): ?>
            <p>Estimated delivery in 3–5 business days.</p>
          <?php endif; ?>
        </section>
      </div>
    <?php else: ?>
      <h1 class="section-title">Order unavailable</h1>
      <p>We couldn’t find this order in your account.</p>
    <?php endif; ?>
    <a class="receipt-back" href="../account/userDashboard.php">← Back to dashboard</a>
  </main>
</body>
</html>
