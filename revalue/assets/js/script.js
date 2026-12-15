let authTrigger;

function openModal(register = false) {
  const overlay = document.getElementById("auth-overlay");
  if (!overlay) return;

  authTrigger = document.activeElement;
  overlay.style.display = "grid";
  document.body.style.overflow = "hidden";
  showAuthForm(register);
}

function closeModal() {
  const overlay = document.getElementById("auth-overlay");
  if (overlay?.style.display !== "grid") return;

  overlay.style.display = "none";
  document.body.style.overflow = "";
  authTrigger?.focus();
  document.dispatchEvent(new Event("account-closed"));
}

const confirmModalState = {
  overlay: null,
  titleEl: null,
  messageEl: null,
  confirmBtn: null,
  cancelBtn: null,
  closeBtn: null,
  onConfirm: null,
};

document.addEventListener("DOMContentLoaded", function () {
  const overlay = document.getElementById("confirm-overlay");
  if (!overlay) {
    return;
  }

  confirmModalState.overlay = overlay;
  confirmModalState.titleEl = overlay.querySelector(".confirm-title");
  confirmModalState.messageEl = overlay.querySelector(".confirm-message");
  confirmModalState.confirmBtn = overlay.querySelector(".confirm-confirm");
  confirmModalState.cancelBtn = overlay.querySelector(".confirm-cancel");
  confirmModalState.closeBtn = overlay.querySelector(".confirm-close");

  const closeHandler = () => closeConfirmModal();

  if (confirmModalState.cancelBtn) {
    confirmModalState.cancelBtn.addEventListener("click", closeHandler);
  }

  if (confirmModalState.closeBtn) {
    confirmModalState.closeBtn.addEventListener("click", closeHandler);
  }

  if (confirmModalState.confirmBtn) {
    confirmModalState.confirmBtn.addEventListener("click", () => {
      const handler = confirmModalState.onConfirm;
      closeConfirmModal();
      if (typeof handler === "function") {
        handler();
      }
    });
  }

  overlay.addEventListener("click", function (event) {
    if (event.target === overlay) {
      closeConfirmModal();
    }
  });
});

function openConfirmModal({
  title = "Confirm",
  message = "Are you sure you want to continue?",
  confirmText = "Confirm",
  cancelText = "Cancel",
  onConfirm,
} = {}) {
  if (!confirmModalState.overlay) {
    if (typeof onConfirm === "function") {
      onConfirm();
    }
    return;
  }

  if (confirmModalState.titleEl) {
    confirmModalState.titleEl.textContent = title;
  }
  if (confirmModalState.messageEl) {
    confirmModalState.messageEl.textContent = message;
  }
  if (confirmModalState.confirmBtn) {
    confirmModalState.confirmBtn.textContent = confirmText;
    confirmModalState.confirmBtn.disabled = false;
  }
  if (confirmModalState.cancelBtn) {
    confirmModalState.cancelBtn.textContent = cancelText;
  }

  confirmModalState.onConfirm = onConfirm;

  confirmModalState.overlay.classList.add("show");
  confirmModalState.overlay.setAttribute("aria-hidden", "false");
  document.body.style.overflow = "hidden";

  if (confirmModalState.cancelBtn) {
    confirmModalState.trigger = document.activeElement;
    confirmModalState.cancelBtn.focus();
  }
}

function closeConfirmModal() {
  if (!confirmModalState.overlay) {
    return;
  }

  confirmModalState.overlay.classList.remove("show");
  confirmModalState.overlay.setAttribute("aria-hidden", "true");
  document.body.style.overflow = document.getElementById("cart-overlay")?.style.display === "flex" ? "hidden" : "";
  confirmModalState.onConfirm = null;
  confirmModalState.trigger?.focus();
}

const authOverlay = document.getElementById("auth-overlay");

if (authOverlay) {
  authOverlay.querySelector("#show-register-form").addEventListener("click", (event) => {
    event.preventDefault();
    showAuthForm(true);
  });
  authOverlay.querySelector("#back-to-login").addEventListener("click", (event) => {
    event.preventDefault();
    showAuthForm(false);
  });
  authOverlay.addEventListener("click", (event) => {
    if (event.target === authOverlay) closeModal();
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeModal();
  });

  if (authOverlay.dataset.authView) {
    openModal(authOverlay.dataset.authView === "register");
  }
}

const notice = document.getElementById("toast");
const viewCart = notice.querySelector(".notice-cart");
let noticeTimer;

