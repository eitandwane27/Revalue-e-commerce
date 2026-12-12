<?php
include __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
startAccountSession($conn);

// Keep the shopper's selected filters through account redirects.
$storeQuery = http_build_query(array_intersect_key($_GET, array_flip(['category', 'size', 'price'])));
$storeReturn = 'store.php' . ($storeQuery ? '?' . $storeQuery . '#products' : '');

// ---- Handle Register ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $fullname = trim($_POST['full-name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm-pass'];

    if ($password !== $confirm) {
        $_SESSION['registerError'] = "Passwords do not match!";
        header("Location: " . $storeReturn);
        exit;
    } else {
        // check if email already exists
        $check = $conn->prepare("SELECT * FROM users WHERE E_mail = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $checkResult = $check->get_result();

        if ($checkResult->num_rows > 0) {
            $_SESSION['registerError'] = "This email is already registered!";
            header("Location: " . $storeReturn);
            exit;
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Provide default values for required fields
            $fname = explode(' ', $fullname)[0]; // First name
            $lname = count(explode(' ', $fullname)) > 1 ? implode(' ', array_slice(explode(' ', $fullname), 1)) : ''; // Last name
            $number = '0'; // Default phone number
            $address = 'Not provided'; // Default address
            $country = 'Philippines'; // Default country
            
            $stmt = $conn->prepare("INSERT INTO users (Full_name, E_mail, Pass, F_name, L_name, number, address, country) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $fullname, $email, $hashedPassword, $fname, $lname, $number, $address, $country);

            if ($stmt->execute()) {
                $_SESSION['registerSuccess'] = " Registered successfully!";
                header("Location: " . $storeReturn);
                exit;
            } else {
                $_SESSION['registerError'] = "❌ Error: " . $stmt->error;
                header("Location: " . $storeReturn);
                exit;
            }
        }
    }
}

// ---- Handle Login ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['username']); // form field "username" actually contains email
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE E_mail = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['Pass'])) {
            session_regenerate_id(true);
            $_SESSION = [];
            $_SESSION['user_id']   = $row['id'];
            $_SESSION['password_reset_version'] = (int) $row['password_reset_version'];
            $_SESSION['email']     = $row['E_mail'];
            $_SESSION['full_name'] = $row['Full_name'];
            $_SESSION['F_name']    = $row['F_name'];
            $_SESSION['L_name']    = $row['L_name'];
            $_SESSION['number']    = $row['number'];
            $_SESSION['birth_date']= $row['birth_date'];
            $_SESSION['address']   = $row['address'];
            $_SESSION['country']   = $row['country'];

            $_SESSION['admin_authenticated'] = $row['role'] === 'admin';
            if ($_SESSION['admin_authenticated']) {
                header("Location: admin/admin.php");
                exit;
            } else {
                header("Location: " . $storeReturn);
                exit;
            }
        } else {
           $loginError = "Incorrect password. Please try again.";

        }
    } else {
  $loginError = "User not found!";


    }
}

// ---- Handle Logout ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_destroy();
    header("Location: store.php");
    exit();
}

// Display messages
$registerError = isset($_SESSION['registerError']) ? $_SESSION['registerError'] : '';
$loginError = isset($loginError) ? $loginError : '';
$registerSuccess = isset($_SESSION['registerSuccess']) ? $_SESSION['registerSuccess'] : '';
unset($_SESSION['registerSuccess']);
unset($_SESSION['registerError']);


if (isset($_GET['reset'])) {
    header("Location: store.php");
    exit;
}

function storeEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$filterOptions = [
    'category' => ['Category', [
        '' => 'All',
        'vintage' => 'Vintage',
        'modern' => 'Modern',
        'jackets' => 'Jackets',
        'coats' => 'Coats',
        'pants' => 'Pants',
    ]],
    'size' => ['Size', [
        '' => 'All',
        'XS' => 'XS',
        'S' => 'S',
        'M' => 'M',
        'L' => 'L',
        'XL' => 'XL',
        'XXL' => 'XXL',
    ]],
    'price' => ['Price', [
        '' => 'Any price',
        '0-500' => '₱500 or less',
        '500-1000' => '₱500–1,000',
        '1000-2000' => '₱1,000–2,000',
        '2000+' => 'Over ₱2,000',
    ]],
];
$filters = [];
foreach ($filterOptions as $name => [$label, $options]) {
    $value = $_GET[$name] ?? '';
    $filters[$name] = is_string($value) ? $value : '';
}

