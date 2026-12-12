(() => {
  const panel = document.getElementById("user-chat");
  const launcher = document.getElementById("open-user-chat");
  const log = document.getElementById("user-chat-box");
  const status = document.getElementById("chat-status");
  const form = document.getElementById("user-chat-form");
  const input = form.elements.message;
  const send = form.querySelector("button");
  let lastId = 0;
  let timer, request;
  let sending = false;
  let sendError = "";

  async function refresh() {
    clearTimeout(timer);
    if (panel.hidden || document.hidden) return;
    request?.abort();
    const controller = new AbortController();
    request = controller;
    try {
      const response = await fetch("chat/chat_fetch.php?since=" + lastId, { signal: controller.signal });
      const data = await response.json();
      if (!data.success) throw new Error();
      const atBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 40;
      for (const message of data.messages) {
        if (message.id <= lastId) continue;
        const bubble = document.createElement("p");
        const mine = String(message.sender_id) === panel.dataset.user;
        bubble.className = mine ? "chat-outgoing" : "chat-incoming";
        const author = document.createElement("span");
        author.className = "visually-hidden";
        author.textContent = mine ? "You: " : "Revalue: ";
        bubble.append(author, message.body);
        log.append(bubble);
        lastId = message.id;
      }
      status.textContent = sendError || (lastId ? "" : "Ask us about a piece, its fit or your order.");
      if (atBottom) log.scrollTop = log.scrollHeight;
    } catch {
      if (!controller.signal.aborted) status.textContent = sendError || "Couldn’t load messages. Retrying…";
    } finally {
      if (!controller.signal.aborted) timer = setTimeout(refresh, 3000);
    }
  }

  function pause() {
    clearTimeout(timer);
    request?.abort();
  }

  function close(restoreFocus = true) {
    pause();
    panel.hidden = true;
    launcher.setAttribute("aria-expanded", "false");
    if (restoreFocus) launcher.focus({ preventScroll: true });
  }

  launcher.addEventListener("click", () => {
    hideToast();
    panel.hidden = false;
    launcher.setAttribute("aria-expanded", "true");
    if (!lastId && !sendError) status.textContent = "Loading messages…";
    input.focus({ preventScroll: true });
    refresh();
  });
  document.getElementById("close-user-chat").addEventListener("click", () => close());
  document.addEventListener("keydown", event => {
    if (!panel.hidden && event.key === "Escape") close();
  });
  for (const event of ["pointerdown", "focusin"]) {
    document.addEventListener(event, e => {
      if (!panel.hidden && !panel.contains(e.target) && !launcher.contains(e.target)) close(false);
    });
  }
  document.addEventListener("visibilitychange", () => document.hidden ? pause() : refresh());

  function updateSend() {
    send.disabled = sending || !input.value.trim();
    send.textContent = sending ? "Sending…" : "Send";
  }
  input.addEventListener("input", updateSend);
  form.addEventListener("submit", async event => {
    event.preventDefault();
    if (sending || !input.value.trim()) return;
    sending = true;
    sendError = status.textContent = "";
    input.readOnly = true;
    input.focus();
    updateSend();
    try {
      const response = await fetch("chat/chat_send.php", { method: "POST", body: new FormData(form) });
      const data = await response.json();
      if (!data.success) throw new Error();
      input.value = "";
      log.scrollTop = log.scrollHeight;
      refresh();
    } catch {
      sendError = status.textContent = "Couldn’t send. Your draft is here to try again.";
    } finally {
      input.readOnly = sending = false;
      updateSend();
    }
  });
})();
