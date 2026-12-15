<?php
header('Cache-Control: private, no-store');
require_once __DIR__ . '/config/store_mode.php';

function recentHomepageProducts(?array &$mode): ?array
{
    if (!extension_loaded('mysqli')) {
        return null;
    }

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require __DIR__ . '/config/db.php';

        try {
            $mode = readStoreMode($conn);
        } catch (StoreModeException $error) {
            $mode = null;
        }
        $result = $conn->query('SELECT id, name, category, image, price FROM inventory ORDER BY id DESC LIMIT 12');
        $products = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        $conn->close();

        return $products;
    } catch (mysqli_sql_exception) {
        error_log('Revalue: unable to load homepage inventory.');
        return null;
    }
}

function homeEscape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function homepageAssetUrl(string $path): string
{
    $file = __DIR__ . '/' . $path;
    $version = is_file($file) ? hash_file('sha256', $file) : false;

    return homeEscape($version === false ? $path : $path . '?v=' . substr($version, 0, 12));
}

$mode = null;
$recentProducts = recentHomepageProducts($mode);
$isArchivePreview = $recentProducts === null;
$products = $recentProducts ?? [
    ['name' => 'H&M Rap Tee', 'category' => 'Graphic tee', 'image' => 'assets/images/products/H&M Rap tee design.jpg'],
    ['name' => 'Cav Empt', 'category' => 'Graphic tee', 'image' => 'assets/images/products/Cav Empt.jpg'],
    ['name' => 'Nautica', 'category' => 'Logo tee', 'image' => 'assets/images/products/Nautica.jpg'],
    ['name' => 'XLARGE Camou', 'category' => 'Graphic tee', 'image' => 'assets/images/products/Xlarge Camou.jpg'],
    ['name' => 'Kirsh x CareBears', 'category' => 'Graphic tee', 'image' => 'assets/images/products/Kirsh x CareBears.jpg'],
    ['name' => 'Chocolate x Baby Milo', 'category' => 'Graphic tee', 'image' => 'assets/images/products/Chocolate x Baby Milo.jpg'],
];

$navigation = [
    '#new' => 'New drops',
    '#collection' => 'Collections',
    'pages/story.html' => 'Our Story',
];

$lookbook = [
    ['Branded jackets', 'Outerwear', 'home-jackets.webp', 'Model wearing a dark track jacket', 896, 767],
    ["Men's collection", 'Essentials', 'home-essentials.webp', 'Seated model in a white tank and jeans', 960, 747],
    ['Urban vibes', 'Lifestyle', 'home-lifestyle.webp', 'Model in a white long-sleeve streetwear top', 896, 796],
    ['Nike gear', 'Sportswear', 'home-sportswear.webp', 'Model wearing a grey sportswear top', 960, 1088],
    ['Vintage layers', 'Vintage', 'home-vintage.webp', 'Model wearing a white sweatshirt and dark trousers', 768, 1344],
    ['Streetwear', 'Premium', 'home-streetwear.webp', 'Model wearing a black graphic tee', 896, 874],
];

$heroPoster = 'assets/images/lookbook/home-walkway.webp';
?>
<!doctype html>
<html lang="en" data-type="product" data-radius="soft" data-buttons="solid" data-motion="on">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Shop curated pre-loved streetwear, vintage pieces, and modern finds at Revalue.">
  <meta name="theme-color" content="#f8f5ed">
  <meta name="page-type" content="product">
  <meta name="site-kind" content="other">
  <meta property="og:type" content="website">
  <meta property="og:title" content="Revalue | Pre-loved streetwear">
  <meta property="og:description" content="Shop vintage and modern streetwear, handpicked by Revalue.">
  <meta property="og:image" content="<?= homeEscape($heroPoster) ?>">
  <title>Revalue | Pre-loved streetwear</title>
  <link rel="icon" href="assets/images/home-logo.webp">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;display=swap">
  <link rel="stylesheet" href="assets/motion/motion.css">
  <link rel="stylesheet" href="<?= homepageAssetUrl('assets/css/styles.css') ?>">
  <script>document.documentElement.classList.add('m-enter'); setTimeout(() => document.documentElement.classList.add('m-enter-done'), 700);</script>
  <script type="module" src="assets/motion/motion.js"></script>
  <script type="module" src="assets/moments/moments.js"></script>
  <script defer src="<?= homepageAssetUrl('assets/js/carousel.js') ?>"></script>
  <?php require __DIR__ . '/partials/store-history.php'; ?>
  <link rel="stylesheet" href="assets/css/links.css">
