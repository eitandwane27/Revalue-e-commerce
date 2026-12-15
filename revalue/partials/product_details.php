<?php if (!$product): ?>
  <div class="piece-info">
    <h2 id="piece-title">This piece is no longer available</h2>
    <a class="btn btn--primary" href="<?= storeEscape($collectionUrl) ?>">Browse the collection</a>
  </div>
<?php else:
    $id = (int)$product['id'];
    $fit = measuredFit($product);
    $added = isset($productsInCart[$id]);
?>
  <div class="piece-photo">
    <?php if ($product['image']): ?>
      <img src="<?= storeEscape($product['image']) ?>" alt="<?= storeEscape($product['name']) ?>" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
    <?php endif ?>
    <span <?= $product['image'] ? 'hidden' : '' ?>>Photo unavailable</span>
  </div>
  <div class="piece-info" data-product-id="<?= $id ?>">
    <div class="piece-heading">
      <p class="product-card__category"><?= storeEscape(ucfirst($product['category'])) ?></p>
      <h2 id="piece-title"><?= storeEscape($product['name']) ?></h2>
      <p class="piece-price">₱<?= number_format($product['price'], 2) ?></p>
    </div>
    <dl class="piece-facts">
      <div><dt>Tagged size</dt><dd><?= storeEscape($product['size']) ?></dd></div>
      <div><dt>Condition</dt><dd><?= storeEscape($product['condition_grade'] ?: 'Not recorded') ?></dd></div>
      <?php if (!$fit): ?>
        <div><dt>Measurements</dt><dd>Not yet available</dd></div>
      <?php endif ?>
    </dl>
    <?php if ($product['wear_notes'] !== null): ?>
      <p class="piece-wear"><strong>Wear and repairs</strong><?= storeEscape($product['wear_notes']) ?></p>
    <?php endif ?>
    <?php if ($fit): ?>
      <h3>Measured flat</h3>
      <dl class="piece-facts">
        <?php foreach ($fit as $label=>$measurement): ?>
          <div><dt><?= $label ?></dt><dd><?= $measurement ?></dd></div>
        <?php endforeach ?>
      </dl>
    <?php endif ?>
    <?php if (!$fit || !$product['condition_grade']): ?>
      <div class="piece-inquiry">
        <p>Ask about this piece</p>
        <div class="piece-links">
          <a class="piece-contact" href="https://www.instagram.com/re_value.ph/">Instagram <span aria-hidden="true">↗</span></a>
          <a class="piece-contact" href="https://www.facebook.com/AngelsThrift11">Facebook <span aria-hidden="true">↗</span></a>
        </div>
      </div>
    <?php endif ?>
    <div class="piece-buy">
      <button type="button" class="btn btn--primary store-product__action" <?= !$mode || $added ? 'disabled' : '' ?> <?= !$signedIn ? 'data-sign-in' : '' ?>>
        <?= $added ? 'Already in cart' : ($signedIn ? 'Add to cart' : 'Sign in to add') ?>
      </button>
      <p role="status"><?= $mode ? 'One piece available. Your cart doesn’t reserve it.' : 'Checkout temporarily unavailable' ?></p>
    </div>
  </div>
<?php endif ?>
