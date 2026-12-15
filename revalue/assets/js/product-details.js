(() => {
  const dialog = document.querySelector('.piece-view');
  if (!dialog?.showModal) return;
  const body = dialog.querySelector('.piece-content');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const collection = document.getElementById('products');
  const auth = document.getElementById('auth-overlay');
  let trigger;
  let waitingForAuth = false;
  let closing;

  function showPiece(id) {
    if (closing) {
      closing.cancel();
      closing = null;
    }
    const template = document.getElementById('piece-' + id);
    if (template) {
      body.replaceChildren(template.content.cloneNode(true));
      const action = template.closest('li').querySelector('.store-product__action');
      const buy = body.querySelector('.store-product__action');
      buy.disabled = action.disabled;
      if (action.dataset.pending) buy.dataset.pending = 'true';
      buy.textContent = action.textContent;
    }
    if (!dialog.open) dialog.showModal();
    dialog.scrollTop = 0;
  }

  function dismiss() {
    if (!dialog.open || closing) return;
    function finish() {
      closing = null;
      dialog.close();
      const target = trigger || collection;
      trigger = null;
      // History traversal may focus #products after popstate, especially
      // with reduced motion. Return focus after the browser finishes it.
      requestAnimationFrame(() => {
        if (dialog.open || waitingForAuth) return;
        target.focus({preventScroll: true});
        if (target === collection) collection.scrollIntoView({block: 'start', behavior: 'instant'});
      });
    }
    if (reduced.matches || !dialog.animate) return finish();
    closing = dialog.animate(
      [{opacity: 1, transform: 'none'}, {opacity: 0, transform: 'translateY(6px)'}],
      {duration: 120, easing: 'ease-out'}
    );
    closing.onfinish = finish;
  }

  function closePiece() {
    if (history.state?.piecePreview) {
      history.back();
    } else {
      history.replaceState(null, '', dialog.dataset.return);
      dismiss();
    }
  }

  collection.addEventListener('click', event => {
    const link = event.target.closest('.piece-link');
    if (!link || event.defaultPrevented || event.button !== 0 ||
        event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
    event.preventDefault();
    trigger = link;
    history.pushState({piecePreview: true}, '', link.href);
    showPiece(link.closest('[data-product-id]').dataset.productId);
  });
  window.addEventListener('popstate', () => {
    const id = new URL(location.href).searchParams.get('item');
    if (waitingForAuth) {
      waitingForAuth = false;
      closeModal();
    }
    if (id && /^\d+$/.test(id)) {
      trigger = document.getElementById('piece-' + id)?.closest('li').querySelector('.piece-link');
      showPiece(id);
    } else if (dialog.open) {
      dismiss();
    } else if (trigger) {
      trigger.focus({preventScroll: true});
      trigger = null;
    }
  });
  dialog.addEventListener('cancel', event => {
    event.preventDefault();
    closePiece();
  });
  dialog.addEventListener('click', event => {
    if (event.target === dialog || event.target.closest('.piece-close')) {
      event.preventDefault();
      closePiece();
      return;
    }
    const buy = event.target.closest('.store-product__action');
    if (!buy || buy.disabled) return;
    if (buy.hasAttribute('data-sign-in')) {
      waitingForAuth = true;
      dialog.close();
      openModal();
    } else {
      addToCart(Number(buy.closest('[data-product-id]').dataset.productId), buy);
    }
  });
  document.addEventListener('account-closed', () => {
    if (!waitingForAuth) return;
    waitingForAuth = false;
    dialog.showModal();
  });

  // A direct link also has a server-rendered, readable non-modal fallback.
  if (dialog.open) {
    dialog.close();
    if (auth?.dataset.authView) waitingForAuth = true;
    else dialog.showModal();
  }
})();