$conditions = [];
$filterValues = [];
foreach (['category', 'size'] as $column) {
    $value = $filters[$column];
    if ($value !== '') {
        $conditions[] = $column . ' = ?';
        $filterValues[] = $value;
        $filterOptions[$column][1][$value] ??= $value;
    }
}

$priceCondition = match ($filters['price']) {
    '0-500' => 'price <= 500',
    '500-1000' => 'price BETWEEN 500 AND 1000',
    '1000-2000' => 'price BETWEEN 1000 AND 2000',
    '2000+' => 'price > 2000',
    default => null,
};
if ($priceCondition !== null) {
    $conditions[] = $priceCondition;
} else {
    $filters['price'] = '';
}
$hasFilters = $conditions !== [];

$sql = 'SELECT id, name, image, category, size, price FROM inventory';
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$catalog = $conn->prepare($sql . ' ORDER BY id DESC');
if ($filterValues) {
    $catalog->bind_param(str_repeat('s', count($filterValues)), ...$filterValues);
}
$catalog->execute();
$products = $catalog->get_result();
$catalog->close();
$productCount = $products->num_rows;

$cart_count = 0;
$productsInCart = [];
$signedIn = isset($_SESSION['user_id']);

if ($signedIn) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT product_id, quantity FROM cart WHERE user_id = ?');
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cartItems = $stmt->get_result();
    while ($item = $cartItems->fetch_assoc()) {
        $productsInCart[$item['product_id']] = true;
        $cart_count += (int) $item['quantity'];
    }
    $stmt->close();
}
$conn->close();
?>
<!doctype html>
<html lang="en" data-type="product" data-radius="soft" data-buttons="solid" data-motion="on">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Shop pre-loved streetwear at Revalue. Browse graphic tees, jackets, and pants by category, size, and price.">
  <meta name="theme-color" content="#f8f5ed">
  <meta name="page-type" content="product">
  <meta name="site-kind" content="other">
  <meta property="og:type" content="website">
  <meta property="og:title" content="Shop pre-loved streetwear | Revalue">
  <meta property="og:description" content="Browse Revalue’s collection of pre-loved streetwear.">
  <meta property="og:image" content="assets/images/home-thrift-tops.webp">
  <title>Shop pre-loved streetwear | Revalue</title>
  <link rel="icon" href="assets/images/home-logo.webp">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;display=swap">
  <link rel="stylesheet" href="assets/motion/motion.css">
  <link rel="stylesheet" href="assets/css/styles.css">
  <link rel="stylesheet" href="assets/css/store.css">
  <?php if ($signedIn): ?>
    <link rel="stylesheet" href="assets/css/chat.css">
    <script defer src="assets/js/store-chat.js"></script>
  <?php endif; ?>
  <script>document.documentElement.classList.add('m-enter'); setTimeout(() => document.documentElement.classList.add('m-enter-done'), 700);</script>
  <script type="module" src="assets/motion/motion.js"></script>
  <script type="module" src="assets/moments/moments.js"></script>
  <script defer src="assets/js/carousel.js"></script>
  <script defer src="assets/js/script.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
  <script defer src="assets/js/shop-motion.js"></script>