function scheduleDismissal() {
  clearTimeout(noticeTimer);
  if (!notice.matches(":focus-within") && !(matchMedia("(hover: hover)").matches && notice.matches(":hover"))) {
    noticeTimer = setTimeout(hideToast, 5500);
  }
}

function showToast(type, title, message, cartAction = false) {
  notice.dataset.type = type;
  notice.querySelector(".notice-title").textContent = title;
  notice.querySelector(".notice-message").textContent = message;
  viewCart.hidden = !cartAction;
  notice.classList.add("show");
  scheduleDismissal();
}

function hideToast() {
  clearTimeout(noticeTimer);
  notice.classList.remove("show");
  if (notice.contains(document.activeElement)) {
    const target = [...document.querySelectorAll(".close-cart-btn, #auth-overlay input")]
      .find(el => el.getClientRects().length);
    (target || document.querySelector(".store-cart")).focus({ preventScroll: true });
  }
}

notice.addEventListener("mouseenter", scheduleDismissal);
notice.addEventListener("mouseleave", scheduleDismissal);
notice.addEventListener("focusin", () => clearTimeout(noticeTimer));
notice.addEventListener("focusout", () => queueMicrotask(scheduleDismissal));
notice.querySelector(".notice-close").addEventListener("click", hideToast);
viewCart.addEventListener("click", openCartModal);

// Function to show register form
function showAuthForm(register) {
  const login = authOverlay.querySelector(".first-container:not(#register-form-container)");
  const registration = authOverlay.querySelector("#register-form-container");
  login.style.display = register ? "none" : "flex";
  registration.style.display = register ? "flex" : "none";
  (register ? registration : login).querySelector("input").focus();
}

// Cart Modal Functions
function openCartModal() {
  const cartModal = document.getElementById("cart-overlay");
  if (cartModal) {
    hideToast();
    cartModal.style.display = "flex";
    cartModal.querySelector(".close-cart-btn").focus();
    document.body.style.overflow = "hidden";
    loadCartItems();
  }
}

function closeCartModal() {
  const cartModal = document.getElementById("cart-overlay");

  if (cartModal) {
    cartRequest?.abort();
    cartModal.style.display = "none";
    document.body.style.overflow = "";

    document.querySelector(".store-cart").focus();
  }
}

const revision = Number(document.body.dataset.revision);
function cartParams(fields) {
  return new URLSearchParams({ ...fields, revision, csrf_token: document.body.dataset.csrf });
}

async function cartResponse(response) {
  const data = await response.json();
  if (data.reload || (data.success && data.revision !== revision)) {
    window.location.replace(window.location.href);
    throw new DOMException("Cart changed", "AbortError");
  }
  return data;
}

let cartVersion = 0;
async function updateCartCount() {
  const version = ++cartVersion;
  try {
    const response = await fetch("cart/cart.php?action=get_cart");
    const cart = await cartResponse(response);
    if (!cart.success || version !== cartVersion) return;
    const ids = new Set(cart.items.map(item => String(item.product_id)));
    const badge = document.querySelector(".cart-badge");
    const count = cart.items.reduce((sum, item) => sum + Number(item.quantity), 0);
    if (Number(badge.textContent) !== count) {
      badge.textContent = count;
      if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
        badge.animate([{ scale: "1" }, { scale: "1.16" }, { scale: "1" }], 260);
      }
    }
    document.querySelectorAll("[data-product-id]").forEach(card => {
      const button = card.querySelector(".store-product__action");
      if (button.dataset.pending) return;
      button.disabled = ids.has(card.dataset.productId);
      button.textContent = button.disabled ? "Already in cart" : "Add to cart";
    });
  } catch (error) {
    console.error("Could not refresh cart", error);
  }
}

function setCheckoutEnabled(enabled, isLoading = false) {
  const checkoutBtn = document.querySelector(".btn-checkout");
  if (!checkoutBtn) return;

  checkoutBtn.disabled = !enabled;
  checkoutBtn.querySelector("span").textContent = isLoading ? "Updating cart…" : "Proceed to checkout";
}

