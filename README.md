# Revalue

The PHP site is in [revalue/](revalue/). Open `revalue/index.php` for the home page or `revalue/store.php` for the shop.

| Folder inside `revalue/` | What goes there |
| --- | --- |
| `account/` | Sign-in, registration, password reset, customer dashboard, and addresses |
| `admin/` | Admin dashboard and product management |
| `cart/` | Adding, listing, and removing cart items |
| `orders/` | Checkout, order confirmation, and status updates |
| `chat/` | Customer and admin messaging |
| `pages/` | Our story, privacy policy, and terms |
| `assets/` | CSS, JavaScript, site photos, and video |
| `config/` | Database connection and shared file paths |
| `uploads/` | Product photos and the checkout QR image, plus local payment receipts and delivery proofs |

For a fresh installation, create an empty database named `revalue` and import [database/schema.sql](database/schema.sql). It contains the current schema and sample inventory. Register an account after importing.

The database connection defaults to a local XAMPP setup. For other setups, set `REVALUE_DB_HOST`, `REVALUE_DB_PORT`, `REVALUE_DB_USER`, `REVALUE_DB_PASSWORD`, and `REVALUE_DB_NAME` in the PHP process environment. [`.env.example`](.env.example) lists the settings. PHP reads the process environment directly. If you use a private `.env` file, keep it outside the public web root and load it through your server or deployment tooling. For InfinityFree, use the ignored PHP settings file described in the [deployment notes](note.md).

If your database was imported from the original November 18 export, apply [migration 001](database/migrations/001_preserve_order_items.sql) before deploying the updated checkout. Fresh imports already include this schema change. The migration preserves existing order lines when an inventory listing is deleted. Order lines deleted before the migration still require a backup or a separate recovery process.

Apply [migration 002](database/migrations/002_admin_roles_and_order_statuses.sql) to an existing database before deploying the admin and order changes. It adds `users.role` and normalizes legacy statuses such as `Received` and `Canceled`. Fresh imports already have the role column and canonical statuses.

Accounts default to `customer`. To grant admin access, register a dedicated account with a fresh password, verify its `id` in the database, and set `users.role` to `admin` for that ID. Sign in again through `revalue/store.php` after assigning the role. Set the role back to `customer` to revoke access. If you keep the existing support account for its chat history, set a fresh password hash when granting its role. Customer chat goes to the administrator with the lowest user ID. Admin password changes are managed in the database.

Order updates use `POST /revalue/orders/status.php` with `order_id`, `action`, and the session's `csrf_token`.

| Action | Who can use it | Status change |
| --- | --- | --- |
| `deliver` | Administrator | Pending → Delivered |
| `cancel` | Administrator | Pending → Cancelled |
| `receive` | Order owner | Delivered → Completed |

For `receive`, send `confirmation=RECEIVED` and an optional multipart `productImage`. API responses are JSON with `success` and either `status` or `error`. The dashboard form redirects back to My Orders after submission. Repeating a successful action returns the current target status. Cancellation only changes the order status.

## Customer password reset

Apply [migration 003](database/migrations/003_customer_password_reset.sql) after migration 002 on an existing database before deploying the reset flow. Fresh imports already contain the required columns.

Set these environment variables for the PHP web process:

| Variable | Value |
| --- | --- |
| `REVALUE_APP_URL` | Public HTTPS URL of the app directory, such as `https://shop.example.com/revalue`. Local testing can use HTTP on loopback. |
| `REVALUE_MAIL_FROM` | A sender address authorized by your mail service, such as `accounts@shop.example.com`. |

Configure [PHP mail delivery](https://www.php.net/manual/en/mail.configuration.php) with a local submission service or the hosting provider's mail transport. On XAMPP, set PHP's SMTP host and port to a local mail catcher for testing. For production, use PHP-FPM so the reset request responds before looking up the account and submitting email. Configure access logging for `account/reset_password.php` to omit query strings, which contain the one-time credential.

Customers request a link at `account/forgotpass.php`. A link expires after 30 minutes and can be replaced after a five-minute resend cooldown. A successful reset signs out existing sessions and sends a password-change notice.
