-- =====================================================================
--  Bizora — Business Management System
--  MySQL 5.7+ / MariaDB 10.3+ | Engines: InnoDB | Charset: utf8mb4
--  Import this file first (phpMyAdmin -> Import, or: mysql -u root -p < database.sql)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `bms`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `bms`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `activity_logs`, `notifications`, `settings`, `payments`,
  `invoice_items`, `invoices`, `sale_items`, `sales`,
  `purchase_items`, `purchases`, `expenses`, `expense_categories`,
  `inventory_transactions`, `inventory`, `products`, `categories`,
  `employees`, `suppliers`, `customers`, `companies`,
  `users`, `role_permissions`, `permissions`, `roles`;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  ROLES & PERMISSIONS
-- =====================================================================
CREATE TABLE `roles` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(50)  NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `slug`       VARCHAR(100) NOT NULL UNIQUE,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_id`       INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`)       REFERENCES `roles` (`id`)       ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  USERS
-- =====================================================================
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id`       INT UNSIGNED NOT NULL,
  `employee_id`   INT UNSIGNED NULL,
  `name`          VARCHAR(100) NOT NULL,
  `username`      VARCHAR(50)  NOT NULL UNIQUE,
  `email`         VARCHAR(120) NOT NULL UNIQUE,
  `password`      VARCHAR(255) NOT NULL,
  `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login`    DATETIME NULL,
  `reset_token`   VARCHAR(64)  NULL,
  `reset_expires` DATETIME NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_users_role`   (`role_id`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  COMPANY (single-row profile)
-- =====================================================================
CREATE TABLE `companies` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(150) NOT NULL,
  `logo`          VARCHAR(255) NULL,
  `email`         VARCHAR(120) NULL,
  `phone`         VARCHAR(50)  NULL,
  `address`       VARCHAR(255) NULL,
  `website`       VARCHAR(150) NULL,
  `tax_number`    VARCHAR(60)  NULL,
  `invoice_notes` VARCHAR(255) NULL,
  `invoice_terms` TEXT         NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  CUSTOMERS & SUPPLIERS
-- =====================================================================
CREATE TABLE `customers` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`            VARCHAR(20)  NOT NULL UNIQUE,
  `name`            VARCHAR(120) NOT NULL,
  `email`           VARCHAR(120) NULL,
  `phone`           VARCHAR(50)  NULL,
  `address`         VARCHAR(255) NULL,
  `company_name`    VARCHAR(150) NULL,
  `tax_number`      VARCHAR(60)  NULL,
  `opening_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `balance`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status`          ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `notes`           TEXT NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_name`  (`name`),
  KEY `idx_customers_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `suppliers` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`            VARCHAR(20)  NOT NULL UNIQUE,
  `name`            VARCHAR(120) NOT NULL,
  `email`           VARCHAR(120) NULL,
  `phone`           VARCHAR(50)  NULL,
  `address`         VARCHAR(255) NULL,
  `company_name`    VARCHAR(150) NULL,
  `tax_number`      VARCHAR(60)  NULL,
  `opening_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `balance`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status`          ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `notes`           TEXT NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_suppliers_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  EMPLOYEES
-- =====================================================================
CREATE TABLE `employees` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NULL,
  `code`         VARCHAR(20)   NOT NULL UNIQUE,
  `name`         VARCHAR(120)  NOT NULL,
  `email`        VARCHAR(120)  NULL,
  `phone`        VARCHAR(50)   NULL,
  `position`     VARCHAR(80)   NULL,
  `department`   VARCHAR(80)   NULL,
  `salary`       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `joining_date` DATE NULL,
  `status`       ENUM('active','on_leave','terminated') NOT NULL DEFAULT 'active',
  `address`      VARCHAR(255)  NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_employees_user` (`user_id`),
  CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

-- =====================================================================
--  PRODUCTS / CATEGORIES / INVENTORY
-- =====================================================================
CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`    INT UNSIGNED NULL,
  `supplier_id`    INT UNSIGNED NULL,
  `name`           VARCHAR(150) NOT NULL,
  `sku`            VARCHAR(50)  NOT NULL UNIQUE,
  `barcode`        VARCHAR(60)  NULL,
  `description`    TEXT NULL,
  `unit`           VARCHAR(20)  NOT NULL DEFAULT 'pcs',
  `purchase_price` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `selling_price`  DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax_rate`       DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  `quantity`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `min_stock`      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `image`          VARCHAR(255) NULL,
  `status`         ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_name`     (`name`),
  KEY `idx_products_barcode`  (`barcode`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_supplier` (`supplier_id`),
  KEY `idx_products_stock`    (`quantity`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory` (
  `product_id` INT UNSIGNED NOT NULL,
  `quantity`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory_transactions` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`     INT UNSIGNED NOT NULL,
  `type`           ENUM('in','out','adjustment') NOT NULL,
  `quantity`       DECIMAL(12,2) NOT NULL,
  `balance_after`  DECIMAL(12,2) NULL,
  `reference_type` VARCHAR(30) NULL,
  `reference_id`   INT UNSIGNED NULL,
  `unit_cost`      DECIMAL(14,2) NULL,
  `note`           VARCHAR(255) NULL,
  `user_id`        INT UNSIGNED NULL,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_it_product` (`product_id`),
  KEY `idx_it_ref`     (`reference_type`,`reference_id`),
  KEY `idx_it_date`    (`created_at`),
  CONSTRAINT `fk_it_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_it_user`    FOREIGN KEY (`user_id`)    REFERENCES `users` (`id`)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SALES & INVOICES
-- =====================================================================
CREATE TABLE `sales` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_no`     VARCHAR(30) NOT NULL UNIQUE,
  `customer_id` INT UNSIGNED NULL,
  `user_id`     INT UNSIGNED NOT NULL,
  `sale_date`   DATE NOT NULL,
  `subtotal`    DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `discount`    DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total`       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `note`        VARCHAR(255) NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sales_customer` (`customer_id`),
  KEY `idx_sales_date`     (`sale_date`),
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_user`     FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sale_items` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id`         INT UNSIGNED NOT NULL,
  `product_id`      INT UNSIGNED NOT NULL,
  `quantity`        DECIMAL(12,2) NOT NULL,
  `unit_price`      DECIMAL(14,2) NOT NULL,
  `discount_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax_rate`        DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  `tax_amount`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `cost_price`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total`           DECIMAL(14,2) NOT NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_si_sale`    (`sale_id`),
  KEY `idx_si_product` (`product_id`),
  CONSTRAINT `fk_si_sale`    FOREIGN KEY (`sale_id`)    REFERENCES `sales` (`id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_si_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no`  VARCHAR(30) NOT NULL UNIQUE,
  `sale_id`     INT UNSIGNED NOT NULL UNIQUE,
  `customer_id` INT UNSIGNED NULL,
  `issue_date`  DATE NOT NULL,
  `due_date`    DATE NULL,
  `total`       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `paid`        DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `due`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status`      ENUM('pending','partial','paid','cancelled') NOT NULL DEFAULT 'pending',
  `notes`       VARCHAR(255) NULL,
  `terms`       TEXT NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_invoices_customer` (`customer_id`),
  KEY `idx_invoices_status`   (`status`),
  KEY `idx_invoices_date`     (`issue_date`),
  CONSTRAINT `fk_invoices_sale`     FOREIGN KEY (`sale_id`)     REFERENCES `sales` (`id`)     ON DELETE CASCADE,
  CONSTRAINT `fk_invoices_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoice_items` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`      INT UNSIGNED NOT NULL,
  `product_id`      INT UNSIGNED NULL,
  `product_name`    VARCHAR(150) NOT NULL,
  `quantity`        DECIMAL(12,2) NOT NULL,
  `unit_price`      DECIMAL(14,2) NOT NULL,
  `discount_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax_rate`        DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  `tax_amount`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total`           DECIMAL(14,2) NOT NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ii_invoice` (`invoice_id`),
  CONSTRAINT `fk_ii_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ii_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  PURCHASES
-- =====================================================================
CREATE TABLE `purchases` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_no`   VARCHAR(30) NOT NULL UNIQUE,
  `supplier_id`   INT UNSIGNED NOT NULL,
  `user_id`       INT UNSIGNED NOT NULL,
  `purchase_date` DATE NOT NULL,
  `subtotal`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `discount`      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax`           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total`         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `paid`          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `due`           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status`        ENUM('pending','partial','paid','cancelled') NOT NULL DEFAULT 'pending',
  `note`          VARCHAR(255) NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_purchases_supplier` (`supplier_id`),
  KEY `idx_purchases_date`     (`purchase_date`),
  KEY `idx_purchases_status`   (`status`),
  CONSTRAINT `fk_purchases_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_purchases_user`     FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_items` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_id` INT UNSIGNED NOT NULL,
  `product_id`  INT UNSIGNED NOT NULL,
  `quantity`    DECIMAL(12,2) NOT NULL,
  `unit_cost`   DECIMAL(14,2) NOT NULL,
  `tax_rate`    DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  `tax_amount`  DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total`       DECIMAL(14,2) NOT NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pi_purchase` (`purchase_id`),
  KEY `idx_pi_product`  (`product_id`),
  CONSTRAINT `fk_pi_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pi_product`  FOREIGN KEY (`product_id`)  REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  PAYMENTS (universal cash book — in = received, out = paid)
-- =====================================================================
CREATE TABLE `payments` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`         ENUM('in','out') NOT NULL DEFAULT 'in',
  `invoice_id`   INT UNSIGNED NULL,
  `purchase_id`  INT UNSIGNED NULL,
  `customer_id`  INT UNSIGNED NULL,
  `supplier_id`  INT UNSIGNED NULL,
  `method`       ENUM('cash','bank','card','other') NOT NULL DEFAULT 'cash',
  `amount`       DECIMAL(14,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `reference`    VARCHAR(80)  NULL,
  `note`         VARCHAR(255) NULL,
  `user_id`      INT UNSIGNED NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_invoice`  (`invoice_id`),
  KEY `idx_pay_purchase` (`purchase_id`),
  KEY `idx_pay_customer` (`customer_id`),
  KEY `idx_pay_supplier` (`supplier_id`),
  KEY `idx_pay_date`     (`payment_date`),
  KEY `idx_pay_type`     (`type`),
  CONSTRAINT `fk_pay_invoice`  FOREIGN KEY (`invoice_id`)  REFERENCES `invoices` (`id`)  ON DELETE SET NULL,
  CONSTRAINT `fk_pay_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pay_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pay_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pay_user`     FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  EXPENSES
-- =====================================================================
CREATE TABLE `expense_categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80) NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expenses` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`    INT UNSIGNED NOT NULL,
  `title`          VARCHAR(150) NOT NULL,
  `amount`         DECIMAL(14,2) NOT NULL,
  `expense_date`   DATE NOT NULL,
  `payment_method` ENUM('cash','bank','card','other') NOT NULL DEFAULT 'cash',
  `reference`      VARCHAR(80)  NULL,
  `note`           VARCHAR(255) NULL,
  `user_id`        INT UNSIGNED NULL,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_expenses_category` (`category_id`),
  KEY `idx_expenses_date`     (`expense_date`),
  CONSTRAINT `fk_expenses_category` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`),
  CONSTRAINT `fk_expenses_user`     FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  NOTIFICATIONS / SETTINGS / ACTIVITY LOGS
-- =====================================================================
CREATE TABLE `notifications` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL COMMENT 'NULL = broadcast to all users',
  `type`       VARCHAR(40) NOT NULL DEFAULT 'info',
  `title`      VARCHAR(150) NOT NULL,
  `message`    VARCHAR(255) NULL,
  `link`       VARCHAR(255) NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key`   VARCHAR(60) NOT NULL UNIQUE,
  `setting_value` TEXT NULL,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL,
  `action`     VARCHAR(100) NOT NULL,
  `details`    TEXT NULL,
  `ip_address` VARCHAR(45)  NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_date` (`created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SEED DATA
-- =====================================================================
INSERT INTO `roles` (`id`,`name`,`description`) VALUES
 (1,'Super Admin','Full unrestricted access'),
 (2,'Admin','Full access except role management'),
 (3,'Manager','Day-to-day operations'),
 (4,'Accountant','Finance, payments, expenses and reports'),
 (5,'Employee','Limited sales access');

INSERT INTO `permissions` (`name`,`slug`) VALUES
 ('View Dashboard','dashboard.view'),
 ('View Customers','customers.view'),   ('Create Customers','customers.create'),
 ('Edit Customers','customers.edit'),   ('Delete Customers','customers.delete'),
 ('View Suppliers','suppliers.view'),   ('Create Suppliers','suppliers.create'),
 ('Edit Suppliers','suppliers.edit'),   ('Delete Suppliers','suppliers.delete'),
 ('View Products','products.view'),     ('Create Products','products.create'),
 ('Edit Products','products.edit'),     ('Delete Products','products.delete'),
 ('Manage Categories','categories.manage'),
 ('View Inventory','inventory.view'),   ('Adjust Inventory','inventory.adjust'),
 ('View Sales','sales.view'),           ('Create Sales','sales.create'), ('Cancel Sales','sales.cancel'),
 ('View Invoices','invoices.view'),     ('Cancel Invoices','invoices.cancel'),
 ('View Payments','payments.view'),     ('Create Payments','payments.create'), ('Delete Payments','payments.delete'),
 ('View Purchases','purchases.view'),   ('Create Purchases','purchases.create'), ('Cancel Purchases','purchases.cancel'),
 ('View Expenses','expenses.view'),     ('Create Expenses','expenses.create'),
 ('Edit Expenses','expenses.edit'),     ('Delete Expenses','expenses.delete'),
 ('View Employees','employees.view'),   ('Create Employees','employees.create'),
 ('Edit Employees','employees.edit'),   ('Delete Employees','employees.delete'),
 ('View Reports','reports.view'),
 ('View Users','users.view'),           ('Create Users','users.create'),
 ('Edit Users','users.edit'),           ('Delete Users','users.delete'),
 ('Manage Roles','roles.manage'),
 ('Manage Settings','settings.manage');

-- Super Admin -> all permissions
INSERT INTO `role_permissions` (`role_id`,`permission_id`) SELECT 1, `id` FROM `permissions`;
-- Admin -> everything except roles.manage
INSERT INTO `role_permissions` (`role_id`,`permission_id`) SELECT 2, `id` FROM `permissions` WHERE `slug` <> 'roles.manage';
-- Manager
INSERT INTO `role_permissions` (`role_id`,`permission_id`) SELECT 3, `id` FROM `permissions` WHERE `slug` IN (
 'dashboard.view','customers.view','customers.create','customers.edit','customers.delete',
 'suppliers.view','suppliers.create','suppliers.edit','suppliers.delete',
 'products.view','products.create','products.edit','products.delete','categories.manage',
 'inventory.view','inventory.adjust','sales.view','sales.create','sales.cancel',
 'invoices.view','invoices.cancel','payments.view','payments.create',
 'purchases.view','purchases.create','purchases.cancel',
 'expenses.view','expenses.create','expenses.edit','expenses.delete',
 'employees.view','reports.view');
-- Accountant
INSERT INTO `role_permissions` (`role_id`,`permission_id`) SELECT 4, `id` FROM `permissions` WHERE `slug` IN (
 'dashboard.view','customers.view','suppliers.view','products.view',
 'sales.view','invoices.view','payments.view','payments.create','payments.delete',
 'purchases.view','expenses.view','expenses.create','expenses.edit','expenses.delete','reports.view');
-- Employee
INSERT INTO `role_permissions` (`role_id`,`permission_id`) SELECT 5, `id` FROM `permissions` WHERE `slug` IN (
 'dashboard.view','customers.view','products.view','sales.view','sales.create','invoices.view');

-- Default super admin:  username: admin   password: admin123
-- (The plain seed value is transparently upgraded to a bcrypt hash on first login.)
INSERT INTO `users` (`role_id`,`name`,`username`,`email`,`password`,`status`)
VALUES (1,'System Administrator','admin','admin@example.com','admin123','active');

INSERT INTO `companies` (`id`,`name`,`logo`,`email`,`phone`,`address`,`website`,`tax_number`,`invoice_notes`,`invoice_terms`)
VALUES (1,'Bizora','bizora-logo.png','info@bizora.io','+93 700 000 000','Kabul, Afghanistan','www.bizora.io','TIN-000000',
 'Thank you for your business!','Payment is due within 30 days of the invoice date.');

INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES
 ('currency','USD'),
 ('currency_symbol','$'),
 ('default_tax_rate','0'),
 ('invoice_prefix','INV-'),
 ('sale_prefix','SAL-'),
 ('purchase_prefix','PUR-'),
 ('low_stock_alerts','1'),
 ('items_per_page','15'),
 ('language','en'),
 ('theme','light'),
 ('timezone','Asia/Kabul'),
 ('date_format','Y-m-d');

INSERT INTO `expense_categories` (`name`,`description`) VALUES
 ('Rent','Office / shop rent'),
 ('Salary','Employee salaries'),
 ('Electricity','Power bills'),
 ('Internet','Internet & connectivity'),
 ('Transportation','Fuel and transport'),
 ('Marketing','Advertising & promotion'),
 ('Office Supplies','Stationery and supplies'),
 ('Other','Miscellaneous expenses');

INSERT INTO `categories` (`name`,`description`) VALUES ('General','Default product category');

INSERT INTO `notifications` (`user_id`,`type`,`title`,`message`,`link`)
VALUES (NULL,'success','Welcome to Bizora','Your system is ready. Start by adding products and customers.','dashboard/index.php');
