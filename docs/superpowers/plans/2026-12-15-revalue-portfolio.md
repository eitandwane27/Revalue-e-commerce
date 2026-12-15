# ReValue Portfolio Implementation Plan

> **For agentic workers:** Use superpowers:executing-plans or superpowers:subagent-driven-development. Check each step as it is verified.

**Goal** Give a thrift shop a way to record fit and wear, let shoppers find and inspect each garment, and enforce one piece per listing.

**Architecture** Keep the PHP pages and existing session and MySQL carts. Render the same item facts on the server for direct links and grid previews, enhanced by a native dialog and local CSS.

**Tech Stack** PHP 8.2, mysqli, MariaDB, HTML, CSS and browser JavaScript.

**Spec** [Approved portfolio design](../specs/2026-12-15-revalue-portfolio-design.md)

## Global Constraints

Keep demo sales isolated and live inventory edits explicit. No deployment, relisting, SMTP, chat, polling, new build tool or paid service. Work in the existing checkout. Preserve staged uploads and unrelated work. Keep new changes locally reviewable without committing the user's untracked application.

## Review Focus

1. Unassessed legacy inventory stays editable.
2. Category switches must never silently lose measurements.
3. Two tabs adding a garment cannot double the bill.
4. Search punctuation must be literal, even after sign-in.
5. Closing the product preview restores focus and scroll, including under reduced motion.

### Task 1 · Staff listings

Files — database/schema.sql, database/migrations/005_listing_details.sql, revalue/config/listing.php, revalue/admin/{addProduct,editProduct,listing_fields}.php, revalue/assets/css/styleForAdmin.css, tests/demo/listing.php, tests/demo/listing_fixture.sql.

- [x] Write validation and upgrade checks including `check(listingFacts([], 'modern', true)['condition_grade'] === null, 'legacy')`, reject Good without notes, measurements outside 0.1–120 or more than one decimal, and unconfirmed group changes.
- [x] Run `php tests/demo/listing.php` against the isolated instance on 33948 and confirm the missing fields fail.
- [x] Implement `listingFacts(array $input, string $category, bool $allowUnknown = false): array`, `measurementLabels(string $category): array` and nullable grade, notes and six decimal fields. Share form fields, group confirmation and server validation. Preserve input and errors before saving. Provide sample data only in the test fixture.
- [x] Rerun the listing test, require a pass, check unauthorized POST and both forms in the local app.

### Task 2 · One garment per cart

Files — revalue/cart/demo_cart.php, revalue/orders/{checkout,demo_orders,checkout_review}.php, tests/demo/{cart,checkout}.php.

- [x] Assert `check(array_column(demoCartItems($db), 'quantity') === [1], 'duplicate')` and the equivalent live result. Check invalid prior rows and changes to condition after review.
- [x] Run `php tests/demo/cart.php` and confirm duplicate quantity fails.
- [x] Keep existing changeCart signature. Lock live inventory before checking membership. Limit demo adds to one. Validate legacy quantities and duplicates at review and confirmation. Include listing facts in both review snapshots and display them before payment.
- [x] Run cart and checkout tests again and require pass.

### Task 3 · Search, product details and shopping FAQ

Files — revalue/{store,index}.php, revalue/partials/{product_details,shopping_faq}.php, revalue/assets/js/{script,product-details}.js, revalue/assets/css/store.css, tests/demo/catalog.php.

- [x] Check `q=H%26M` with size M returns ID 106 and literal percent and underscore never match all rows. Verify missing item, guest sign-in, FAQ and no-script detail markup in local HTTP tests.
- [x] Run `php tests/demo/catalog.php` and confirm missing search fails.
- [x] Combine q (80 characters) and current filters, keep item and query on customer redirect. Link Fresh Finds and store cards to store.php?item=ID. Render accessible details using Task 1 labels. Support direct URLs, Back, Escape, focus restoration, mobile sheet, unavailable item, existing cart and auth overlays. Use native FAQ disclosures and footer links.
- [x] Rerun HTTP tests and verify one successful add from the dialog updates the grid.

### Task 4 · Link treatment and verification

Files — revalue/assets/css/{links,store,admin-dashboard,legal,forgotpass,story,specificity}.css, page head includes in revalue/, tests/demo/acceptance.md, README.md and note.md.

- [x] Inspect existing drawn lines and check computed styles for the footer, navigation, account and payment links before changes.
- [x] Replace text lines with mint and weight cues, arrow motion and keyboard rings. Keep structural lines. Use 200 ms for product entry, 120 ms for exit and no motion under reduced motion.
- [x] Verify browser layouts at 320, 390, 768, 820, 1024 and 1440. Check two tabs, rapid adds, keyboard return, long copy and reduced motion. Run the design checks and record unresolved findings.
- [x] Run every CLI test except bootstrap, PHP lint, JS syntax and diff checks. Document migration 005, demo limits and a shopper and staff walkthrough. Review only this work against the spec.

## Verification notes

All seven local PHP suites passed. The reduced-motion and animated browser checks passed after correcting focus restoration. The design gate reported 38 open findings. The catalog keeps its existing flexible grid. Deployment, mail delivery and relisting remain separate.
