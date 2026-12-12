ALTER TABLE `users`
    ADD COLUMN `password_reset_hash` BINARY(32) DEFAULT NULL,
    ADD COLUMN `password_reset_requested_at` DATETIME DEFAULT NULL,
    ADD COLUMN `password_reset_version` INT UNSIGNED NOT NULL DEFAULT 0;
