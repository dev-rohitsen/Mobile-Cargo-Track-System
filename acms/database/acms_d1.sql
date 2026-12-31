-- Cloudflare D1 (SQLite) Schema & Seed Data for ACMS (Mobile-Cargo-Track-System)
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS `cargo_type_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `city_price` REAL NOT NULL DEFAULT 0,
  `state_price` REAL NOT NULL DEFAULT 0,
  `country_price` REAL NOT NULL DEFAULT 0,
  `status` INTEGER NOT NULL DEFAULT 1,
  `delete_flag` TEXT NOT NULL DEFAULT '0',
  `date_created` TEXT NOT NULL DEFAULT (datetime('now')),
  `date_updated` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `cargo_type_list` (`id`, `name`, `description`, `city_price`, `state_price`, `country_price`, `status`, `delete_flag`, `date_created`, `date_updated`) VALUES
(1, 'Electronic Devices', 'Mobile/Smartphones, Tv, Computer/Laptop, etc.', 150, 250, 550, 1, '0', '2022-02-22 10:15:41', NULL),
(2, 'Dry Foods', 'Dry Foods', 100, 200, 450, 1, '0', '2022-02-22 10:16:17', NULL),
(3, 'Fragile', 'Easy to break such as glasses.', 200, 400, 800, 1, '0', '2022-02-22 10:18:55', NULL),
(4, 'test', 'test', 1, 2, 3, 0, '1', '2022-02-22 10:19:07', '2022-02-22 10:19:11');

CREATE TABLE IF NOT EXISTS `cargo_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `ref_code` TEXT NOT NULL,
  `shipping_type` INTEGER NOT NULL DEFAULT 1,
  `total_amount` REAL NOT NULL DEFAULT 0,
  `status` INTEGER NOT NULL DEFAULT 0,
  `date_created` TEXT NOT NULL DEFAULT (datetime('now')),
  `date_updated` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `cargo_list` (`id`, `ref_code`, `shipping_type`, `total_amount`, `status`, `date_created`, `date_updated`) VALUES
(1, '20220200001', 3, 10150, 2, '2022-02-22 13:12:50', '2022-02-22 14:54:43');

CREATE TABLE IF NOT EXISTS `cargo_items` (
  `cargo_id` INTEGER NOT NULL,
  `cargo_type_id` INTEGER NOT NULL,
  `price` REAL NOT NULL DEFAULT 0,
  `weight` REAL NOT NULL DEFAULT 0,
  `total` REAL NOT NULL DEFAULT 0,
  FOREIGN KEY (`cargo_id`) REFERENCES `cargo_list` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`cargo_type_id`) REFERENCES `cargo_type_list` (`id`) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_cargo_items_cargo_id` ON `cargo_items` (`cargo_id`);
CREATE INDEX IF NOT EXISTS `idx_cargo_items_cargo_type_id` ON `cargo_items` (`cargo_type_id`);

INSERT OR IGNORE INTO `cargo_items` (`cargo_id`, `cargo_type_id`, `price`, `weight`, `total`) VALUES
(1, 1, 550, 3, 1650),
(1, 2, 450, 10, 4500),
(1, 3, 800, 5, 4000);

CREATE TABLE IF NOT EXISTS `cargo_meta` (
  `cargo_id` INTEGER NOT NULL,
  `meta_field` TEXT NOT NULL,
  `meta_value` TEXT DEFAULT NULL,
  FOREIGN KEY (`cargo_id`) REFERENCES `cargo_list` (`id`) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_cargo_meta_cargo_id` ON `cargo_meta` (`cargo_id`);

INSERT OR IGNORE INTO `cargo_meta` (`cargo_id`, `meta_field`, `meta_value`) VALUES
(1, 'sender_name', 'Mark Cooper'),
(1, 'sender_contact', '09123456789'),
(1, 'sender_address', 'Sample Address Only'),
(1, 'sender_provided_id_type', 'TIN'),
(1, 'sender_provided_id', '456789954'),
(1, 'receiver_name', 'Samantha Jane Miller'),
(1, 'receiver_contact', '096547892213'),
(1, 'receiver_address', 'This a sample address only'),
(1, 'from_location', 'This is a sample From Location'),
(1, 'to_location', 'This is a sample of Cargo''s Destination.');

CREATE TABLE IF NOT EXISTS `system_info` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `meta_field` TEXT NOT NULL,
  `meta_value` TEXT NOT NULL
);

INSERT OR IGNORE INTO `system_info` (`id`, `meta_field`, `meta_value`) VALUES
(1, 'name', 'Mobile Comparison Website'),
(6, 'short_name', 'MCW - PHP'),
(11, 'logo', 'uploads/logo-1645494239.jpg?v=1645494239'),
(13, 'user_avatar', 'uploads/user_avatar.jpg'),
(14, 'cover', 'uploads/cover-1645494240.jpg?v=1645494240');

CREATE TABLE IF NOT EXISTS `tracking_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `cargo_id` INTEGER NOT NULL,
  `title` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `date_added` TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (`cargo_id`) REFERENCES `cargo_list` (`id`) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_tracking_list_cargo_id` ON `tracking_list` (`cargo_id`);

INSERT OR IGNORE INTO `tracking_list` (`id`, `cargo_id`, `title`, `description`, `date_added`) VALUES
(1, 1, 'Pending', ' Shipment created.', '2022-02-22 14:39:09'),
(2, 1, 'In-Transit', 'Cargo has been departed.', '2022-02-22 14:42:18'),
(3, 1, 'Arrive at Station', 'Cargo has arrived at the station', '2022-02-22 14:54:43');

CREATE TABLE IF NOT EXISTS `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` TEXT NOT NULL,
  `lastname` TEXT NOT NULL,
  `username` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `avatar` TEXT DEFAULT NULL,
  `last_login` TEXT DEFAULT NULL,
  `type` INTEGER NOT NULL DEFAULT 0,
  `date_added` TEXT NOT NULL DEFAULT (datetime('now')),
  `date_updated` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `users` (`id`, `firstname`, `lastname`, `username`, `password`, `avatar`, `last_login`, `type`, `date_added`, `date_updated`) VALUES
(1, 'Adminstrator', 'Admin', 'admin', '0192023a7bbd73250516f069df18b500', 'uploads/avatars/1.png?v=1645064505', NULL, 1, '2021-01-20 14:02:37', '2022-02-17 10:21:45'),
(5, 'John', 'Smith', 'jsmith', '1254737c076cf867dc53d60a0364f38e', 'uploads/avatars/5.png?v=1645514943', NULL, 2, '2022-02-22 15:29:03', '2022-02-22 15:34:01');

CREATE TABLE IF NOT EXISTS `agent_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` TEXT NOT NULL DEFAULT '',
  `middlename` TEXT DEFAULT NULL,
  `lastname` TEXT NOT NULL DEFAULT '',
  `email` TEXT NOT NULL DEFAULT '',
  `password` TEXT NOT NULL DEFAULT '',
  `avatar` TEXT DEFAULT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `delete_flag` INTEGER NOT NULL DEFAULT 0,
  `date_created` TEXT NOT NULL DEFAULT (datetime('now')),
  `date_updated` TEXT DEFAULT NULL
);
