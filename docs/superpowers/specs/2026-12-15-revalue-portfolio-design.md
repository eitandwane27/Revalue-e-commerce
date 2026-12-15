# ReValue portfolio release

Product · Philippine online thrift shop · PHP, MySQL and browser JavaScript on InfinityFree

## Purpose

Show that one developer can support both sides of a real secondhand sale. Staff record what makes a garment unique. A shopper can find that exact piece, judge its fit and wear, and try checkout without spending money. A shop owner can run the same workflow in live mode.

## Approaches

- A would keep today's catalog and focus on release fixes. Quick to finish, but size labels leave buyers guessing about fit.
- **B is the user's choice.** Add searchable listings, measured fit, condition, product details and shopping FAQs. This adds some work for staff per item and makes the information available before sign-in.
- C would add wishlists, reviews and analytics. These need more maintenance and do less to answer whether a unique item fits.

The user also requested smooth transitions and alternatives to text underlines. The specific behaviors below are proposed design decisions. Keep the current logo, cream ground, mint accents, dark type, garment photos, hero film and responsive layout. Keep the public demo and admin access boundaries. No self-hosted messaging, chatbot, polling, new build tool or paid dependency.

## From the rack to the storefront

Use the existing add and edit forms. Group fit and condition together with short instructions to measure garments laid flat. Require a condition for new listings. Use Like new, Excellent, Good or Fair, with brief definitions from no visible wear through pronounced wear. Allow a plain-text wear note up to 500 characters. Require a note for Good or Fair. Blank means no assessment supplied. Never assert an item has no flaws just because the field is empty.

Offer chest width, back length and sleeve length for tops and outerwear. For pants and shorts use waist width, rise and inseam. Label widths as flat widths, never circumference. Use optional positive inches up to 120 with one decimal. Use pants fields for the existing pants category and top fields for the other current categories. Confirm before discarding populated measurements on a change between groups. Show a short measuring guide alongside the inputs and in the FAQ. Keep the current single photo. Validate before moving an upload, keep the prior photo on edits without replacement and preserve typed fields on error.

Extend inventory with nullable condition, wear notes and named decimal measurement columns. Update the fresh schema and provide additive migration 005 after 004. Leave existing rows unchanged and editable without guessing any values. Permit legacy unknown condition on edits until assessed. Use shared server validation, existing admin authorization and CSRF checks, parameterized writes and escaped output. Keep the demo banner clear that admin inventory edits persist. Provide an explicitly fictional example in a local demo fixture, separate from upgrades and real inventory.

## Shopping

Add a labeled search field to the current filter form. Search by a literal, case-insensitive part of the product name on submit. Trim whitespace, limit to 80 characters, handle invalid input safely and escape SQL wildcard characters. Combine with size, category and price. Keep the query and filters in the URL and across customer sign-in. Show a result count and a clear reset when nothing matches. No request per keystroke.

Make the photo and name one accessible details link, with a visible arrow. Keep the cart button separate. Fresh Finds links to the same listing using its database ID. Homepage fallback images without IDs go to the shop. Use a shareable store URL with an item ID. The server can render that item independently of filters, including a return link without JavaScript. Enhance the product grid with one reusable dialog and existing listing data. Opening from the grid preserves scroll and search. Closing, Escape and browser Back return to the same results without resubmitting a form. On direct entry provide a close route to the shop. Missing or sold links explain that the item is unavailable and offer browsing.

Desktop uses a full garment photo beside the facts. On phones the detail sheet stacks the photo, facts and cart action in a scrollable view. Keep the close control reachable. Include name, price, tagged size, condition, wear notes and measured values. Omit empty individual rows. If unassessed, say “Condition not recorded” or “Measurements not yet available” and offer the existing shop contact links. Never imply that adding to a cart reserves a piece.

    [ Search pieces                  ] [Category] [Size] [Price] [Search]
    1 piece
    [ Garment photograph ]   [Name] ↗                           [Close]
                             [Price]         Tagged size [Size]
                             Condition       [Staff assessment]
                             Wear            [Staff note]
                             Laid flat       [Recorded dimensions in inches]
                             [ Add to cart ]

