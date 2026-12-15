# ReValue Demo Mode Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let multiple visitors check out the same clothing, see a receipt and track their own simulated orders while keeping real inventory, carts and sales intact.

**Architecture:** One admin-controlled database setting selects the store mode for everyone. PHP reads real product information and keeps each demo shopper's cart and orders in their own session. Live checkout retains its existing transaction and payment flow behind a server-side mode check.

**Tech Stack:** Existing PHP, mysqli, MySQL/InnoDB, PHP sessions and vanilla JavaScript on InfinityFree free hosting.

**Spec:** [Choice B decisions](#choice-b-decisions) in this temporary document. Planning only, 12 December 2026. Keep outside the public web directory. Remove when superseded.

## Global Constraints

- Start in demo mode. Only an authenticated administrator can change the global setting. Require explicit confirmation to enable real checkout.
- Demo shopping must leave `inventory`, `cart`, `orders`, `order_items`, sales reports and permanent uploads unchanged.
- Keep existing login requirements and admin product management. Account registration and explicit profile or address edits still persist. This is a checkout demo, not a sandbox for the whole site.
- No cron, worker, paid service, background polling or separate demo database. Never send visitors to a real payment destination in demo.
- No implementation during plan review. Recheck paths when resuming because the workspace is being reorganized.

## Review Focus

1. An open checkout survives two mode changes. Reject the old review even when the mode looks the same again (tasks 1, 3).
2. A demo cart ID matches a real cart ID. Stale removal requests must never delete the real row (task 2).
3. Another shopper signs in on the same browser. Previous receipts and cart contents must be unavailable (tasks 2, 4).
4. A GCash or delivery form submits a file directly. No permanent upload may be created in demo (tasks 3, 4).
5. A visitor sleeps the browser tab or disables JavaScript. Delivery time must still be correct on refresh (task 4).

---

## Choice B decisions

**Admin → Store Settings → Demo Mode** is the proposed switch. It affects all visitors on their next request. Display the current state in the admin header. Customers can dismiss a notice but cannot change modes.

| Experience | Demo ON | Demo OFF |
| --- | --- | --- |
| Cart | Temporary for that login session | Existing saved cart |
| Checkout | Cash on Delivery or simulated GCash | Existing live workflow |
| Successful order | Demo receipt and session history | Real order and order lines |
| Product | Remains available, even to the same shopper | Existing sale removes listing and linked cart rows |
| Tracking | Pending → Delivered after 15 seconds → Completed when shopper confirms | Admin delivers or cancels, shopper confirms receipt |
| Admin reports | Real records only | Real records only |

**Example walkthrough.** Ana and Ben both add the same jacket. Ana checks out the jacket and leaves a shirt in her cart. Her receipt says “Demo order placed. No payment or shipment will occur.” Ben still has the jacket and can check it out. Ana can add it again. After 15 seconds she can confirm receipt. Neither order appears in admin sales.

**Proposed defaults to review before coding**

- Offer a fictional “Demo address” in demo even when the shopper has no saved address. Keep saved addresses selectable. Never save this placeholder to the profile.
- Show only demo orders and clearly labeled demo totals in the shopper dashboard during demo. Restore real history and cart on return to live. Never merge the two.
- Retain the latest 10 demo receipts per session to limit memory. Older links show “Demo order expired.” Logout, session expiry, account changes and mode changes clear demo state. Closing a tab alone may leave the session active.
- Keep admin management of existing real orders available, labeled “Real orders” even during demo. Admin actions on those records are real. Use a customer account to demonstrate shopping.

## Implementation checklist

Paths are relative to the repository root. Use a disposable local database imported from `database/schema.sql`, a test admin, two shoppers and two sample listings. Seed a real cart and a delivered real order for one shopper. Never run destructive checkout tests against the hosted store. Use local PHP CLI tests outside `revalue/` with a small assertion helper that exits nonzero on failure. Test expressions below specify expected behavior for future tests.

- [ ] Before task 1, capture local baseline rows for both shoppers, listing IDs, sales totals and permanent upload names. Use those same fixtures for final comparisons. Confirm tests cannot target production.

### Task 1 — Store setting and server-side guard

**Files** — Create `database/migrations/004_store_settings.sql`, `revalue/config/store_mode.php`, `tests/demo/mode.php`. Update `database/schema.sql`.

**Interfaces** — `readStoreMode(mysqli $conn, bool $lock = false): array` returns `demo: bool` and `revision: int` or throws on unavailable settings. `setStoreMode(mysqli $conn, bool $demo, int $expectedRevision): void` changes the setting only if the revision matches. `requireStoreRevision(array $mode, int $expectedRevision): void` rejects stale requests.

- [ ] Write tests for fresh install, upgrade, migration replay, invalid values, missing row and stale updates. Check `readStoreMode($db) === ['demo' => true, 'revision' => 1]` on first install and revision 3 after OFF then ON. An old revision 1 request must fail.
- [ ] Run `php tests/demo/mode.php` and confirm the missing setting or helper causes failure.
- [ ] Add one InnoDB row in `store_settings` with primary key `id=1`, `demo_mode=1` and `revision=1`. Seed only when absent. Migration replay must preserve an existing live choice. Normalize mysqli values explicitly. Increment revision atomically on each actual change.
- [ ] Implement locked reads with `SELECT ... FOR UPDATE` inside the caller's transaction. Serialize live shopping writes and mode changes on that row. Reject stale requests with a reload message. If configuration cannot be read, block shopping writes and hide payment details. Show “Checkout temporarily unavailable” and log the error privately.
- [ ] Rerun `php tests/demo/mode.php` and expect all cases to pass. Commit just the migration, schema, helper and test as `feat: add versioned store mode`.

### Task 2 — Isolate the shopping cart

**Files** — Create `revalue/cart/demo_cart.php`, `tests/demo/cart.php`. Update `revalue/cart/cart.php`, `revalue/cart/get_cart.php`, `revalue/cart/remove_cart.php`, `revalue/store.php`, `revalue/account/userDashboard.php`, `revalue/assets/js/script.js`. Check `revalue/account/logout.php` and `revalue/config/auth.php` for session cleanup.

**Interfaces** — `syncDemoSession(int $userId, array $mode): void` resets mismatched state. `demoCartItems(mysqli $conn, ?array $cartIds = null): array` returns the same fields as `checkoutItems()`. `addDemoProduct(mysqli $conn, int $productId): void` and `removeDemoCartItems(array $cartIds): void` mutate only the active session.

- [ ] Write tests for two independent sessions, duplicate additions, unknown products, both removal routes, an ID collision with a saved row, account switch and logout. Check `array_column(demoCartItems($db), 'quantity') === [2]` after adding the same item twice, matching current behavior. Capture and compare real cart rows before and after.
- [ ] Run `php tests/demo/cart.php` and confirm the missing demo cart fails.
- [ ] Store owner, revision, cart and orders under `$_SESSION['demo']`. Use product IDs as demo cart IDs, resolve current product details through prepared inventory reads and omit deleted listings. Invalidate checkout tokens on owner or mode change. Leave login and unrelated session keys intact.
- [ ] Route both cart reads, add, remove by product, remove by cart ID, store badges and dashboard selections through the active mode. Preserve both JSON response formats. Replace the dashboard GET removal link with a separate POST form using the button's form attribute to avoid nested forms. Disable GET mutations.
- [ ] In `revalue/assets/js/user.js`, target `button[name="review_checkout"]` instead of the first cart button so selection changes cannot disable Remove.
- [ ] Send revision and CSRF token with every cart mutation. Validate login, token and revision server-side. Use the task 1 transaction guard for live writes. Refresh stale pages before retrying. Never retry a write automatically.
- [ ] Rerun `php tests/demo/cart.php`. Verify drawer, store buttons and dashboard agree in two browsers. Expect unchanged real rows. Commit as `feat: isolate demo shopper carts`.

### Task 3 — Review and place a simulated order

**Files** — Create `revalue/orders/demo_orders.php`, `tests/demo/checkout.php`. Update `revalue/orders/checkout_review.php`, `revalue/orders/checkout.php`, `revalue/assets/js/script.js` and the dashboard cart form in `revalue/account/userDashboard.php`.

**Interfaces** — Use task 2 cart helpers and existing `checkoutTotal(array $items): int`. Add `placeDemoOrder(mysqli $conn, array $review, string $address, string $payment, int $now): string` returning a random `DEMO-` reference. Add a required final `int $expectedRevision` argument to live `placeOrder()`.

- [ ] Write tests for all-items and selected-items checkout, no saved address, COD, simulated GCash, forged upload, changed price, removed listing, duplicate confirmation and stale reviews in both directions. Check `str_starts_with($ref, 'DEMO-')`, exactly one simulated order, the unselected shirt still present and identical before/after database rows and upload listings.
- [ ] Run `php tests/demo/checkout.php` and confirm missing demo placement fails.
- [ ] Bind both checkout entry points to the displayed revision. Store owner, mode, revision, selected item snapshots and the existing single-use token in the review. On confirmation recheck identity, token, revision, address and payment option. Re-read items in stable order and compare prices, sizes and quantities. Reject changed reviews and return to cart.
- [ ] Branch **before** the current GCash upload block. In demo omit the QR image, payee details, receipt field and related JavaScript validation. Show “Simulate GCash payment” and “Place demo order”. Reject unexpected files. Allow the fictional address only in demo. Never call live `placeOrder()` from this branch.
- [ ] Save reference, creation time, selected item snapshots, total, address, payment label and completion flag in session. Limit history to 10. Remove only purchased demo rows, consume the token and redirect with HTTP 303 to `order_success.php?demo_id=DEMO-…`. Keep session locking through confirmation so a second click cannot duplicate the order.
- [ ] For live placement lock and verify the mode row before any permanent receipt move, inventory deletion or insert. Move live receipt processing inside that guarded transaction, passing the validated upload to the live function instead of a previously saved path. Clean up moved files on rollback. Keep existing order snapshots and inventory behavior.
- [ ] Rerun `php tests/demo/checkout.php`. Verify both payment paths and stale forms, including OFF → ON → OFF. Commit as `feat: simulate checkout without recording sales`.

### Task 4 — Receipt, history and order tracking

**Files** — Extend `revalue/orders/demo_orders.php`. Update `revalue/orders/order_success.php`, `revalue/account/userDashboard.php`, `revalue/assets/js/user.js`, `revalue/orders/status.php` and `revalue/orders/order_workflow.php`. Create `tests/demo/tracking.php`. Check the wrappers `revalue/orders/mark_received.php`, `cancel_order.php` and `update_order_status.php` use the same guard.

**Interfaces** — `demoOrderStatus(array $order, int $now): string`, `findDemoOrder(string $reference): ?array`, `receiveDemoOrder(string $reference, int $now): void`. Use Unix seconds from PHP.

- [ ] Write tests with creation time 100. Expect `demoOrderStatus($order, 114) === 'Pending'`, `demoOrderStatus($order, 115) === 'Delivered'` and `'Completed'` after confirmation. Test early confirmation, repeat submission, a foreign reference, an expired session, an eleventh order, forged proof and a real numeric ID in demo.
- [ ] Run `php tests/demo/tracking.php` and confirm missing tracking helpers fail.
- [ ] Resolve demo receipts by exact session reference only. Never cast a demo reference to an integer or fall back to the latest real order. Reject mixed references and stale links across modes. Render escaped snapshots, remaining demo cart count, a demo notice and a link to My Orders. Use session history for dashboard overview, totals and orders.
- [ ] Compute status on each read. Use one timeout for the next delivery deadline on visible receipt and order pages, refreshing status from PHP when due or when returning to a suspended tab. Avoid reloads during an open confirmation. Manual refresh must work without JavaScript.
- [ ] Keep the existing CSRF and typed `RECEIVED` confirmation. Accept only the shopper's own delivered demo reference. Omit proof upload and reject files. Repeated confirmation leaves one completed order. Guard live customer receipt updates with the locked revision check before saving proof. Preserve authorized admin actions on real orders.
- [ ] Rerun `php tests/demo/tracking.php` and verify a backgrounded tab, refresh and logout. Commit as `feat: show session receipts and simulated delivery`.

### Task 5 — Admin switch and customer notices

**Files** — Create `revalue/admin/store_settings.php`, `tests/demo/settings.php`. Update `revalue/admin/admin.php`, `revalue/assets/js/admin.js`, `revalue/assets/css/admin-dashboard.css`, `revalue/index.php`, `revalue/partials/demo-banner.php` and `revalue/store.php`. Review notices on the dashboard, checkout and receipt from tasks 2–4.

**Interfaces** — POST `admin/store_settings.php` with `csrf_token`, `revision`, `demo_mode` (0 or 1) and `confirm_live=1` when disabling demo. Use existing `startAccountSession()`, `requireAdminPage()`, `requirePostToken()` and task 1 helpers.

- [ ] Write request tests for guest, customer, invalid CSRF, GET, missing live confirmation, stale admin tab and valid admin. Assert rejected requests preserve the setting and valid changes persist after signing out.
- [ ] Run `php tests/demo/settings.php` against the local test server and confirm the new route is missing.
- [ ] Add Store Settings to the existing sidebar and section navigation. Show “Demo mode ON” or “Live checkout” in the header. Before disabling, require confirmation of “Real orders will be saved and sold items will disappear from the store.” Provide Cancel. Keep `admin.php` read-only and redirect back to settings after saving.
- [ ] Render the existing homepage banner only in demo. Keep a visible demo label on store, cart, checkout, receipt and order history even if the homepage banner was dismissed. Use “Demo only. No payment or shipment.” Mark mode-dependent pages and responses private and no-store. Recheck on back navigation.
- [ ] Rerun `php tests/demo/settings.php`. Verify one admin can switch globally and two browsers reflect the change on their next request. Commit as `feat: control demo checkout from store settings`.

### Task 6 — Release checks and rollback

**Files** — Create `tests/demo/acceptance.md` with the following checklist and record local results there. Update `README.md` with the migration, switch location and session lifetime.

- [ ] Run all five PHP tests again and lint each changed PHP file with `php -l <file>`. Require successful exits and no syntax errors. Check desktop and mobile widths for clipped notices or blocked controls.
- [ ] Repeat Ana and Ben's walkthrough using separate browser profiles. Verify both can buy the same jacket again, the real data matches the baseline and the admin sees no demo orders. Test both payment choices.
- [ ] On the disposable database only, switch live and verify the previous saved cart returns. Test one real COD order and one live GCash order using a dummy image. Check order lines, listing removal, receipt storage, admin delivery or cancellation and customer confirmation. Restore the fixtures.
- [ ] Submit a checkout while switching modes. The transaction must either finish under the original locked live setting before the switch commits or reject the stale request. A demo review must never become a live order. Remove the test setting temporarily and verify checkout is unavailable.
- [ ] Commit the acceptance checklist and operating notes as `docs: record demo mode verification and recovery`. Review only intended files in each commit. Keep this temporary plan untracked unless requested.

## InfinityFree deployment when approved later

1. Back up the hosted database and deployed PHP/assets. Pause public checkout during the upload so visitors cannot reach mixed versions. Check that migration number 004 is still unused.
2. Apply only the new migration through phpMyAdmin on an existing installation. Verify the single setting is ON. Upload the complete changed application together. Keep tests, backups, SQL and this plan outside the public directory.
3. Sign in as admin and verify the state. With a test shopper, complete a simulated checkout, inspect the receipt, wait 15 seconds, confirm receipt and verify the listing and reports are unchanged. Reopen the site in demo mode. Leave live checkout testing on the local copy.
4. If checks fail, pause checkout again. Restore the prior application only behind maintenance access because the old checkout can sell real items even with the demo setting ON. Keep the additive settings table. Verify the fix before reopening. Switching modes never undoes real sales.

**Ready for review when** the switch, session lifetime, fictional address, history limit and treatment of existing real orders match the store owner's expectations. Implementation and deployment are separate future actions.
