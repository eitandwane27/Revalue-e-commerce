<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/demo_orders.php';
startAccountSession($conn);
header('Cache-Control: private, no-store');

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

function returnToCart(string $message): void
{
    unset($_SESSION['checkout_review']);
    $_SESSION['order_error'] = $message;
    header('Location: ../account/userDashboard.php?section=cart', true, 303);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$selectedPayment = 'Cash on Delivery';
$shippingAddress = '';

try {
    $mode = readStoreMode($conn);
    syncDemoSession($userId, $mode);
    $demo = $mode['demo'];
    $userAddresses = checkoutAddresses($conn, $userId, $demo);
    if ($isPost && isset($_POST['confirm_order'])) {
        $review = $_SESSION['checkout_review'] ?? null;
        $token = $_POST['checkout_token'] ?? '';
        if (!$review || $review['user_id'] !== $userId || $review['demo'] !== $demo
            || !is_string($token) || !hash_equals($review['token'], $token)) {
            // A second tab may have opened a new review. Preserve its token.
            $_SESSION['order_error'] = 'This checkout review has expired. Review your cart to continue.';
            header('Location: ../account/userDashboard.php?section=cart', true, 303);
            exit;
        }
        requireStoreRevision($mode, $review['revision']);
        $shippingAddress = $_POST['shipping_address'] ?? '';
        $selectedPayment = $_POST['payment_method'] ?? '';
        if (!in_array($shippingAddress, $userAddresses, true)
            || !in_array($selectedPayment, ['Cash on Delivery', 'GCash'], true)) {
            returnToCart('Choose a valid payment method and shipping address.');
        }
        if ($demo) {
            $reference = placeDemoOrder($conn, $review, $shippingAddress, $selectedPayment, time());
            header('Location: order_success.php?demo_id=' . $reference, true, 303);
            exit;
        }

        $payment = $selectedPayment === 'GCash' ? 'Online Payment' : $selectedPayment;
        $upload = $_FILES['gcash_receipt'] ?? null;
        $orderId = placeOrder($conn, $userId, $review['items'], $shippingAddress, $payment, $upload, $review['revision']);
        if ($orderId === null) {
            returnToCart('Your cart changed. Review the available items before placing your order.');
        }
        unset($_SESSION['checkout_review']);
        $_SESSION['order_success_id'] = $orderId;
        header('Location: order_success.php?id=' . $orderId, true, 303);
        exit;
    }

    $revision = filter_var(($isPost ? $_POST : $_GET)['revision'] ?? null, FILTER_VALIDATE_INT);
    requireStoreRevision($mode, $revision ?: 0);
    if (!$userAddresses) {
        returnToCart('Add a shipping address before checking out.');
    }
    if ($demo && $_FILES) {
        returnToCart('File uploads are unavailable in demo mode.');
    }
    $cartIds = null;
    if ($isPost) {
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
            returnToCart('Reload the page and try again.');
        }
        $submittedIds = $_POST['cart_ids'] ?? [];
        if (!is_array($submittedIds) || !$submittedIds) {
            returnToCart('Select at least one item to check out.');
        }
        $cartIds = [];
        foreach ($submittedIds as $submittedId) {
            $id = filter_var($submittedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                returnToCart('Review your cart and select the items again.');
            }
            $cartIds[] = $id;
        }
        $cartIds = array_values(array_unique($cartIds));
    }
    $review = createCheckoutReview($conn, $userId, $mode, $cartIds);
    $token = $review['token'];
    $selectedItems = $review['items'];
} catch (CheckoutException | StoreModeException | InvalidArgumentException $error) {
    returnToCart($error->getMessage());
} catch (Throwable $error) {
    error_log('Checkout failed: ' . $error->getMessage());
    returnToCart('Checkout temporarily unavailable');
}

$grandTotal = checkoutTotal($selectedItems);
?>