Keep details public. Transfer focus cleanly to sign-in if a guest wants to buy. Restore the selected item on customer sign-in without adding automatically. Use existing cart and mode checks, synchronize both buttons, announce success or errors and handle stale stock. Restore focus on close, trap focus while modal and avoid stacked overlays. Keep demo and live inventory behavior separate.

Treat each listing as one garment. The current cart increments quantity on repeat adds, even though the storefront disables the button. Make adding the same ID to a shopper's cart idempotent in demo and live mode. Different shoppers may still have it in their carts. Guard the live write with an inventory lock. If a previous cart has duplicate rows or quantities over one, block checkout with an instruction to remove and re-add that piece. Leave historic orders alone. Update the existing duplicate-add test and verify rapid double taps and two tabs. Re-check the recorded condition, wear and fit at order submission against the checkout review in both modes and ask for a new review if anything changed.

Add a compact Shopping FAQ below results, linked from the home and store footers. Cover measuring a favorite garment for comparison, one-off availability, demo versus live checkout, COD, manual GCash verification, tracking and contact. Use native expandable questions. Make no new shipping, refund or response-time promises.

## Interaction

Use the [Transitions.dev library](https://transitions.dev/) modal, panel, accordion and arrow interactions as references. Implement locally using the existing motion tokens and platform APIs. Let the desktop dialog settle from 98% scale and the phone sheet move up slightly over 200 ms. Close in 120 ms. Rotate the FAQ chevron and ease the answer into view. Keep actions interruptible. Do not block purchases on animation completion.

Replace text underlines in navigation, footers, inline links, account, checkout, legal and admin views, including hover and gradient-drawn lines. Use a pale mint highlight on active or hovered navigation, a short arrow shift on action links and a stronger weight with a persistent visual cue for links inside prose. Retain visible keyboard rings, meaningful field borders and structural separators. Avoid layout shifts. Keep unrelated motion intact. Respect reduced motion for every new interaction. Avoid hover-only controls.

## Release boundaries

The catalog pass is independently usable in demo mode. For real sales, address these separate operational issues before enabling live checkout.

- Preserve a snapshot of the category and new facts on future live order lines before checkout removes inventory. Allow an admin to explicitly relist a cancelled line once after checking the item. Prefill the add form from the snapshot and apply the same new-listing rules, including assessing condition if the old listing had none. Use a transaction and a durable per-line relist marker so repeated submissions cannot duplicate stock. Preserve order history, leave carts empty of the old item and keep legacy orders without snapshots on manual re-entry. Never automatically restock on cancellation.
- The current reset sender calls PHP mail(). Keep the unavailable state without configuration. For live recovery use an external SMTP service with private deployment configuration and verify delivery in a controlled test before advertising it. No credentials, sending email or live deployment are part of this design review.

Keep documentation clear about demo persistence, migration order, the distinction between a receipt upload and verified payment, the shop's private configuration, and a short shopper and staff walkthrough. No changes to public hosting, live records or GitHub publishing during local development.

## Acceptance

- Test clean setup and upgrade on an isolated database. Confirm legacy listings survive, staff can add and change a measured garment and invalid data is rejected without losing edits. Cover both measurement groups and unauthorized writes.
- Find the same piece by name on a phone. Check special characters, mixed filters, empty results, direct links, sign-in, Back, keyboard focus, unavailable stock and both cart buttons. Run existing demo checks. Confirm no real inventory changes during demo purchases.
- Check 320, 390, 768, 820, 1024 and 1440 pixel widths, long text, missing fields, touch, keyboard and reduced motion. Inspect link states on each page family. Confirm FAQ answers remain accessible without JavaScript.
- Before live release test cancelled line relisting twice, legacy cancellations, delivery and payment review locally with dummy data. Record unverified hosting dependencies separately.

The builder can choose file organization, CSS selectors and test harness details. The scope excludes a homepage redesign, multiple-photo uploads and additional platform features.
