-- Inventory module SQL patch for existing databases.
-- Run this if you are not using `php artisan migrate`.

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `inventories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` bigint unsigned NOT NULL,
  `name` varchar(190) NOT NULL,
  `sku` varchar(80) DEFAULT NULL,
  `unit` varchar(60) DEFAULT NULL,
  `stock_quantity` decimal(15,2) NOT NULL DEFAULT 0.00,
  `alert_quantity` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` tinyint unsigned NOT NULL DEFAULT 5 COMMENT '5=Active, 10=Inactive',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventories_branch_id_name_unique` (`branch_id`,`name`),
  UNIQUE KEY `inventories_branch_id_sku_unique` (`branch_id`,`sku`),
  KEY `inventories_branch_id_status_index` (`branch_id`,`status`),
  CONSTRAINT `inventories_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inventory_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `movement_type` varchar(20) NOT NULL,
  `quantity` decimal(15,2) NOT NULL,
  `previous_stock` decimal(15,2) NOT NULL,
  `current_stock` decimal(15,2) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_transactions_inventory_id_created_at_index` (`inventory_id`,`created_at`),
  KEY `inventory_transactions_branch_id_movement_type_index` (`branch_id`,`movement_type`),
  CONSTRAINT `inventory_transactions_inventory_id_foreign` FOREIGN KEY (`inventory_id`) REFERENCES `inventories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_transactions_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_transactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`title`, `name`, `guard_name`, `url`, `parent`, `created_at`, `updated_at`)
SELECT 'Inventory', 'inventory', 'sanctum', 'inventory', 0, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'inventory');

INSERT INTO `permissions` (`title`, `name`, `guard_name`, `url`, `parent`, `created_at`, `updated_at`)
SELECT 'Inventory Create', 'inventory_create', 'sanctum', 'inventory/create', p.id, NOW(), NOW()
FROM `permissions` p
WHERE p.name = 'inventory'
  AND NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'inventory_create');

INSERT INTO `permissions` (`title`, `name`, `guard_name`, `url`, `parent`, `created_at`, `updated_at`)
SELECT 'Inventory Edit', 'inventory_edit', 'sanctum', 'inventory/edit', p.id, NOW(), NOW()
FROM `permissions` p
WHERE p.name = 'inventory'
  AND NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'inventory_edit');

INSERT INTO `permissions` (`title`, `name`, `guard_name`, `url`, `parent`, `created_at`, `updated_at`)
SELECT 'Inventory Delete', 'inventory_delete', 'sanctum', 'inventory/delete', p.id, NOW(), NOW()
FROM `permissions` p
WHERE p.name = 'inventory'
  AND NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'inventory_delete');

INSERT INTO `permissions` (`title`, `name`, `guard_name`, `url`, `parent`, `created_at`, `updated_at`)
SELECT 'Inventory Show', 'inventory_show', 'sanctum', 'inventory/show', p.id, NOW(), NOW()
FROM `permissions` p
WHERE p.name = 'inventory'
  AND NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'inventory_show');

INSERT INTO `permissions` (`title`, `name`, `guard_name`, `url`, `parent`, `created_at`, `updated_at`)
SELECT 'Inventory Stock Update', 'inventory_stock_update', 'sanctum', 'inventory/stock-update', p.id, NOW(), NOW()
FROM `permissions` p
WHERE p.name = 'inventory'
  AND NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'inventory_stock_update');

INSERT INTO `permissions` (`title`, `name`, `guard_name`, `url`, `parent`, `created_at`, `updated_at`)
SELECT 'Inventory Use', 'inventory_use', 'sanctum', 'inventory/use', p.id, NOW(), NOW()
FROM `permissions` p
WHERE p.name = 'inventory'
  AND NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'inventory_use');

INSERT INTO `menus` (`name`, `language`, `url`, `icon`, `status`, `parent`, `type`, `priority`, `created_at`, `updated_at`)
SELECT 'Inventory', 'inventory', 'inventory', 'lab lab-item', 1, 0, 1, 100, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `menus` WHERE `url` = 'inventory');

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT p.id, rp.role_id
FROM `permissions` p
JOIN (
  SELECT 1 AS role_id, 'inventory' AS permission_name UNION ALL
  SELECT 1, 'inventory_create' UNION ALL
  SELECT 1, 'inventory_edit' UNION ALL
  SELECT 1, 'inventory_delete' UNION ALL
  SELECT 1, 'inventory_show' UNION ALL
  SELECT 1, 'inventory_stock_update' UNION ALL
  SELECT 1, 'inventory_use' UNION ALL
  SELECT 5, 'inventory' UNION ALL
  SELECT 5, 'inventory_show' UNION ALL
  SELECT 7, 'inventory' UNION ALL
  SELECT 7, 'inventory_create' UNION ALL
  SELECT 7, 'inventory_edit' UNION ALL
  SELECT 7, 'inventory_show' UNION ALL
  SELECT 7, 'inventory_stock_update' UNION ALL
  SELECT 4, 'inventory' UNION ALL
  SELECT 4, 'inventory_show' UNION ALL
  SELECT 4, 'inventory_use'
) rp ON rp.permission_name = p.name
JOIN `roles` r ON r.id = rp.role_id
LEFT JOIN `role_has_permissions` rhp
  ON rhp.permission_id = p.id
  AND rhp.role_id = rp.role_id
WHERE rhp.permission_id IS NULL;

COMMIT;
