# Demo checkout acceptance

Local checks on 13 December 2026 used PHP 8.2.12, MariaDB 10.4.32 and Chromium. No hosted database, payments or shipments were involved.

## Repeat the automated checks

Start a disposable MariaDB instance bound to 127.0.0.1 on port 33948 with a local root account and empty password. Keep this instance isolated and stop it after testing. The CLI tests ignore application database settings, create randomly named databases and drop them at shutdown. The settings test also starts a temporary loopback PHP server. Run from the repository root with mysqli, mbstring, fileinfo and proc_open available.

```sh
php tests/demo/mode.php
php tests/demo/cart.php
php tests/demo/checkout.php
php tests/demo/tracking.php
php tests/demo/settings.php
php tests/demo/listing.php
php tests/demo/catalog.php
```

The catalog test starts a temporary loopback server. Run it in a checkout without a local database override in `revalue/config/db.local.php`. The listing test applies 005 to a temporary legacy table and checks that unknown fields remain null.

## Portfolio regression checks

- Search for H&M in size M. Open the piece, close with Escape or Back, and check the same search, scroll position and keyboard focus. Open the detail URL directly and try signing in.
- Check a legacy listing, a measured top and measured pants. Confirm that changing garment groups requires approval before discarding recorded measurements. A failed edit must keep the existing photo and typed values.
- Add the same item from two tabs. Each shopper can have one copy of the garment. Change the condition after review and verify the customer must review it again before checkout.
- Check the FAQ, menu, footer and account links at phone and desktop sizes, including reduced motion. Use only the disposable database and test images.

## Local results from 15 December 2026

- The seven CLI suites above passed on PHP 8.2.12 and MariaDB 10.4.32. The mode test intentionally reports missing and invalid settings.
- In a disposable copy, checked search and sign-in return, direct links, desktop and mobile product details, disclosure controls, two simultaneous adds, a real test photo upload and measurement confirmation. Closing the preview restored the original card focus and scroll position with motion enabled and disabled.
- No hosted orders, payments or accounts were used. The landing-page design checker still flags layout and catalog conventions, and the original product images can be larger than necessary for the grid.

## Local results from 13 December

- [x] All five tests passed. PHP lint and JavaScript syntax checks passed for changed files. Missing or invalid settings messages in the mode test are intentional.
- [x] Fresh install and upgrade started in demo. Replaying migration 004 preserved live mode. Missing settings blocked checkout and hid payment instructions.
- [x] Tested guest, customer, GET, invalid token, missing confirmation and stale admin submissions. The administrator could cancel, confirm live and restore demo. Both shopper profiles saw the new mode on the next request.
- [x] Checked notices, cart, checkout, receipts and settings at 1366 and 390 CSS pixels. No clipped notices or blocked controls observed.
- [x] Ana and Ben used separate Chromium contexts. Both checked out jacket 131 twice. Ana selected just the jacket and kept shirt 106. Ben had no saved address and used simulated GCash. Ana used COD. Each shopper could only access their own receipt.
- [x] Compared all shopper and admin rows, inventory, cart, orders, order lines, sales total and upload names with the original fixture. Demo left the single real order and total of PHP 100 unchanged. Real cart row 106 continued to reference listing 107 despite the conflicting demo ID.
- [x] Rejected duplicate submissions, forged payment and delivery files, a numeric real order in demo and an expired session reference. Checked the ten-receipt limit. Delivery appeared after 15 seconds in a frozen and resumed tab and on manual refresh without JavaScript. Typed confirmation completed delivery.
- [x] Rejected reviews after both round trips between modes. During a live submission, a concurrent transaction held the settings row, switched to demo and committed. The waiting checkout rejected the old revision and recorded no sale.
- [x] In live mode the saved cart returned. Checked COD and GCash with a dummy JPEG, both order lines, removal of the sold listings and saved payment proof. Admin delivered COD and cancelled GCash. The shopper confirmed the delivered order. Restored the original database rows and upload names.

## Recovery

Back up the database and deployed files before release. Pause checkout while updating the schema and application. Verify demo mode with a customer account before reopening. If checks fail, keep checkout closed while restoring the previous application. Leave the additive settings table in place. Older code can still sell real listings even with demo enabled. Changing modes never reverses a real sale.
