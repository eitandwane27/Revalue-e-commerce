# Deploy Revalue to InfinityFree

## First deployment

1. Create an InfinityFree hosting account with a domain or free subdomain and enable HTTPS.
2. Download the clean `main` snapshot or use the prepared deployment ZIP. Extract it on your computer and upload the `revalue/` folder to `htdocs/revalue/` by FTP or File Manager. The homepage will be at `https://your-domain/revalue/`. [InfinityFree migration guide](https://forum.infinityfree.com/t/how-to-migrate-your-website-to-infinityfree/49315)
3. Create a MySQL database from the hosting control panel. Open the new database in phpMyAdmin and import [database/schema.sql](database/schema.sql). It creates the tables and 17 sample products. Import the SQL through phpMyAdmin and keep it outside `htdocs`.
4. Create `htdocs/revalue/config/db.local.php` using the template below. Copy the host, database name, and username exactly as shown in the InfinityFree control panel. Use your hosting account's MySQL password. Keep this file out of Git. [InfinityFree configuration guidance](https://forum.infinityfree.com/t/sa-topic-title-ilagay-mo-does-infinityfree-support-php-environment-variables-and-private-c/121148)
5. Open `https://your-domain/revalue/` and check the homepage, shop, and sign-in. Use demo accounts and sample data. The app uses short desktop and mobile hero clips. If video playback fails on the host, the page can still show its poster.

```php
<?php

return [
    'host' => 'sql123.infinityfree.com',
    'port' => 3306,
    'name' => 'if0_12345678_revalue',
    'user' => 'if0_12345678',
    'password' => 'replace-with-your-mysql-password',
];
```

## Updates

For the measured listings release, back up the database and app files, pause checkout and apply [005_listing_details.sql](database/migrations/005_listing_details.sql) once after 004 using phpMyAdmin. A new installation from schema.sql already includes these fields. Deploy the PHP, CSS and JavaScript files together. Verify that search works, open a legacy listing and check its unknown details, then edit a test piece and review its measurements. If a rollback is needed, restore the previous app files and leave the nullable columns in place.

Keep the public portfolio in demo mode. Use disposable sample accounts, keep admin credentials private and remember that inventory edits persist. Before accepting real orders, verify GCash receipts manually, confirm account recovery works with a configured email provider and plan for manual relisting after cancellation.

Upload the changed app files from the latest clean snapshot. Keep `config/db.local.php` and any media uploaded through the app on the server. Run an applicable database migration on an existing database when a release calls for it.

Password-reset email can be configured later. InfinityFree free hosting does not support PHP's `mail()` function. [InfinityFree hosting features](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316)
