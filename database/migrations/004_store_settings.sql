CREATE TABLE IF NOT EXISTS store_settings (
  id tinyint unsigned NOT NULL PRIMARY KEY,
  demo_mode tinyint unsigned NOT NULL DEFAULT 1,
  revision int unsigned NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO store_settings (id, demo_mode, revision)
VALUES (1, 1, 1) ON DUPLICATE KEY UPDATE id = 1;