<!DOCTYPE html>
<html lang="en" data-type="product">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Review your items, shipping address and payment method at Revalue.">
  <meta name="theme-color" content="#f8f5ed">
  <meta name="page-type" content="product">
  <meta name="site-kind" content="other">
  <meta name="robots" content="noindex">
  <title>Review your order | Revalue</title>
  <link rel="icon" href="../assets/images/home-logo.webp">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;display=swap">
  <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
  <link rel="stylesheet" href="../assets/css/checkout.css?v=<?= filemtime(__DIR__ . '/../assets/css/checkout.css') ?>">
  <?php require __DIR__ . '/../partials/store-history.php'; ?>
  <link rel="stylesheet" href="../assets/css/links.css">
</head>
<body>
<a href="#main" class="skip-link">Skip to checkout</a>
<header class="site-header">
  <div class="wrap review-bar">
    <a class="brand" href="../index.php" aria-label="Revalue home">
      <img src="../assets/images/home-logo.webp" width="44" height="44" alt="">
      <span>RE-VALUE.PH</span>
    </a>
    <a class="back-link" href="../account/userDashboard.php?section=cart"><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#arrow-left"/></svg> Back to cart</a>
  </div>
</header>

<main id="main" class="wrap" tabindex="-1">
  <div class="review-heading">
    <div>
      <p class="section-label">Checkout</p>
      <h1 class="section-title">Review your order</h1>
    </div>
    <ol class="steps" aria-label="Checkout progress">
      <li><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#shopping-cart"/></svg>Cart</li>
      <li aria-current="step"><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#clipboard-check"/></svg>Review</li>
      <li><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#package-check"/></svg>Complete</li>
    </ol>
  </div>
  <div class="review-layout">
    <section aria-labelledby="summary-title">
      <div class="summary-heading">
        <h2 id="summary-title"><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#shopping-bag"/></svg>Order summary</h2>
        <span><?= count($selectedItems) ?> item<?= count($selectedItems) !== 1 ? 's' : '' ?></span>
      </div>
      <ul class="review-items">
        <?php foreach ($selectedItems as $item): ?>
          <li>
            <img src="<?= htmlspecialchars(storedImageUrl($item['image'])) ?>" alt="">
            <div>
              <h3><?= htmlspecialchars($item['name']) ?></h3>
              <p>Size <?= htmlspecialchars($item['size']) ?></p>
              <?php if ($item['condition_grade']): ?>
                <p>Condition · <?= htmlspecialchars($item['condition_grade']) ?></p>
              <?php endif; ?>
              <?php if ($item['wear_notes'] !== null): ?>
                <p>Wear · <?= htmlspecialchars($item['wear_notes']) ?></p>
              <?php endif; ?>
              <?php if ($fit = measuredFit($item)): ?>
                <p>Laid flat · <?= implode(' · ', array_map(fn($label, $value) => "$label $value", array_keys($fit), $fit)) ?></p>
              <?php endif; ?>
            </div>
            <strong>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></strong>
          </li>
        <?php endforeach; ?>
      </ul>
      <dl class="costs">
        <div><dt>Subtotal</dt><dd>₱<?= number_format($grandTotal, 2) ?></dd></div>
        <div><dt>Shipping</dt><dd><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#truck"/></svg>Free</dd></div>
      </dl>
    </section>

    <form method="POST" id="checkout-form" enctype="multipart/form-data">
      <input type="hidden" name="checkout_token" value="<?= htmlspecialchars($token) ?>">
      <fieldset>
        <legend><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#map-pin"/></svg>Shipping address</legend>
        <?php foreach (array_values($userAddresses) as $index => $address): ?>
          <?php if (count($userAddresses) === 1): ?>
            <input type="hidden" name="shipping_address" value="<?= htmlspecialchars($address) ?>">
            <p class="address"><?= htmlspecialchars($address) ?></p>
          <?php else: ?>
            <label class="choice">
              <input type="radio" name="shipping_address" value="<?= htmlspecialchars($address) ?>" <?= $index === 0 ? 'checked' : '' ?> required>
              <span><?= htmlspecialchars($address) ?></span>
            </label>
          <?php endif; ?>
        <?php endforeach; ?>
      </fieldset>
      <fieldset>
        <legend><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#wallet"/></svg>Payment method</legend>
        <label class="choice">
          <input type="radio" name="payment_method" value="Cash on Delivery" <?= $selectedPayment !== 'GCash' ? 'checked' : '' ?>>
          <svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#banknote"/></svg>
          <span>Cash on delivery<small><?= $demo ? 'Simulated delivery only' : 'Pay when your order arrives' ?></small></span>
        </label>
        <label class="choice">
          <input type="radio" name="payment_method" value="GCash" <?= $selectedPayment === 'GCash' ? 'checked' : '' ?>>
          <svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#smartphone"/></svg>
          <span>GCash<small><?= $demo ? 'Simulated payment. No receipt needed.' : 'Scan the QR code and upload your receipt' ?></small></span>
        </label>
      </fieldset>
      <div class="review-total">Total <strong>₱<?= number_format($grandTotal, 2) ?></strong></div>
      <?php if ($demo): ?>
        <p class="demo-note"><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#info"/></svg>Demo only. No payment or shipment.</p>
      <?php endif; ?>
      <button type="submit" name="confirm_order" class="btn btn--primary">
        <?= $demo ? 'Place demo order' : 'Place order' ?> <svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#arrow-right"/></svg>
      </button>
    </form>
  </div>