</head>
<body class="store-page">
  <a href="#main" class="skip-link">Skip to content</a>
  <header class="site-header">
    <div class="wrap site-header__inner">
      <a class="brand" href="index.php" aria-label="Revalue home">
        <img src="assets/images/home-logo.webp" width="38" height="38" alt="">
        <span>RE-VALUE.PH</span>
      </a>
      <nav class="desktop-nav" aria-label="Main navigation">
        <a href="index.php">Home</a>
        <a href="store.php" aria-current="page">Shop</a>
        <a href="index.php#collection">The archive</a>
      </nav>
      <div class="header-actions">
        <?php if ($signedIn): ?>
          <a class="btn btn--secondary store-account" href="account/userDashboard.php">Account</a>
        <?php else: ?>
          <button class="btn btn--secondary store-account" type="button" onclick="openModal()">Sign in</button>
        <?php endif; ?>
        <button class="btn btn--header store-cart" type="button" onclick="<?= $signedIn ? 'openCartModal()' : 'openModal()' ?>">
          Cart <span class="cart-badge"><?= $cart_count ?></span>
        </button>
        <details class="mobile-nav" data-navigation>
          <summary>
            <span class="menu-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Main menu</span>
          </summary>
          <nav class="mobile-nav__panel" aria-label="Main navigation">
            <a href="index.php">Home <span aria-hidden="true">↗</span></a>
            <a href="store.php" aria-current="page">Shop <span aria-hidden="true">↗</span></a>
            <a href="index.php#collection">The archive <span aria-hidden="true">↗</span></a>
            <?php if ($signedIn): ?>
              <a href="account/userDashboard.php">Account <span aria-hidden="true">↗</span></a>
            <?php else: ?>
              <button type="button" onclick="this.closest('details').open = false; openModal()">Sign in</button>
            <?php endif; ?>
          </nav>
        </details>
      </div>
    </div>
  </header>

  <main id="main" tabindex="-1">
    <section class="hero store-hero" aria-labelledby="store-title" data-enter>
      <div class="wrap">
        <div class="store-hero__layout">
          <div class="store-hero__copy">
            <h1 id="store-title" class="section-title">Pre-loved<br><span>streetwear</span></h1>
            <p>Graphic tees, jackets, and pants from the Revalue racks.</p>
            <a class="btn btn--primary" href="#products">Browse the collection <span aria-hidden="true">↓</span></a>
          </div>
          <figure class="store-hero__photo" data-moment="picture-develops">
            <img src="assets/images/home-thrift-tops.webp" width="640" height="853" fetchpriority="high"
                 alt="Graphic tees and collared shirts on wooden hangers" data-source="client" data-subject="offering">
          </figure>
        </div>
      </div>
    </section>

    <section class="store-catalog" id="products" aria-labelledby="catalog-title" tabindex="-1">
      <div class="wrap">
        <div class="section-heading store-catalog__heading">
          <h2 class="section-title" id="catalog-title">The collection</h2>
          <p class="store-catalog__count"><?= $productCount ?> <?= $productCount === 1 ? 'piece' : 'pieces' ?></p>
        </div>
        <form class="store-filters" action="store.php#products" method="get" aria-label="Filter the collection">
          <?php foreach ($filterOptions as $name => [$label, $options]): ?>
            <div class="store-filter">
              <label for="filter-<?= $name ?>"><?= $label ?></label>
              <select id="filter-<?= $name ?>" name="<?= $name ?>">
                <?php foreach ($options as $value => $option): ?>
                  <option value="<?= storeEscape((string) $value) ?>"<?= $filters[$name] === (string) $value ? ' selected' : '' ?>><?= storeEscape($option) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endforeach; ?>
          <div class="store-filter-actions">
            <button class="btn btn--primary" type="submit">Apply filters</button>
            <?php if ($hasFilters): ?>
              <a class="btn btn--secondary" href="store.php#products">Clear filters</a>
            <?php endif; ?>
          </div>
        </form>

        <?php if ($productCount > 0): ?>
          <ul class="store-grid" id="products-grid">
            <?php while ($product = $products->fetch_assoc()): ?>
              <?php $inCart = isset($productsInCart[$product['id']]); ?>
              <li class="product-card" data-product-id="<?= (int) $product['id'] ?>">
                <div class="product-card__media">
                  <?php if ($product['image']): ?>
                    <img src="<?= storeEscape($product['image']) ?>" alt="<?= storeEscape($product['name']) ?>"
                         width="320" height="320" loading="lazy" decoding="async" data-source="client" data-subject="product"
                         onerror="this.hidden = true; this.nextElementSibling.hidden = false">
                  <?php endif; ?>
                  <span class="product-card__missing"<?= $product['image'] ? ' hidden' : '' ?>>Photo unavailable</span>
                </div>
                <div class="product-card__info">
                  <p class="product-card__category"><?= storeEscape($filterOptions['category'][1][$product['category']] ?? $product['category']) ?></p>
                  <h3><?= storeEscape($product['name']) ?></h3>
                  <div class="store-product__details">
                    <p class="product-card__price">₱<?= number_format((float) $product['price'], 2) ?></p>
                    <p class="store-product__size">Size <?= storeEscape($product['size']) ?></p>
                  </div>
                  <button class="btn btn--secondary store-product__action" type="button"
                    onclick="<?= $signedIn ? 'addToCart(' . (int) $product['id'] . ', this)' : 'openModal()' ?>"<?= $inCart ? ' disabled' : '' ?>>
                    <?= $inCart ? 'Already in cart' : ($signedIn ? 'Add to cart' : 'Sign in to add') ?>
                  </button>
                </div>
              </li>
            <?php endwhile; ?>
          </ul>
        <?php else: ?>
          <div class="store-empty">
            <h3><?= $hasFilters ? 'No matching pieces' : 'No pieces listed' ?></h3>
            <p><?= $hasFilters ? 'Try a different category, size, or price.' : 'Check back for the next drop.' ?></p>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <?php if ($signedIn): ?>
  <div class="chat-dock">
    <button class="chat-fab" id="open-user-chat" type="button" aria-label="Open chat" aria-expanded="false" aria-controls="user-chat">
      <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
        <path d="M6 18H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-9l-5 4zM7 9h10M7 13h6"/>
      </svg>
      <span>Chat</span>
    </button>
  </div>
  <?php endif; ?>

  <footer class="site-footer" id="footer">
    <div class="wrap">
      <div class="site-footer__main">
        <div class="site-footer__brand">
          <a class="site-footer__wordmark" href="index.php" aria-label="Revalue home">RE-VALUE.PH</a>
          <p>Pre-loved fashion, handpicked by Revalue.</p>
        </div>
        <nav aria-labelledby="footer-explore">
          <p class="site-footer__heading" id="footer-explore">Explore</p>
          <ul>
            <li><a class="m-link" href="index.php#collection">The archive</a></li>
            <li><a class="m-link" href="pages/story.html">Our story</a></li>
          </ul>
        </nav>
        <nav aria-labelledby="footer-contact">
          <p class="site-footer__heading" id="footer-contact">Get in touch</p>
          <ul>
            <li><a class="m-link" href="https://www.facebook.com/AngelsThrift11">Facebook <span aria-hidden="true">↗</span></a></li>
            <li><a class="m-link" href="https://www.instagram.com/re_value.ph/">Instagram <span aria-hidden="true">↗</span></a></li>
          </ul>
        </nav>
      </div>
      <div class="site-footer__legal">
        <p>© Revalue</p>
        <div>
          <a class="m-link" href="pages/privacy.html">Privacy</a>
          <a class="m-link" href="pages/terms.html">Terms</a>
          <?php if ($signedIn): ?>
            <form method="post"><button type="submit" name="logout">Log out</button></form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </footer>


