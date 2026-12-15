const menu = document.querySelector(".mobile-nav");
document.addEventListener("click", event => {
  if (!menu.contains(event.target)) menu.open = false;
});
document.addEventListener("keydown", event => {
  if (event.key === "Escape" && menu.open) {
    menu.open = false;
    menu.querySelector("summary").focus();
  }
});

const accountToggle = document.querySelector(".account-toggle");
if (accountToggle) {
  accountToggle.hidden = false;
  accountToggle.addEventListener("click", () => {
    accountToggle.setAttribute("aria-expanded", accountToggle.getAttribute("aria-expanded") !== "true");
  });
}

const cart = document.querySelector("#cartForm");
if (cart) {
  const pesos = new Intl.NumberFormat("en-PH", { style: "currency", currency: "PHP" });
  function updateTotal() {
    const selected = [...cart.querySelectorAll("input:checked")];
    const cents = selected.reduce((sum, item) => sum + Number(item.dataset.total), 0);
    cart.querySelector("output").value = pesos.format(cents / 100);
    cart.querySelector('button[name="review_checkout"]').disabled = !selected.length;
  }
  cart.addEventListener("change", updateTotal);
  window.addEventListener("pageshow", updateTotal);
  updateTotal();
}

const dialog = document.querySelector("dialog");
if (dialog) {
  const form = dialog.querySelector("form");
  dialog.querySelector("[data-close]").addEventListener("click", () => dialog.close());
  dialog.addEventListener("close", () => form.reset());

  document.querySelectorAll("[data-receive]").forEach(button => {
    button.addEventListener("click", () => {
      form.elements.order_id.value = button.dataset.receive;
      dialog.querySelector("h2").textContent = "Confirm delivery of order #" + button.dataset.receive.slice(0, 13);
      dialog.showModal();
    });
  });

  if (dialog.id === "editor") {
    const error = form.querySelector("[role=alert]");
    document.querySelectorAll("[data-edit]").forEach(button => {
      button.addEventListener("click", () => {
        const { edit, address } = button.dataset;
        dialog.querySelector("h2").textContent = (address ? "Edit " : "Add ") + edit + " address";
        form.elements.address_type.value = edit;
        form.elements.new_address.value = address;
        error.hidden = true;
        dialog.showModal();
      });
    });

    form.addEventListener("submit", async event => {
      event.preventDefault();
      if (!form.elements.new_address.value.trim()) {
        error.textContent = "Enter a shipping address.";
        error.hidden = false;
        return;
      }
      const submit = event.submitter;
      submit.disabled = true;
      try {
        const response = await fetch(form.action, { method: "POST", body: new FormData(form) });
        const result = await response.json();
        if (result.success) {
          location.replace("?section=addresses");
          return;
        }
        error.textContent = result.message;
      } catch {
        error.textContent = "Couldn’t save your address. Please try again.";
      } finally {
        submit.disabled = false;
      }
      error.hidden = false;
    });
  }
}

const deliveryDelay = Number(document.body.dataset.deliveryDelay);
if (deliveryDelay > 0) {
  const due = performance.timeOrigin + deliveryDelay * 1000;
  function refreshDelivery() {
    if (!document.hidden && !dialog?.open && Date.now() >= due) {
      location.replace(location.origin + location.pathname + location.search);
    }
  }
  window.setTimeout(refreshDelivery, Math.max(0, Math.ceil(due - Date.now())) + 50);
  document.addEventListener("visibilitychange", refreshDelivery);
  window.addEventListener("pageshow", event => { if (!event.persisted) refreshDelivery(); });
  dialog?.addEventListener("close", refreshDelivery);
}
