const navigation = document.querySelector("#navigation");
const menu = document.querySelector("#sidebar-toggle");
const workspace = document.querySelector("#workspace");
const search = document.querySelector("#order-search");
const statusFilter = document.querySelector("#order-status");

function toggleMenu(open) {
  menu.setAttribute("aria-expanded", String(open));
  navigation.classList.toggle("open", open);
}
menu.addEventListener("click", () => toggleMenu(!navigation.classList.contains("open")));
document.addEventListener("click", event => {
  if (!event.target.closest(".sidebar")) toggleMenu(false);
});

function navigate() {
  const items = [...navigation.querySelectorAll("[data-section]:not(.logout-item)")];
  const current = items.find(item => item.dataset.section === location.hash.slice(1)) || items[0];
  for (const item of items) {
    item.classList.toggle("active", item === current);
    if (item === current) item.setAttribute("aria-current", "page");
    else item.removeAttribute("aria-current");
    document.getElementById(item.dataset.section).classList.toggle("active", item === current);
  }
  const title = current.querySelector(".nav-text").textContent;
  document.querySelector("#page-heading").textContent = title;
  document.title = title + " | Revalue admin";
  toggleMenu(false);
  window.scrollTo(0, 0);
}

navigation.addEventListener("click", event => {
  const item = event.target.closest("[data-section]");
  if (!item) return;
  if (item.dataset.section === "logout") return handleLogout();
  history.pushState(null, "", "#" + item.dataset.section);
  navigate();
  workspace.focus({ preventScroll: true });
});
window.addEventListener("hashchange", navigate);
if (new URLSearchParams(location.search).get("success") === "1") {
  history.replaceState(null, "", location.pathname + "#products");
  showProductDeleteToast("Product added", "Your listing is in the store.");
}
navigate();

function decrementPending() {
  const count = document.querySelector(".pending-card .stat-value");
  count.textContent = Math.max(0, Number(count.textContent) - 1);
}

const orders = document.querySelector("#orders tbody");
function filterOrders() {
  const query = search.value.trim().toLowerCase();
  let matches = 0;
  for (const row of orders.rows) {
    const status = row.querySelector(".status-badge")?.textContent.trim();
    if (!status) continue;
    row.hidden = (statusFilter.value && status !== statusFilter.value) ||
      !row.textContent.toLowerCase().includes(query);
    if (!row.hidden) matches++;
  }
  document.querySelector("#no-results").hidden = matches > 0 || !orders.querySelector(".status-badge");
}
search.addEventListener("input", filterOrders);
statusFilter.addEventListener("change", filterOrders);
new MutationObserver(filterOrders).observe(orders, { childList: true, subtree: true });

for (const table of document.querySelectorAll("table")) {
  for (const row of table.tBodies[0].rows) {
    [...row.cells].forEach((cell, index) => cell.dataset.label = table.tHead.rows[0].cells[index].textContent);
  }
}

for (const badge of orders.querySelectorAll(".status-pending")) {
  badge.tabIndex = 0;
  badge.setAttribute("role", "button");
  badge.title = "Mark as delivered";
  badge.addEventListener("keydown", event => {
    if (event.key === "Enter" || event.key === " ") {
      event.preventDefault();
      badge.click();
    }
  });
  new MutationObserver(() => {
    if (!badge.classList.contains("status-pending")) {
      badge.removeAttribute("role");
      badge.removeAttribute("tabindex");
      badge.removeAttribute("title");
    }
  }).observe(badge, { attributes: true, attributeFilter: ["class"] });
}

document.addEventListener("keydown", event => {
  if (event.key === "Tab") {
    const dialog = document.querySelector('#deleteModal.active, #toastContainer.show, #payment-proof-modal[aria-hidden="false"]');
    if (!dialog) return;
    const buttons = dialog.querySelectorAll("button:enabled");
    const first = buttons[0], last = buttons[buttons.length - 1];
    if (!dialog.contains(document.activeElement) || document.activeElement === (event.shiftKey ? first : last)) {
      event.preventDefault();
      (event.shiftKey ? last : first)?.focus();
    }
    return;
  }
  if (event.key !== "Escape") return;
  if (document.querySelector("#deleteModal.active")) closeDeleteModal();
  else if (document.querySelector("#toastContainer.show .toast-btn")) Toast.hide();
  else if (navigation.classList.contains("open")) {
    toggleMenu(false);
    menu.focus();
  }
});

const liveConfirm = document.getElementById("live-confirm");
if (liveConfirm) {
  document.getElementById("enable-live").addEventListener("click", () => liveConfirm.showModal());
  liveConfirm.querySelector('button[type="button"]').addEventListener("click", () => liveConfirm.close());
  window.addEventListener("hashchange", () => liveConfirm.close());
}
