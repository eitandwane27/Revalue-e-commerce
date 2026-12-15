<script>
  window.addEventListener("pageshow", event => {
    if (!event.persisted) return;
    // Restored reviews may come from a selected-items POST. Never replay it.
    if (location.pathname.endsWith("/orders/checkout_review.php")) {
      location.replace("../account/userDashboard.php?section=cart");
    } else {
      <?php if ($_SERVER['REQUEST_METHOD'] === 'GET'): ?>
      location.reload();
      <?php else: ?>
      location.replace(location.origin + location.pathname + location.search);
      <?php endif; ?>
    }
  });
</script>
