<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paths.php';
startAccountSession($conn);
header('Cache-Control: private, no-store');

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../store.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$updateMsg = "";
$orderError = $_SESSION['order_error'] ?? '';
$orderStatusNotice = $_SESSION['order_status_notice'] ?? null;
unset($_SESSION['order_error'], $_SESSION['order_status_notice']);

// Ensure database connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Handle all POST actions in a single block
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Logout ---
    if (isset($_POST['logout'])) {
        requirePostToken();
        session_destroy();
        header("Location: ../store.php");
        exit();
    }

    // --- Clear Addresses ---
    if (isset($_POST['clear_main'])) {
        $stmt = $conn->prepare("UPDATE users SET address='' WHERE id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }
    if (isset($_POST['clear_home'])) {
        $stmt = $conn->prepare("UPDATE users SET address2='' WHERE id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }
    if (isset($_POST['clear_work'])) {
        $stmt = $conn->prepare("UPDATE users SET address3='' WHERE id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // --- Update Personal Details (Old Form) ---
    if (isset($_POST['save_details'])) {
        $full_name = $_POST['Full_name'];
        $email = $_POST['E_mail'];
        $number = $_POST['number'];
        $address = $_POST['address'] ?? '';
        $address2 = $_POST['address2'] ?? '';
        $address3 = $_POST['address3'] ?? '';
        $country = $_POST['country'] ?? '';

        $stmt = $conn->prepare("UPDATE users SET Full_name=?, E_mail=?, number=?, address=?, address2=?, address3=?, country=? WHERE id=?");
        $stmt->bind_param("ssissssi", $full_name, $email, $number, $address, $address2, $address3, $country, $user_id);
        if ($stmt->execute()) {
            $updateMsg = "✅ Details updated successfully!";
        } else {
            $updateMsg = "⚠ Error updating details: " . $stmt->error;
        }
        $stmt->close();
    }

    // --- Update Personal Details (New Form) ---
    if (isset($_POST['fname'])) {
        $fname      = trim($_POST['fname'] ?? '');
        $lname      = trim($_POST['lname'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $number     = trim($_POST['number'] ?? '');
        $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
        $address    = trim($_POST['address'] ?? '');
        $country    = trim($_POST['country'] ?? '');
        $full_name  = trim($fname . " " . $lname);

        if (empty($fname) || empty($lname) || empty($email)) {
            $updateMsg = "⚠ Please fill in all required fields (First Name, Last Name, Email).";
        } else {
            // Check for existing email
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE E_mail=? AND id!=?");
            $checkStmt->bind_param("si", $email, $user_id);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();

            if ($checkResult->num_rows > 0) {
                $updateMsg = "⚠ This email is already taken by another user.";
            } else {
                $stmt = $conn->prepare("
                    UPDATE users SET
                        F_name=?, 
                        L_name=?, 
                        Full_name=?, 
                        E_mail=?, 
                        number=?, 
                        birth_date=?, 
                        address=?, 
                        country=?
                    WHERE id=?
                ");
                $stmt->bind_param(
                    "ssssssssi",
                    $fname,
                    $lname,
                    $full_name,
                    $email,
                    $number,
                    $birth_date,
                    $address,
                    $country,
                    $user_id
                );

                if ($stmt->execute()) {
                    $updateMsg = "Your details have been saved.";
                    // Update session
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;
                    $_SESSION['F_name'] = $fname;
                    $_SESSION['L_name'] = $lname;
                    $_SESSION['number'] = $number;
                    $_SESSION['birth_date'] = $birth_date;
                    $_SESSION['address'] = $address;
                    $_SESSION['country'] = $country;
                } else {
                    $updateMsg = "⚠ Update failed: " . $stmt->error;
                }
                $stmt->close();
            }
            $checkStmt->close();
        }
    }
}

// --- Fetch updated user data ---
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Ensure $user is always an array
if (!$user) {
    $user = [
        "F_name" => "",
        "L_name" => "",
        "Full_name" => "",
        "E_mail" => "",
        "number" => "",
        "birth_date" => "",
        "address" => "",
        "address2" => "",
        "address3" => "",
        "country" => ""
    ];
}

// Registration stores this placeholder until a shipping address is added.
if (strcasecmp(trim($user['address'] ?? ''), 'Not provided') === 0) {
    $user['address'] = '';
}

$sections = [
    'overview' => 'Overview',
    'orders' => 'My orders',
    'cart' => 'My cart',
    'addresses' => 'Address book',
    'personal' => 'Personal details',
];
$section = $_GET['section'] ?? 'overview';
if (!is_string($section) || !isset($sections[$section])) {
    $section = 'overview';
}
$name = trim($user['Full_name'] ?? '') ?: ($_SESSION['full_name'] ?? 'My account');

require_once __DIR__ . '/../orders/demo_orders.php';
try {
    $mode = readStoreMode($conn);
    $cart = array_reverse(activeCartItems($conn, $user_id, $mode));
} catch (StoreModeException $error) {
    $mode = null;
    $cart = [];
    $orderError = $error->getMessage();
}
$cartCount = array_sum(array_column($cart, 'quantity'));

$demo = $mode['demo'] ?? false;
$deliveryDelay = 0;
if ((!$mode || $demo) && in_array($section, ['overview', 'orders'], true)) {
    $history = $demo ? array_reverse($_SESSION['demo']['orders']) : [];
    $stats = ['total_orders' => count($history), 'total_spent' => array_sum(array_column($history, 'total'))];
    $now = time();
    $orders = [];
    foreach ($section === 'overview' ? array_slice($history, 0, 5) : $history as $snapshot) {
        $orders[] = demoOrderView($snapshot, $now);
    }
    $pending = array_filter(array_column($orders, 'delivery_delay'));
    $deliveryDelay = $pending ? min($pending) : 0;
}
if ($mode && !$demo && $section === 'overview') {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total_orders, SUM(total_amount) AS total_spent FROM orders WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
if ($mode && !$demo && ($section === 'overview' || $section === 'orders')) {
    $limit = $section === 'overview' ? ' LIMIT 5' : '';
    $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY order_date DESC, id DESC" . $limit);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Older single-item orders stored each snapshot column as plain text.
function orderSnapshotValues(string $value): array
{
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [$value];
}

function orderBadge(string $status): string
{
    $tone = match (strtolower($status)) {
        'delivered', 'completed' => 'success',
        'cancelled', 'canceled' => 'cancelled',
        'pending' => 'pending',
        default => 'neutral',
    };
    return '<span class="badge ' . $tone . '">' . htmlspecialchars($status) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en" data-type="product" data-radius="soft" data-buttons="solid" data-motion="on">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="description" content="Review your Revalue orders, cart and account details.">
  <meta name="theme-color" content="#f8f5ed">
  <meta name="page-type" content="product">
  <meta name="site-kind" content="other">
  <title><?= $sections[$section] ?> | Revalue account</title>
  <link rel="icon" href="../assets/images/home-logo.webp">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;display=swap">
  <link rel="stylesheet" href="../assets/motion/motion.css">
  <link rel="stylesheet" href="../assets/css/styles.css">
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <script>document.documentElement.classList.add('m-enter'); setTimeout(() => document.documentElement.classList.add('m-enter-done'), 700);</script>
  <script type="module" src="../assets/motion/motion.js"></script>
  <script type="module" src="../assets/moments/moments.js"></script>
  <script defer src="../assets/js/user.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
  <script defer src="../assets/js/shop-motion.js"></script>
  <?php require __DIR__ . '/../partials/store-history.php'; ?>
  <link rel="stylesheet" href="../assets/css/links.css">
</head>
<body class="dashboard-page" data-delivery-delay="<?= $deliveryDelay ?>">
  <?php if ($mode['demo'] ?? false): ?>
    <?php require __DIR__ . '/../partials/demo-banner.php'; ?>
  <?php endif; ?>
  <?php require __DIR__ . '/../account/account-header.php'; ?>

  <div class="wrap dashboard">
    <aside>
      <div class="identity">
        <span class="initial" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
        <strong><?= htmlspecialchars($name) ?></strong>
        <button type="button" class="account-toggle" aria-controls="account-links" aria-expanded="false" hidden>Account</button>
      </div>
      <nav class="account-nav" id="account-links" aria-label="Account">
        <?php foreach ($sections as $key => $label): ?>
          <a href="?section=<?= $key ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <form method="post" class="dashboard-logout">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
          <button type="submit" name="logout" value="1">Log out</button>
        </form>
      </nav>
      <a href="../store.php" class="back"><span aria-hidden="true">←</span> Back to shop</a>
    </aside>

    <main id="main" tabindex="-1">
      <?php if ($section === 'cart'): ?>
        <h1 class="section-title">My cart</h1>
      <?php endif; ?>
      <?php if ($orderError === 'Add a shipping address before checking out.'): ?>
        <p role="alert"><a href="?section=addresses">Add a shipping address</a> before checking out.</p>
      <?php elseif ($orderError !== ''): ?>
        <p role="alert"><?= htmlspecialchars($orderError) ?></p>
      <?php endif; ?>
      <?php if ($section === 'overview'): ?>
        <section class="hero summary" data-enter>
          <div class="summary-copy">
            <h1 class="section-title">My <span>account</span></h1>
            <dl>
              <div><dt><?= $demo ? 'Demo orders' : 'Orders' ?></dt><dd><?= $stats['total_orders'] ?></dd></div>
              <div><dt><?= $demo ? 'Demo total' : 'Total spent' ?></dt><dd>₱<?= number_format($stats['total_spent'] ?? 0, 2) ?></dd></div>
              <div><dt>Last order</dt><dd><?= $orders ? date('M j, Y', strtotime($orders[0]['order_date'])) : 'None yet' ?></dd></div>
            </dl>
          </div>
          <figure data-moment="picture-develops">
            <img src="../assets/images/home-thrift-racks.webp" width="840" height="1120" alt="Clothing racks at Revalue" data-source="client" data-subject="offering">
          </figure>
        </section>
        <section>
          <div class="recent-heading">
            <h2 class="section-title">Recent orders</h2>
            <a href="?section=orders">View all orders <span aria-hidden="true">→</span></a>
          </div>
          <?php if ($orders): ?>
            <table class="panel">
              <thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
              <tbody>
                <?php foreach ($orders as $order):
                    $photo = $demo ? $order['items'][0]['image'] : (orderSnapshotValues($order['product_images'])[0] ?? '');
                ?>
                  <tr>
                    <th scope="row">
                      <a href="?section=orders#order-<?= htmlspecialchars((string) $order['id']) ?>">
                        <?php if ($photo): ?><img src="<?= htmlspecialchars(storedImageUrl($photo)) ?>" width="48" height="48" alt=""><?php endif; ?>
                        #<?= htmlspecialchars($demo ? substr($order['id'], 0, 13) : (string) $order['id']) ?>
                      </a>
                    </th>
                    <td><?= date('M j, Y', strtotime($order['order_date'])) ?></td>
                    <td><?= orderBadge($order['status']) ?></td>
                    <td>₱<?= number_format($order['total_amount'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </section>
      <?php elseif ($section === 'orders'): ?>
        <h1 class="section-title"><?= $demo ? 'My demo orders' : 'My orders' ?></h1>
        <?php if ($demo): ?><p>Demo orders are delivered after 15 seconds. No payment or shipment will occur.</p><?php endif; ?>
        <?php if ($orderStatusNotice !== null): ?>
          <?php if ($orderStatusNotice['success']): ?>
            <p role="status">Order marked as received.</p>
          <?php else: ?>
            <p role="alert"><?= htmlspecialchars($orderStatusNotice['error']) ?></p>
          <?php endif; ?>
        <?php endif; ?>
        <?php foreach ($orders as $row):
            $names = $demo ? array_column($row['items'], 'name') : orderSnapshotValues($row['product_names']);
            $images = $demo ? array_column($row['items'], 'image') : orderSnapshotValues($row['product_images']);
            $sizes = $demo ? array_column($row['items'], 'size') : orderSnapshotValues($row['product_sizes']);
            $prices = $demo ? array_column($row['items'], 'price') : orderSnapshotValues($row['product_prices']);
            $count = max(count($names), count($images), count($sizes), count($prices));
        ?>
          <article class="panel" id="order-<?= htmlspecialchars((string) $row['id']) ?>">
            <div class="spread">
              <h2>
                <?php if ($demo): ?>
                  <a href="../orders/order_success.php?demo_id=<?= rawurlencode($row['id']) ?>">#<?= htmlspecialchars(substr($row['id'], 0, 13)) ?></a>
                <?php else: ?>
                  Order #<?= (int) $row['id'] ?>
                <?php endif; ?>
              </h2>
              <?= orderBadge($row['status']) ?>
            </div>
            <p><?= date('M j, Y · g:i A', strtotime($row['order_date'])) ?> · <?= htmlspecialchars($row['payment_method'] ?? '') ?></p>
            <?php for ($i = 0; $i < $count; $i++): ?>
              <div class="item">
                <?php if (!empty($images[$i])): ?>
                  <img loading="lazy" src="<?= htmlspecialchars(storedImageUrl($images[$i])) ?>" width="72" height="80" alt="">
                <?php endif; ?>
                <div><strong><?= htmlspecialchars($names[$i] ?? 'Item') ?></strong><p>Size <?= htmlspecialchars($sizes[$i] ?? '—') ?><?= $demo ? ' / Qty ' . (int) $row['items'][$i]['quantity'] : '' ?></p></div>
                <strong>₱<?= number_format(($prices[$i] ?? 0) * ($row['items'][$i]['quantity'] ?? 1), 2) ?></strong>
              </div>
            <?php endfor; ?>
            <div class="spread total">
              <strong><?= $demo ? 'Demo total' : 'Total' ?></strong><strong>₱<?= number_format($row['total_amount'], 2) ?></strong>
            </div>
            <?php if ($row['status'] === 'Delivered'): ?>
              <button class="btn btn--primary" data-receive="<?= htmlspecialchars((string) $row['id']) ?>">Mark as received</button>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
        <dialog id="receipt" aria-labelledby="receipt-title">
          <form action="../orders/status.php" method="POST" enctype="multipart/form-data">
            <h2 id="receipt-title">Confirm delivery</h2>
            <input type="hidden" name="action" value="receive">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            <input type="hidden" name="revision" value="<?= $mode['revision'] ?? 0 ?>">
            <input type="hidden" name="order_id">
            <p><?= $demo ? 'Mark this demo order as completed.' : 'Only confirm once you have received your order. You cannot undo this.' ?></p>
            <label>Type RECEIVED to confirm<input name="confirmation" required autocomplete="off"></label>
            <?php if ($mode && !$demo): ?>
            <label>Product photo (optional)<input type="file" name="productImage" accept="image/*" capture="environment"></label>
            <?php endif; ?>
            <div class="actions">
              <button type="button" class="btn btn--secondary" data-close>Cancel</button>
              <button class="btn btn--primary">Confirm delivery</button>
            </div>
          </form>
        </dialog>
      <?php elseif ($section === 'cart'): ?>
        <?php if ($cart): ?>
          <form id="removeCart" method="POST" action="../cart/remove_cart.php">
            <input type="hidden" name="dashboard" value="1">
            <input type="hidden" name="revision" value="<?= $mode['revision'] ?>">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          </form>
          <form class="panel" id="cartForm" method="POST" action="../orders/checkout_review.php">
            <input type="hidden" name="revision" value="<?= $mode['revision'] ?>">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <p>Select items to check out.</p>
            <?php foreach ($cart as $item):
                $total = $item['price'] * $item['quantity'];
            ?>
              <div class="item">
                <label class="selection">
                  <input type="checkbox" name="cart_ids[]" value="<?= (int)$item['cart_id'] ?>" data-total="<?= round($total * 100) ?>">
                  <img src="<?= htmlspecialchars(storedImageUrl($item['image'])) ?>" width="72" height="80" alt="">
                  <span><strong><?= htmlspecialchars($item['name']) ?></strong>
                    <small>Size <?= htmlspecialchars($item['size']) ?> · Qty <?= (int)$item['quantity'] ?><?= $item['quantity'] > 1 ? ' × ₱' . number_format($item['price'], 2) : '' ?></small>
                  </span>
                </label>
                <div>
                  <strong>₱<?= number_format($total, 2) ?></strong>
                  <button class="remove" type="submit" form="removeCart" name="cart_id" value="<?= (int)$item['cart_id'] ?>"><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#trash-2"/></svg>Remove</button>
                </div>
              </div>
            <?php endforeach; ?>
            <div class="spread total"><strong>Selected total</strong><output>₱0.00</output></div>
            <button name="review_checkout" class="btn btn--primary">Review checkout <svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#arrow-right"/></svg></button>
          </form>
        <?php endif; ?>
      <?php elseif ($section === 'addresses'): ?>
        <h1 class="section-title">Address book</h1>
        <?php foreach (['main' => 'address', 'home' => 'address2', 'work' => 'address3'] as $type => $column):
            $address = trim($user[$column] ?? '');
        ?>
          <div class="panel spread">
            <div><h2><?= ucfirst($type) ?></h2><p><?= $address ? htmlspecialchars($address) : 'No address saved' ?></p></div>
            <form method="post" class="actions">
              <?php if ($address): ?>
                <button class="remove" name="clear_<?= $type ?>"><svg class="shop-icon" aria-hidden="true"><use href="../assets/icons/checkout.svg#trash-2"/></svg>Remove</button>
              <?php endif; ?>
              <button type="button" class="btn btn--secondary" data-edit="<?= $type ?>" data-address="<?= htmlspecialchars($address) ?>">
                <?= $address ? 'Edit' : 'Add' ?> address
              </button>
            </form>
          </div>
        <?php endforeach; ?>
        <dialog id="editor" aria-labelledby="editor-title">
          <form method="post" action="editAddress.php">
            <h2 id="editor-title">Edit address</h2>
            <input type="hidden" name="update_address" value="1">
            <input type="hidden" name="address_type">
            <label>Shipping address<textarea name="new_address" rows="4" maxlength="255" required></textarea></label>
            <p role="alert" hidden></p>
            <div class="actions">
              <button type="button" class="btn btn--secondary" data-close>Cancel</button>
              <button class="btn btn--primary">Save address</button>
            </div>
          </form>
        </dialog>
      <?php elseif ($section === 'personal'): ?>
        <h1 class="section-title">Personal details</h1>
        <?php if ($updateMsg !== ''): ?>
          <p role="status"><?= htmlspecialchars($updateMsg) ?></p>
        <?php endif; ?>
        <form class="panel profile" method="POST" action="?section=personal">

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="firstName">First Name <span>*</span></label>
              <input
                type="text"
                id="firstName"
                name="fname"
                class="form-input"
                value="<?php echo htmlspecialchars($user['F_name'] ?? ''); ?>"
                required
                maxlength="255"
              />
            </div>
            <div class="form-group">
              <label class="form-label" for="lastName">Last Name <span>*</span></label>
              <input
                type="text"
                id="lastName"
                name="lname"
                class="form-input"
                value="<?php echo htmlspecialchars($user['L_name'] ?? ''); ?>"
                required
                maxlength="255"
              />
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="email">Email Address <span>*</span></label>
            <input
              type="email"
              id="email"
              name="email"
              class="form-input"
              value="<?php echo htmlspecialchars($user['E_mail'] ?? ''); ?>"
              required
              maxlength="25"
            />
          </div>

          <div class="form-group">
            <label class="form-label" for="phone">Phone Number</label>
            <input
              type="tel"
              id="phone"
              name="number"
              class="form-input"
              value="<?php echo htmlspecialchars($user['number'] ?? ''); ?>"
              pattern="[0-9]*"
              title="Please enter numbers only"
            />
          </div>

          <div class="form-group">
            <label class="form-label" for="birthdate">Birth Date</label>
            <input
              type="date"
              id="birthdate"
              name="birth_date"
              class="form-input"
              value="<?php echo htmlspecialchars($user['birth_date'] ?? ''); ?>"
              max="<?php echo date('Y-m-d'); ?>"
            />
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="address">Address</label>
              <input
                type="text"
                id="address"
                name="address"
                class="form-input"
                value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>"
                maxlength="255"
              />
            </div>
            <div class="form-group">
              <label class="form-label" for="country">Country</label>
              <select id="country" name="country" class="form-input">
                <option value="">Select Country</option>
                <option value="US" <?php if ($user['country']=="US") echo "selected"; ?>>United States</option>
                <option value="CA" <?php if ($user['country']=="CA") echo "selected"; ?>>Canada</option>
                <option value="UK" <?php if ($user['country']=="UK") echo "selected"; ?>>United Kingdom</option>
                <option value="AU" <?php if ($user['country']=="AU") echo "selected"; ?>>Australia</option>
                <option value="DE" <?php if ($user['country']=="DE") echo "selected"; ?>>Germany</option>
                <option value="PH" <?php if (in_array($user['country'], ['PH', 'Philippines'], true)) echo "selected"; ?>>Philippines</option>
                <option value="JP" <?php if ($user['country']=="JP") echo "selected"; ?>>Japan</option>
                <option value="KR" <?php if ($user['country']=="KR") echo "selected"; ?>>South Korea</option>
                <option value="SG" <?php if ($user['country']=="SG") echo "selected"; ?>>Singapore</option>
                <option value="TH" <?php if ($user['country']=="TH") echo "selected"; ?>>Thailand</option>
              </select>
            </div>
          </div>

          <div class="actions">
            <button type="reset" class="btn btn--secondary">Reset</button>
            <button type="submit" class="btn btn--primary">Save changes</button>
          </div>
        </form>
      <?php endif; ?>

      <?php if (($section === 'cart' && !$cart) || (isset($orders) && !$orders)): ?>
        <div class="panel empty">
          <h2><?= $section === 'cart' ? 'Your cart is empty' : 'No orders yet' ?></h2>
          <a class="btn btn--primary" href="../store.php#products">Browse the collection <span aria-hidden="true">→</span></a>
        </div>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