<?php if (!$signedIn): ?>
<div class="modal-overlay" id="auth-overlay" style="display: none;"
     data-auth-view="<?= $registerError ? 'register' : (($loginError || $registerSuccess) ? 'login' : '') ?>">
  <div class="modal" role="dialog" aria-modal="true" aria-label="Revalue account">
    <button class="store-dialog-close" type="button" onclick="closeModal()" aria-label="Close account dialog">×</button>
    <div class="first-container">
      <div class="form-content">
        <h2 class="h2-modal">Sign in</h2>


        <form class="auth-form" method="post">
          <div class="input-group">
            <label class="input-label" for="username">Email</label>
            <input type="email" id="username" name="username" autocomplete="email" required />
          </div>
          <div class="input-group">
            <label class="input-label" for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required />
          </div>
          <button class="btn-form" type="submit" name="login">Sign In</button>
        </form>

        <div class="forgot-password">
          <a href="account/forgotpass.php" >Forgot your password?</a>
          <div class="register-link">
            <span>New here? </span>
            <button class="auth-switch" type="button" id="show-register-form">Create an account</button>
          </div>
        </div>

 </div>
    </div>

<div class="first-container" id="register-form-container" style="display: none;">
  <div class="form-content">
    
    <h2 class="h2-modal">Create an account</h2>

    <form class="auth-form" method="post">
      <div class="input-group">
        <label class="input-label" for="full-name">Full Name</label>
        <input type="text" id="full-name" name="full-name" maxlength="25" autocomplete="name" required />
      </div>
      <div class="input-group">
        <label class="input-label" for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="25" autocomplete="email" required />
      </div>
      <div class="input-group">
        <label class="input-label" for="register-password">Password</label>
        <input type="password" id="register-password" name="password" autocomplete="new-password" required />
      </div>
      <div class="input-group">
        <label class="input-label" for="confirm-pass">Confirm Password</label>
        <input type="password" id="confirm-pass" name="confirm-pass" autocomplete="new-password" required />
      </div>
      
      <!-- Terms and Conditions Checkbox -->
      <div class="terms-group">
        <label class="terms-label">
          <input type="checkbox" id="terms" name="terms" required />
          <span class="checkmark"></span>
          I agree to the <a href="pages/terms.html" class="terms-link" data-type="terms">Terms and Conditions</a> and <a href="pages/privacy.html" class="terms-link" data-type="privacy">Privacy Policy</a>
        </label>
        <p id="terms-error" class="terms-error" role="alert"></p>
        
      </div>

      <button class="btn-form" type="submit" name="register" id="register-btn">Create Account</button>
    </form>

    <div class="forgot-password">
      <div class="register-link">
        <span>Already have an account? </span>
        <button class="auth-switch" type="button" id="back-to-login">Sign in here</button>
      </div>
    </div>
  </div>