</main>

<dialog id="confirmation" aria-labelledby="confirmation-title">
  <h2 id="confirmation-title"><?= $demo ? 'Place demo order?' : 'Place order?' ?></h2>
  <p><?= $demo ? 'This demo order won’t be charged or shipped.' : 'Confirm your order for ₱' . number_format($grandTotal, 2) . '.' ?></p>
  <div class="dialog-actions">
    <button type="button" class="btn btn--secondary" data-cancel>Cancel</button>
    <button type="button" class="btn btn--primary" data-confirm>Confirm order</button>
  </div>
</dialog>

<?php if (!$demo): ?>
<dialog id="gcash-overlay" aria-labelledby="gcash-title">
  <h2 id="gcash-title">Pay with GCash</h2>
  <p>Scan the QR code to pay ₱<?= number_format($grandTotal, 2) ?>, then upload a photo or screenshot of your receipt.</p>
  <img src="../uploads/gcash.jpg" alt="GCash payment QR code">
  <label for="gcash_receipt">GCash receipt</label>
  <input type="file" id="gcash_receipt" name="gcash_receipt" accept="image/*" form="checkout-form" aria-describedby="gcash-error">
  <small id="gcash-error" role="alert" hidden>Upload a receipt to continue.</small>
  <div class="dialog-actions">
    <button type="button" class="btn btn--secondary" data-cancel>Cancel</button>
    <button type="button" class="btn btn--primary" data-confirm>Confirm payment</button>
  </div>
</dialog>
<?php endif; ?>

<script>
  const form = document.getElementById('checkout-form');
  const confirmation = document.getElementById('confirmation');
  const gcash = document.getElementById('gcash-overlay');
  const receipt = document.getElementById('gcash_receipt');
  const error = document.getElementById('gcash-error');
  let confirmed = false;

  form.addEventListener('submit', event => {
    if (confirmed) return;
    event.preventDefault();
    if (gcash && form.elements.payment_method.value === 'GCash') {
      error.hidden = true;
      gcash.showModal();
    } else {
      confirmation.showModal();
    }
  });

  receipt?.addEventListener('change', () => { error.hidden = true; });
  document.querySelectorAll('dialog').forEach(dialog => {
    dialog.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-confirm]').addEventListener('click', () => {
      if (dialog === gcash && !receipt.files.length) {
        error.hidden = false;
        receipt.focus();
        return;
      }
      if (receipt && dialog !== gcash) receipt.value = '';
      dialog.close();
      confirmed = true;
      form.requestSubmit(form.elements.confirm_order);
      confirmed = false;
    });
  });
</script>
</body>
</html>
