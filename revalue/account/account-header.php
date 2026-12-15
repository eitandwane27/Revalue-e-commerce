  <a href="#main" class="skip-link">Skip to content</a>
  <header class="site-header">
    <div class="wrap site-header__inner">
      <a class="brand" href="../index.php" aria-label="Revalue home">
        <img src="../assets/images/home-logo.webp" width="38" height="38" alt="">
        <span>RE-VALUE.PH</span>
      </a>
      <nav class="desktop-nav" aria-label="Main navigation">
        <a href="../index.php">Home</a>
        <a href="../store.php">Shop</a>
        <a href="../index.php#collection">The archive</a>
      </nav>
      <div class="header-actions">
        <a class="btn btn--secondary account-link" href="../account/userDashboard.php?section=overview">Account</a>
        <a class="btn btn--header" href="../account/userDashboard.php?section=cart">Cart <span class="count"><?= $cartCount ?></span></a>
        <details class="mobile-nav">
          <summary><span class="menu-icon" aria-hidden="true"></span><span class="visually-hidden">Main menu</span></summary>
          <nav class="mobile-nav__panel" aria-label="Main navigation">
            <a href="../index.php">Home</a>
            <a href="../store.php">Shop</a>
            <a href="../index.php#collection">The archive</a>
            <a href="../account/userDashboard.php?section=overview">Account</a>
          </nav>
        </details>
      </div>
    </div>
  </header>