</div>

  </div>  
</div>

<?php endif; ?>

<?php if ($signedIn): ?>
<div class="modal-overlay" id="cart-overlay" style="display: none;">
  <div class="cart-modal" role="dialog" aria-modal="true" aria-labelledby="cart-title">
    <div class="cart-header">
      <h2 id="cart-title">Shopping cart</h2>
      <button class="close-cart-btn" type="button" onclick="closeCartModal()" aria-label="Close cart">×</button>
    </div>
    
    <div class="cart-content">
      <div class="cart-items" id="cart-items">
        <!-- Cart items will be loaded here -->
        <div class="cart-loading">
          <p>Loading cart items...</p>
        </div>
      </div>
      
      <div class="cart-summary">
        <div class="cart-total">
          <span>Total: ₱<span id="cart-total">0</span></span>
        </div>
        <button class="btn-checkout" type="button" onclick="proceedToCheckout()">Proceed to checkout</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div id="confirm-overlay" class="confirm-overlay" aria-hidden="true">
  <div class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="confirm-header">
      <h3 id="confirm-title" class="confirm-title">Confirm action</h3>
      <button type="button" class="confirm-close" aria-label="Close">&times;</button>
    </div>
    <div class="confirm-body">
      <p class="confirm-message">Are you sure you want to continue?</p>
    </div>
    <div class="confirm-actions">
      <button type="button" class="confirm-btn confirm-cancel">Cancel</button>
      <button type="button" class="confirm-btn confirm-confirm">Confirm</button>
    </div>
  </div>
</div>

<div id="toast" class="store-notice">
  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
    <circle cx="12" cy="12" r="10"/>
    <path class="notice-check" d="m7 12 3 3 7-7"/>
    <path class="notice-alert" d="M12 6v8m0 2v2"/>
  </svg>
  <div role="status" aria-atomic="true">
    <strong class="notice-title"></strong>
    <span class="notice-message"></span>
  </div>
  <button type="button" class="notice-cart" hidden>View cart</button>
  <button type="button" class="notice-close" aria-label="Dismiss notification">×</button>
</div>

<?php if ($signedIn): ?>
<div class="store-chat" id="user-chat" role="dialog" aria-labelledby="chat-title" data-user="<?= (int) $_SESSION['user_id'] ?>" hidden>
  <div class="store-chat__header">
    <img src="assets/images/home-logo.webp" width="34" height="34" alt="">
    <strong id="chat-title">Chat with Revalue</strong>
    <button id="close-user-chat" type="button" aria-label="Close chat">×</button>
  </div>
  <div id="user-chat-box" role="log" aria-label="Conversation"></div>
  <p id="chat-status" role="status"></p>
  <form id="user-chat-form">
    <input type="hidden" name="csrf_token" value="<?= storeEscape(csrfToken()) ?>">
    <input type="text" name="message" id="user-chat-input" aria-label="Message" placeholder="Write a message…" autocomplete="off" required>
    <button type="submit" disabled>Send</button>
  </form>
</div>
<?php endif; ?>

<script>
  <?php if ($loginError || $registerError || $registerSuccess): ?>
  document.addEventListener('DOMContentLoaded', () => {
    <?php if ($loginError): ?>
      showToast('error', 'Sign-in failed', <?= json_encode($loginError, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>);
    <?php elseif ($registerError): ?>
      showToast('error', 'Registration failed', <?= json_encode($registerError, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>);
    <?php else: ?>
      showToast('success', 'Account created', <?= json_encode($registerSuccess, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>);
    <?php endif; ?>
  });
  <?php endif; ?>

</script>

</body>
</html>
