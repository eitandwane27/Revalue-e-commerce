# ReValue

ReValue is an online thrift shop in the Philippines for handpicked, pre-loved clothing, from vintage jackets and graphic tees to everyday streetwear. The storefront helps shoppers discover secondhand pieces, while the admin dashboard gives the shop a place to manage listings and orders.

[Browse the storefront](revalue/store.php) · [Read our story](revalue/pages/story.html)

## Try a piece from listing to checkout

1. On a local demo installation, sign in as a shop admin. Choose **Add product**, select a photo, enter a name and price, then add the tagged size and category. Enter the garment's actual measurements in inches. List wear and repairs for Good or Fair pieces.
2. In a separate browser session, search for the name. Combine the search with size, price or category. Open the photo or title to compare measurements, copy the link or check wear before signing in. The shopping FAQ explains how to measure.
3. Sign in as a customer, add the piece and check out with **Demo address**. Repeat adds keep one garment per listing. Compare the fit and condition on the review screen. If staff changed the piece after review, review the cart again.
4. Follow the simulated order through delivery. Check the admin inventory to see that the piece remains available. In live mode the first completed checkout removes the listing from other carts.

**Existing installations** need [migration 005](database/migrations/005_listing_details.sql) after 004 before uploading this version. New installs use [schema.sql](database/schema.sql) directly. Existing listings start with unknown details. For a disposable local demo only, [listing_fixture.sql](tests/demo/listing_fixture.sql) adds fictional measurements and condition to two sample items. Keep this fixture away from live inventory.

## Demo checkout

New installations start in demo mode. Back up the database and site, pause checkout, apply outstanding migrations in order through 005, then deploy the updated application together. Check the mode before reopening. Keep SQL and tests outside the web root.

In **Admin → Store Settings → Demo Mode**, confirm the warning to enable live sales. The switch applies to everyone on their next request. Reload open shopping pages after changing modes. When settings are unavailable, checkout is blocked.

- In demo, use a customer account and a saved address or **Demo address**. Cash on delivery and GCash are simulated. No payment, upload, shipment or sale occurs. Orders show Delivered after 15 seconds. Type **RECEIVED** to complete one.
- Each login session keeps its own demo cart and latest 10 receipts. Logout, session expiry, account changes and mode changes clear them. Closing a tab may leave the session active. Live carts and history return in live mode.
- Registration, profile edits, product management and admin actions on real orders still persist in demo.

See [local checks and recovery](tests/demo/acceptance.md) before release.

## For shoppers (live mode)

- **Browse the collection** and filter items by category, size, or price.
- **Shop with a cart** and choose which items to check out using a saved shipping address.
- **Pay by cash on delivery or GCash.** For GCash, scan the checkout QR code and upload a receipt. Shop staff verify payment manually.
- **Manage your account** by saving shipping addresses. You can also request a password reset where email delivery is configured.
- **Track your orders** from the customer dashboard and confirm when a delivery arrives. You can include a photo of the item you received.

## For shop administrators

- **Manage product listings** by adding, editing, and removing items. In live mode, sold pieces are automatically removed from the storefront when an order is placed.
- **Manage orders** by searching and filtering the order list, reviewing uploaded GCash receipts, and marking pending orders as delivered or cancelled.
- **Monitor shop activity** from a dashboard with recent orders, order and user counts, and notifications when customers confirm delivery.

## Project details

ReValue uses PHP (mysqli, fileinfo and mbstring) and MySQL with HTML, CSS, and JavaScript. See the [deployment notes](note.md) for hosting instructions.
