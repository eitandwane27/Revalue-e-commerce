<div class="demo-banner" role="note" aria-label="Store notice">
  <strong>
    <?php if (empty($compactDemoBanner)): ?>
    <svg width="20" height="20" viewBox="0 0 20 20" fill="var(--mint)" aria-hidden="true">
      <circle cx="10" cy="10" r="10"/>
      <g fill="var(--mint-ink)">
        <circle cx="10" cy="5.3" r="1.45"/>
        <path d="M7.5 8h3.8v6h1.4v1.5H7.5V14h1.3V9.5H7.5z"/>
      </g>
    </svg>
    <?php endif; ?>
    Demo mode
  </strong>
  <span><?= empty($compactDemoBanner) ? 'Demo only. ' : '' ?>No payment or shipment.</span>
  <button type="button" aria-label="Dismiss demo notice" hidden>
    <svg width="16" height="16" viewBox="0 0 16 16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
      <path d="M3 3l10 10M13 3L3 13"/>
    </svg>
  </button>
</div>
<script>
  (() => {
    const banner = document.querySelector('.demo-banner');
    const close = banner.querySelector('button');
    let key = 'revalue.demoDismissed.v2';
    if (document.body.classList.contains('store-page')) key = 'revalue.storeDemoDismissed.v1';
    if (document.body.classList.contains('dashboard-page')) key = 'revalue.dashboardDemoDismissed.v1';
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const canAnimate = () => !reducedMotion.matches && typeof banner.animate === 'function';

    function syncBanner() {
      try {
        banner.hidden = sessionStorage.getItem(key) === '1';
      } catch {
        // Keep the notice dismissible when browser storage is blocked.
      }
    }
    if (performance.getEntriesByType('navigation')[0]?.type === 'reload') {
      try {
        sessionStorage.removeItem(key);
      } catch {
        // Storage is optional.
      }
    }
    syncBanner();
    window.addEventListener('pageshow', event => {
      if (event.persisted) syncBanner();
    });
    close.hidden = false;
    if (!banner.hidden && canAnimate()) {
      banner.animate([
        { opacity: 0.5, transform: 'translateY(-8px)' },
        { opacity: 1, transform: 'translateY(0)' }
      ], { duration: 300, easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)' });
    }

    close.addEventListener('click', () => {
      try {
        sessionStorage.setItem(key, '1');
      } catch {
        // Dismiss only on this page.
      }
      if (!canAnimate()) {
        banner.hidden = true;
        return;
      }

      close.disabled = true;
      const exit = banner.animate([
        { marginBottom: '0px' },
        { marginBottom: `-${banner.offsetHeight}px`, transform: 'translateY(-100%)', opacity: 0 }
      ], { duration: 240, easing: 'ease-in-out' });
      exit.onfinish = exit.oncancel = () => {
        banner.hidden = true;
        close.disabled = false;
      };
    });
  })();
</script>