</head>
<body id="home">
  <a href="#main" class="skip-link">Skip to content</a>
  <?php if ($mode['demo'] ?? false): ?>
    <?php require __DIR__ . '/partials/demo-banner.php'; ?>
  <?php elseif (!$mode): ?>
    <p class="demo-banner" role="alert">Checkout temporarily unavailable</p>
  <?php endif; ?>
  <header class="site-header">
    <div class="wrap site-header__inner">
      <a class="brand" href="#home" aria-label="Revalue home">
        <img src="assets/images/home-logo.webp" width="38" height="38" alt="">
        <span>RE-VALUE.PH</span>
      </a>
      <nav class="desktop-nav" aria-label="Main navigation">
        <?php foreach ($navigation as $href => $label): ?>
          <a href="<?= homeEscape($href) ?>"><?= homeEscape($label) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="header-actions">
        <a class="btn btn--header" href="store.php">Shop now</a>
        <details class="mobile-nav" data-navigation>
          <summary>
            <span class="menu-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Main menu</span>
          </summary>
          <nav class="mobile-nav__panel" aria-label="Main navigation">
            <a href="#home">Home <span aria-hidden="true">↗</span></a>
            <?php foreach ($navigation as $href => $label): ?>
              <a href="<?= homeEscape($href) ?>"><?= homeEscape($label) ?> <span aria-hidden="true">↗</span></a>
            <?php endforeach; ?>
            <a href="#footer">Contact <span aria-hidden="true">↗</span></a>
          </nav>
        </details>
      </div>
    </div>
  </header>

  <main id="main" tabindex="-1">
    <section class="hero" aria-labelledby="hero-title" data-enter>
      <div class="wrap hero__inner">
        <div class="hero__frame" data-film>
          <div class="hero__media" aria-hidden="true">
            <video id="brand-film" muted loop playsinline preload="none"
                   data-src="assets/videos/home-walkway.mp4"
                   data-mobile-src="assets/videos/home-walkway-mobile.mp4"></video>
            <picture>
              <source media="(max-width: 42.49rem)" srcset="assets/images/lookbook/home-walkway-mobile.webp"
                      width="576" height="664">
              <img src="<?= homeEscape($heroPoster) ?>" alt="" width="1440" height="600" fetchpriority="high">
            </picture>
          </div>
          <div class="hero__copy">
            <p class="hero__badge">Est. 2025</p>
            <h1 id="hero-title" class="hero__title">
              <span>Revalue.</span>
              <span class="hero__accent">Rewear.</span>
              <span>Repeat.</span>
            </h1>
            <p class="hero__description">Curated pre-loved fashion. Redefined for the streets.</p>
            <div class="hero__actions">
              <a class="btn hero__primary" href="store.php">Explore drops</a>
              <a class="btn hero__secondary" href="#collection">View collection</a>
            </div>
          </div>
          <button type="button" class="film-button" data-play-film aria-label="Play background film"
                  aria-controls="brand-film" hidden>
            <img src="assets/icons/bootstrap/play-fill.svg" alt="" width="20" height="20" data-film-play-icon>
            <img src="assets/icons/bootstrap/pause-fill.svg" alt="" width="20" height="20" data-film-pause-icon hidden>
          </button>
          <p class="film-error" data-film-error role="status" hidden>The film is unavailable right now.</p>
        </div>
      </div>
    </section>

    <section id="new" class="drops" aria-labelledby="drops-title">
      <div class="wrap">
        <div class="section-heading">
          <div>
            <p class="section-label">New drops</p>
            <h2 class="section-title" id="drops-title">Fresh finds</h2>
          </div>
          <a class="section-link m-link" href="store.php">Shop all drops <span aria-hidden="true">↗</span></a>
        </div>
        <?php if ($isArchivePreview): ?>
          <p class="drop-note">Live drops are unavailable right now. Browse a few pieces from the archive.</p>
        <?php endif; ?>

        <?php if ($products): ?>
          <div class="product-rail" data-product-rail>
            <ul class="product-rail__track" id="latest-products" tabindex="0" aria-label="Featured streetwear">
            <?php foreach ($products as $product): ?>
              <li class="product-card">
                <div class="product-card__media">
                  <?php if (!empty($product['image'])): ?>
                    <img src="<?= homeEscape($product['image']) ?>" alt="" width="320" height="280"
                         loading="lazy" decoding="async" data-source="Revalue product photography"
                         data-subject="<?= homeEscape($product['name']) ?>">
                  <?php endif; ?>
                  <span class="product-card__missing"<?= !empty($product['image']) ? ' hidden' : '' ?>>Photo unavailable</span>
                </div>
                <div class="product-card__info">
                  <p class="product-card__category"><?= homeEscape($product['category']) ?></p>
                  <h3><a class="piece-link" href="store.php<?= isset($product['id']) ? '?item=' . (int)$product['id'] : '#products' ?>"><?= homeEscape($product['name']) ?><span aria-hidden="true"> ↗</span></a></h3>
                  <?php if (isset($product['price'])): ?>
                    <p class="product-card__price">₱<?= number_format((float) $product['price'], 2) ?></p>
                  <?php endif; ?>
                </div>
              </li>
            <?php endforeach; ?>
            </ul>
            <div class="rail-controls" data-rail-controls hidden>
              <button class="rail-button" type="button" data-rail-direction="-1" aria-label="Previous products" aria-controls="latest-products">←</button>
              <button class="rail-button" type="button" data-rail-direction="1" aria-label="Next products" aria-controls="latest-products">→</button>
            </div>
          </div>
        <?php else: ?>
          <p class="drop-note">No new pieces are listed right now.</p>
        <?php endif; ?>
      </div>
    </section>

    <section id="collection" class="archive" aria-labelledby="archive-title">
      <div class="wrap">
        <div class="section-heading">
          <div>
            <p class="section-label">Collections</p>
            <h2 class="section-title" id="archive-title">The archive</h2>
          </div>
        </div>
        <div class="archive__grid">
          <?php foreach ($lookbook as [$title, $category, $file, $alt, $width, $height]): ?>
            <article class="archive-tile">
              <img src="assets/images/lookbook/<?= homeEscape($file) ?>" alt="<?= homeEscape($alt) ?>"
                   width="<?= $width ?>" height="<?= $height ?>" loading="lazy" decoding="async"
                   data-source="Revalue lookbook" data-subject="<?= homeEscape($title) ?>">
              <div class="archive-tile__label">
                <p><?= homeEscape($category) ?></p>
                <h3><?= homeEscape($title) ?></h3>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="story" id="about" aria-labelledby="story-title">
      <div class="wrap story__inner">
        <div class="story__copy">
          <p class="section-label">Our story</p>
          <h2 class="section-title" id="story-title">Redefining<br><span>street culture</span></h2>
          <p>Revalue started with a love of thrifting and the pieces you’d never find on a regular rack. We handpick, clean, and style what we find so each piece can get worn again.</p>
          <a class="btn btn--secondary" href="pages/story.html">Read our story <span aria-hidden="true">↗</span></a>
        </div>
        <div class="story__photos">
          <figure class="story__photo story__photo--main" data-moment="picture-develops">
            <img src="assets/images/home-thrift-racks.webp" alt="Racks of secondhand clothing at the thrift shop" width="840" height="1120"
                 loading="lazy" decoding="async" data-source="Revalue photography" data-subject="Clothing racks">
          </figure>
          <figure class="story__photo story__photo--detail">
            <img src="assets/images/home-thrift-tops.webp" alt="A stack of thrifted graphic tops" width="640" height="853"
                 loading="lazy" decoding="async" data-source="Revalue photography" data-subject="Thrifted tops">
          </figure>
        </div>
      </div>
    </section>
  </main>

  <footer id="footer" class="site-footer">
    <div class="wrap">
      <div class="site-footer__main">
        <div class="site-footer__brand">
          <a class="site-footer__wordmark" href="#home" aria-label="Revalue home">RE-VALUE.PH</a>
          <p>Vintage and modern streetwear, handpicked since 2025.</p>
        </div>
        <nav aria-labelledby="footer-explore">
          <p class="site-footer__heading" id="footer-explore">Explore</p>
          <ul>
            <li><a class="m-link" href="store.php">Shop all pieces</a></li>
            <li><a class="m-link" href="store.php#shopping-faq">Shopping FAQ</a></li>
            <li><a class="m-link" href="#collection">The archive</a></li>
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
        <p>© <?= date('Y') ?> RE-VALUE.PH</p>
        <p>Film by Gassel Kandathil</p>
        <div>
          <a class="m-link" href="pages/privacy.html">Privacy</a>
          <a class="m-link" href="pages/terms.html">Terms</a>
        </div>
      </div>
    </div>
  </footer>
</body>
</html>