let cartRequest;
async function loadCartItems() {
  const cartItems = document.getElementById("cart-items");
  cartRequest?.abort();
  cartRequest = new AbortController();
  setCheckoutEnabled(false, true);
  document.getElementById("cart-total").textContent = "—";
  cartItems.innerHTML = '<div class="cart-loading">Loading cart…</div>';
  try {
    const response = await fetch("cart/get_cart.php", { signal: cartRequest.signal });
    const data = await cartResponse(response);
    if (!data.success) throw new Error();
    displayCartItems(data.items, data.total);
  } catch (error) {
    if (error.name === "AbortError") return;
    cartItems.innerHTML = '<div class="cart-empty">Couldn’t load your cart. <button class="btn btn--secondary" type="button">Try again</button></div>';
    cartItems.querySelector("button").addEventListener("click", loadCartItems);
    setCheckoutEnabled(false);
  }
}

const cartCurrency = new Intl.NumberFormat("en-PH", { style: "currency", currency: "PHP" });

function displayCartItems(items, total) {
  const cartItems = document.getElementById("cart-items");
  const cartTotal = document.getElementById("cart-total");

  if (items.length === 0) {
    cartItems.innerHTML =
      '<div class="cart-empty"><p>Your cart is empty.</p></div>';
    cartTotal.textContent = cartCurrency.format(0);
    setCheckoutEnabled(false);
    return;
  }

  cartItems.replaceChildren();
  for (const item of items) {
    const row = document.createElement("div");
    row.className = "cart-item";
    row.innerHTML = `
      <img class="cart-item-image" alt="">
      <div class="cart-item-details">
        <h3></h3>
        <p class="cart-item-size"></p>
      </div>
      <div class="cart-item-actions">
        <strong></strong>
        <button type="button" class="btn-remove"><svg class="shop-icon" aria-hidden="true"><use href="assets/icons/checkout.svg#trash-2"/></svg>Remove</button>
      </div>`;
    row.querySelector("img").src = item.image;
    row.querySelector("h3").textContent = item.name;
    row.querySelector(".cart-item-size").textContent = "Size: " + item.size;
    row.querySelector("strong").textContent = cartCurrency.format(item.price);
    row.querySelector("button").setAttribute("aria-label", "Remove " + item.name);
    row.querySelector("button").addEventListener("click", () => removeFromCart(item));
    cartItems.append(row);
  }
  cartTotal.textContent = cartCurrency.format(total);
  setCheckoutEnabled(true);
}

function removeFromCart(item) {
  openConfirmModal({
    title: "Remove item",
    message: `Remove ${item.name} from your cart?`,
    confirmText: "Remove",
    cancelText: "Keep item",
    onConfirm: () => executeCartRemoval(item),
  });
}

function executeCartRemoval(item) {
  const cart = document.getElementById("cart-items");
  cart.inert = true;
  document.querySelector(".close-cart-btn").focus();
  setCheckoutEnabled(false, true);
  fetch("cart/remove_cart.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
    },
    body: cartParams({ cart_id: item.cart_id }),
  })
    .then(cartResponse)
    .then((data) => {
      if (data.success) {
        showToast("success", "Removed from cart", item.name);
        loadCartItems();
        updateCartCount();
      } else {
        setCheckoutEnabled(true);
        showToast("error", "Couldn’t remove item", data.message);
      }
    })
    .catch((error) => {
      console.error("Error removing item:", error);
      setCheckoutEnabled(true);
      showToast("error", "Couldn’t remove item", "Check your connection and try again.");
    })
    .finally(() => { cart.inert = false; });
}

function proceedToCheckout() {
  window.location.assign("orders/checkout_review.php?revision=" + revision);
}

// Close cart modal when clicking outside
document.addEventListener("click", function (e) {
  const cartModal = document.getElementById("cart-overlay");
  if (e.target === cartModal) {
    closeCartModal();
  }
});

// Close cart modal with Escape key
document.addEventListener("keydown", function (e) {
  if (e.key === "Tab") {
    const dialog = document.querySelector(".confirm-overlay.show") ||
      [authOverlay, document.getElementById("cart-overlay")].find(el => el?.offsetWidth);
    if (!dialog) return;
    const controls = [...dialog.querySelectorAll("button:enabled, input:enabled, a[href]")]
      .filter(el => el.getClientRects().length && !el.closest("[inert]"));
    const first = controls[0], last = controls.at(-1);
    if (!dialog.contains(document.activeElement) || document.activeElement === (e.shiftKey ? first : last)) {
      e.preventDefault();
      (e.shiftKey ? last : first)?.focus();
    }
  }
  if (e.key === "Escape" && notice.contains(document.activeElement)) {
    hideToast();
    return;
  }
  if (e.key === "Escape") {
    if (confirmModalState.overlay?.classList.contains("show")) {
      closeConfirmModal();
      return;
    }
    const cartModal = document.getElementById("cart-overlay");
    if (cartModal && cartModal.style.display === "flex") {
      closeCartModal();
    }
  }
});

// The preview may open or close while the cart request is in flight.
function addToCart(productId, buttonElement) {
  const selector = '[data-product-id="' + productId + '"]';
  const name = buttonElement.closest(".product-card")?.querySelector(".piece-link").firstChild.textContent
    || buttonElement.closest(".piece-info")?.querySelector("h2").textContent;
  function setState(label, pending, added = false) {
    for (const button of document.querySelectorAll(selector + ' .store-product__action')) {
      button.disabled = pending || added;
      button.textContent = label;
      if (pending) button.dataset.pending = "true";
      else delete button.dataset.pending;
    }
  }
  function finish(success, message) {
    setState(success ? "Already in cart" : "Add to cart", false, success);
    const status = document.querySelector('.piece-view[open] ' + selector + ' [role="status"]');
    if (status) status.textContent = success ? "Added to your cart." : message;
    else if (success) showToast("success", "Added to cart", name, true);
    else showToast("error", "Couldn’t add to cart", message);
    if (success) updateCartCount();
  }
  setState("Adding…", true);
  fetch("cart/cart.php", {
    method: "POST",
    body: cartParams({ product_id: productId }),
  })
    .then(cartResponse)
    .then(data => finish(data.success, data.message))
    .catch(error => {
      if (error.name !== "AbortError") finish(false, "Check your connection and try again.");
    });
}

// Terms and Conditions Functions
function initTermsAndConditions() {
  const termsCheckbox = document.getElementById("terms");
  const registerBtn = document.getElementById("register-btn");
  if (!termsCheckbox || !registerBtn) return;

  const termsError = document.getElementById("terms-error");
  const registerForm = document.querySelector(
    "#register-form-container .auth-form"
  );

  // Enable/disable register button based on terms acceptance
  function toggleRegisterButton() {
    if (termsCheckbox.checked) {
      registerBtn.disabled = false;
      termsError.classList.remove("show");
      termsError.textContent = "";
    } else {
      registerBtn.disabled = true;
    }
  }

  // Validate terms on form submission
  function validateTerms() {
    if (!termsCheckbox.checked) {
      termsError.textContent =
        "You must accept the Terms and Conditions to continue";
      termsError.classList.add("show");
      return false;
    }
    termsError.classList.remove("show");
    return true;
  }

  // Real-time validation
  termsCheckbox.addEventListener("change", toggleRegisterButton);

  // Form submission validation
  registerForm.addEventListener("submit", function (e) {
    if (!validateTerms()) {
      e.preventDefault();

      // Add shake animation to terms checkbox
      termsCheckbox.parentElement.style.animation = "shake 0.5s ease-in-out";
      setTimeout(() => {
        termsCheckbox.parentElement.style.animation = "";
      }, 500);
    }
  });

  // Initialize button state
  toggleRegisterButton();
}

function initTermsLinks() {
  const reader = document.querySelector(".legal-reader");
  if (!reader?.showModal) return;
  const body = reader.querySelector(".reader-body");
  // Keep the account dialog's Escape and Tab handlers out of the reader.
  reader.addEventListener("keydown", event => event.stopPropagation());

  document.querySelectorAll(".terms-link").forEach(link => {
    link.addEventListener("click", async event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      reader.querySelector("#reader-title").textContent = link.textContent;
      body.textContent = "Loading…";
      reader.showModal();
      const controller = new AbortController();
      reader.addEventListener("close", () => controller.abort(), { once: true });
      try {
        const response = await fetch(link.href, { signal: controller.signal });
        if (!response.ok) throw new Error("Document unavailable");
        const doc = new DOMParser().parseFromString(await response.text(), "text/html");
        const article = doc.querySelector("article");
        if (!article) throw new Error("Document missing");
        article.prepend(doc.querySelector(".legal-title p:last-child"));
        body.replaceChildren(article);
        body.scrollTop = 0;
      } catch {
        if (controller.signal.aborted) return;
        const fallback = document.createElement("a");
        fallback.href = link.href;
        fallback.textContent = "Open the full page";
        body.replaceChildren("Could not load this document. ", fallback);
      }
    });
  });
}

// Initialize everything when DOM is loaded
document.addEventListener("DOMContentLoaded", function () {
  initTermsAndConditions();
  initTermsLinks();
});
