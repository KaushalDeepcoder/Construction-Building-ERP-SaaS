-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: construction_erp_saas
-- ------------------------------------------------------
-- Server version	8.0.46-0ubuntu0.24.04.6

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `accounts`
--

DROP TABLE IF EXISTS `accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('asset','liability','equity','income','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `current_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `accounts_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `accounts_type_index` (`type`),
  KEY `accounts_company_id_foreign` (`company_id`),
  KEY `accounts_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `accounts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `accounts_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts`
--

LOCK TABLES `accounts` WRITE;
/*!40000 ALTER TABLE `accounts` DISABLE KEYS */;
INSERT INTO `accounts` VALUES (1,2,1,'ACC-501','Site Material Expense','expense',0.00,0.00,1,'2026-12-14 07:17:31','2026-12-14 07:17:31'),(2,2,1,'SITE-001','Warehouse Role','income',5.00,5.00,1,'2026-12-16 05:53:08','2026-12-16 05:53:08');
/*!40000 ALTER TABLE `accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `event` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_type` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auditable_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `url` varchar(2048) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_tenant_id_created_at_index` (`tenant_id`,`created_at`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audit_logs_event_index` (`event`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,NULL,2,'platform.settings_updated',NULL,NULL,NULL,NULL,'127.0.0.1',NULL,NULL,'2026-12-15 01:04:23'),(2,NULL,2,'platform.settings_updated',NULL,NULL,NULL,NULL,'127.0.0.1',NULL,NULL,'2026-12-15 01:05:26'),(3,NULL,2,'platform.settings_updated',NULL,NULL,NULL,NULL,'127.0.0.1',NULL,NULL,'2026-12-15 01:05:37'),(4,2,2,'support_ticket.updated','App\\Models\\SupportTicket',1,NULL,'{\"status\": \"in_progress\"}','127.0.0.1',NULL,NULL,'2026-12-15 01:08:25'),(5,2,2,'support_ticket.updated','App\\Models\\SupportTicket',1,NULL,'{\"status\": \"in_progress\"}','127.0.0.1',NULL,NULL,'2026-12-15 01:09:01'),(6,1,2,'tenant.deleted','App\\Models\\Tenant',1,NULL,NULL,'127.0.0.1',NULL,NULL,'2026-12-15 01:26:11'),(7,2,2,'support_ticket.updated','App\\Models\\SupportTicket',2,NULL,'{\"status\": \"in_progress\"}','127.0.0.1',NULL,NULL,'2026-12-15 01:48:46'),(8,2,2,'tenant.status_updated','App\\Models\\Tenant',2,'{\"status\": \"active\"}','{\"status\": \"suspended\"}','127.0.0.1',NULL,NULL,'2026-12-15 02:00:17'),(9,2,2,'tenant.status_updated','App\\Models\\Tenant',2,'{\"status\": \"suspended\"}','{\"status\": \"active\"}','127.0.0.1',NULL,NULL,'2026-12-15 02:00:35'),(10,2,3,'role.updated','App\\Models\\Role',8,NULL,'{\"name\": \"Accountant\", \"status\": \"active\"}',NULL,NULL,NULL,'2026-12-15 04:56:43'),(11,2,3,'role.permissions_updated','App\\Models\\Role',7,NULL,'{\"permission_count\": 11}',NULL,NULL,NULL,'2026-12-15 05:06:26'),(12,2,3,'company_user.created','App\\Models\\User',1,NULL,'{\"role_ids\": [7], \"company_id\": 1}',NULL,NULL,NULL,'2026-12-15 05:14:09'),(13,2,3,'role.permissions_updated','App\\Models\\Role',7,NULL,'{\"permission_count\": 13}',NULL,NULL,NULL,'2026-12-15 05:15:52');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_accounts`
--

DROP TABLE IF EXISTS `bank_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `bank_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_number` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `swift_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `opening_balance_date` date DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `current_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bank_accounts_tenant_id_account_number_unique` (`tenant_id`,`account_number`),
  KEY `bank_accounts_company_id_foreign` (`company_id`),
  KEY `bank_accounts_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `bank_accounts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_accounts_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_accounts`
--

LOCK TABLES `bank_accounts` WRITE;
/*!40000 ALTER TABLE `bank_accounts` DISABLE KEYS */;
INSERT INTO `bank_accounts` VALUES (1,2,1,'HDFC Bank','Apex Ops A/C','50200012345678',NULL,NULL,NULL,NULL,500000.00,NULL,0,493824.70,1,'2026-12-14 07:17:31','2026-12-18 10:03:26');
/*!40000 ALTER TABLE `bank_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_statement_lines`
--

DROP TABLE IF EXISTS `bank_statement_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_statement_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `bank_statement_id` bigint unsigned NOT NULL,
  `txn_date` date NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `is_service_charge` tinyint(1) NOT NULL DEFAULT '0',
  `source_type` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bank_statement_lines_tenant_id_foreign` (`tenant_id`),
  KEY `bank_statement_lines_company_id_foreign` (`company_id`),
  KEY `bank_statement_lines_bank_statement_id_foreign` (`bank_statement_id`),
  CONSTRAINT `bank_statement_lines_bank_statement_id_foreign` FOREIGN KEY (`bank_statement_id`) REFERENCES `bank_statements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bank_statement_lines_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_statement_lines_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_statement_lines`
--

LOCK TABLES `bank_statement_lines` WRITE;
/*!40000 ALTER TABLE `bank_statement_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_statement_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_statements`
--

DROP TABLE IF EXISTS `bank_statements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_statements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `bank_account_id` bigint unsigned NOT NULL,
  `number` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_credit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `closing_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bank_statements_tenant_id_number_unique` (`tenant_id`,`number`),
  KEY `bank_statements_company_id_foreign` (`company_id`),
  KEY `bank_statements_bank_account_id_foreign` (`bank_account_id`),
  KEY `bank_statements_confirmed_by_foreign` (`confirmed_by`),
  KEY `bank_statements_created_by_foreign` (`created_by`),
  CONSTRAINT `bank_statements_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bank_statements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_statements_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_statements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_statements_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_statements`
--

LOCK TABLES `bank_statements` WRITE;
/*!40000 ALTER TABLE `bank_statements` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_statements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('laravel-cache-admin@gmail.com|127.0.0.1','i:1;',1797501230),('laravel-cache-admin@gmail.com|127.0.0.1:timer','i:1797501230;',1797501230),('laravel-cache-rbac:effective:u3:c1','O:29:\"Illuminate\\Support\\Collection\":2:{s:8:\"\0*\0items\";a:147:{i:0;s:14:\"dashboard.view\";i:1;s:10:\"sites.view\";i:2;s:12:\"sites.create\";i:3;s:10:\"sites.edit\";i:4;s:12:\"sites.delete\";i:5;s:12:\"sites.export\";i:6;s:17:\"site_budgets.view\";i:7;s:19:\"site_budgets.create\";i:8;s:17:\"site_budgets.edit\";i:9;s:19:\"site_budgets.delete\";i:10;s:14:\"customers.view\";i:11;s:16:\"customers.create\";i:12;s:14:\"customers.edit\";i:13;s:16:\"customers.delete\";i:14;s:14:\"suppliers.view\";i:15;s:16:\"suppliers.create\";i:16;s:14:\"suppliers.edit\";i:17;s:16:\"suppliers.delete\";i:18;s:13:\"products.view\";i:19;s:15:\"products.create\";i:20;s:13:\"products.edit\";i:21;s:15:\"products.delete\";i:22;s:14:\"materials.view\";i:23;s:16:\"materials.create\";i:24;s:14:\"materials.edit\";i:25;s:16:\"materials.delete\";i:26;s:15:\"categories.view\";i:27;s:17:\"categories.create\";i:28;s:17:\"categories.delete\";i:29;s:10:\"units.view\";i:30;s:12:\"units.create\";i:31;s:12:\"units.delete\";i:32;s:15:\"warehouses.view\";i:33;s:17:\"warehouses.create\";i:34;s:17:\"warehouses.delete\";i:35;s:14:\"inventory.view\";i:36;s:14:\"inventory.edit\";i:37;s:14:\"purchases.view\";i:38;s:16:\"purchases.create\";i:39;s:14:\"purchases.edit\";i:40;s:16:\"purchases.delete\";i:41;s:17:\"purchases.approve\";i:42;s:11:\"orders.view\";i:43;s:13:\"orders.create\";i:44;s:11:\"orders.edit\";i:45;s:13:\"orders.delete\";i:46;s:14:\"orders.approve\";i:47;s:13:\"orders.reject\";i:48;s:10:\"sales.view\";i:49;s:12:\"sales.create\";i:50;s:13:\"invoices.view\";i:51;s:15:\"invoices.create\";i:52;s:13:\"invoices.edit\";i:53;s:15:\"invoices.delete\";i:54;s:16:\"invoices.approve\";i:55;s:15:\"invoices.export\";i:56;s:12:\"wastage.view\";i:57;s:14:\"wastage.create\";i:58;s:13:\"expenses.view\";i:59;s:15:\"expenses.create\";i:60;s:13:\"expenses.edit\";i:61;s:15:\"expenses.delete\";i:62;s:13:\"accounts.view\";i:63;s:15:\"accounts.create\";i:64;s:13:\"accounts.edit\";i:65;s:15:\"accounts.delete\";i:66;s:16:\"accounts.approve\";i:67;s:13:\"payments.view\";i:68;s:15:\"payments.create\";i:69;s:15:\"payments.delete\";i:70;s:12:\"reports.view\";i:71;s:14:\"reports.export\";i:72;s:10:\"users.view\";i:73;s:12:\"users.create\";i:74;s:10:\"users.edit\";i:75;s:12:\"users.delete\";i:76;s:10:\"roles.view\";i:77;s:12:\"roles.create\";i:78;s:10:\"roles.edit\";i:79;s:12:\"roles.delete\";i:80;s:24:\"roles.assign_permissions\";i:81;s:13:\"settings.view\";i:82;s:13:\"settings.edit\";i:83;s:14:\"companies.view\";i:84;s:16:\"companies.create\";i:85;s:14:\"companies.edit\";i:86;s:16:\"companies.delete\";i:87;s:12:\"support.view\";i:88;s:14:\"support.create\";i:89;s:13:\"sites.approve\";i:90;s:17:\"customers.approve\";i:91;s:16:\"customers.export\";i:92;s:17:\"suppliers.approve\";i:93;s:16:\"suppliers.export\";i:94;s:16:\"products.approve\";i:95;s:15:\"products.export\";i:96;s:15:\"warehouses.edit\";i:97;s:18:\"warehouses.approve\";i:98;s:17:\"warehouses.export\";i:99;s:16:\"inventory.create\";i:100;s:16:\"inventory.delete\";i:101;s:17:\"inventory.approve\";i:102;s:16:\"inventory.export\";i:103;s:16:\"purchases.export\";i:104;s:10:\"sales.edit\";i:105;s:12:\"sales.delete\";i:106;s:13:\"sales.approve\";i:107;s:12:\"sales.export\";i:108;s:12:\"wastage.edit\";i:109;s:14:\"wastage.delete\";i:110;s:15:\"wastage.approve\";i:111;s:14:\"wastage.export\";i:112;s:16:\"expenses.approve\";i:113;s:15:\"expenses.export\";i:114;s:15:\"accounting.view\";i:115;s:17:\"accounting.create\";i:116;s:15:\"accounting.edit\";i:117;s:17:\"accounting.delete\";i:118;s:18:\"accounting.approve\";i:119;s:17:\"accounting.export\";i:120;s:13:\"payments.edit\";i:121;s:16:\"payments.approve\";i:122;s:15:\"payments.export\";i:123;s:12:\"budgets.view\";i:124;s:14:\"budgets.create\";i:125;s:12:\"budgets.edit\";i:126;s:14:\"budgets.delete\";i:127;s:15:\"budgets.approve\";i:128;s:14:\"budgets.export\";i:129;s:14:\"reports.create\";i:130;s:12:\"reports.edit\";i:131;s:14:\"reports.delete\";i:132;s:15:\"reports.approve\";i:133;s:13:\"users.approve\";i:134;s:12:\"users.export\";i:135;s:13:\"roles.approve\";i:136;s:12:\"roles.export\";i:137;s:15:\"settings.create\";i:138;s:15:\"settings.delete\";i:139;s:16:\"settings.approve\";i:140;s:15:\"settings.export\";i:141;s:12:\"billing.view\";i:142;s:14:\"billing.create\";i:143;s:12:\"billing.edit\";i:144;s:14:\"billing.delete\";i:145;s:15:\"billing.approve\";i:146;s:14:\"billing.export\";}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}',1797608392);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cash_in_hand_transactions`
--

DROP TABLE IF EXISTS `cash_in_hand_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cash_in_hand_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `cash_in_hand_id` bigint unsigned NOT NULL,
  `type` enum('in','out') COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'adjustment',
  `amount` decimal(15,2) NOT NULL,
  `balance_after` decimal(15,2) NOT NULL,
  `transaction_date` date NOT NULL,
  `bank_account_id` bigint unsigned DEFAULT NULL,
  `finance_payment_id` bigint unsigned DEFAULT NULL,
  `expense_id` bigint unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cash_in_hand_transactions_tenant_id_foreign` (`tenant_id`),
  KEY `cash_in_hand_transactions_company_id_foreign` (`company_id`),
  KEY `cash_in_hand_transactions_bank_account_id_foreign` (`bank_account_id`),
  KEY `cash_in_hand_transactions_created_by_foreign` (`created_by`),
  KEY `cash_in_hand_transactions_expense_id_foreign` (`expense_id`),
  KEY `cash_in_hand_transactions_cash_in_hand_id_transaction_date_index` (`cash_in_hand_id`,`transaction_date`),
  CONSTRAINT `cash_in_hand_transactions_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_in_hand_transactions_cash_in_hand_id_foreign` FOREIGN KEY (`cash_in_hand_id`) REFERENCES `cash_in_hands` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_in_hand_transactions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_in_hand_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_in_hand_transactions_expense_id_foreign` FOREIGN KEY (`expense_id`) REFERENCES `expenses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_in_hand_transactions_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cash_in_hand_transactions`
--

LOCK TABLES `cash_in_hand_transactions` WRITE;
/*!40000 ALTER TABLE `cash_in_hand_transactions` DISABLE KEYS */;
INSERT INTO `cash_in_hand_transactions` VALUES (1,2,1,1,'in','allocation',500.00,500.00,'2026-12-17',NULL,NULL,NULL,'Initial cash allocation',3,'2026-12-17 04:36:54','2026-12-17 04:36:54'),(2,2,1,2,'in','allocation',100.00,100.00,'2026-12-18',NULL,NULL,NULL,'Initial cash allocation',3,'2026-12-18 05:22:13','2026-12-18 05:22:13'),(3,2,1,2,'in','allocation',500.00,600.00,'2026-12-16',NULL,NULL,NULL,'Cash assigned',3,'2026-12-18 06:34:30','2026-12-18 06:34:30'),(4,2,1,2,'out','return',100.00,500.00,'2026-12-18',NULL,NULL,NULL,'Cash returned',3,'2026-12-18 10:00:28','2026-12-18 10:00:28'),(5,2,1,1,'in','allocation',5000.00,5500.00,'2026-12-18',1,NULL,NULL,'Cash given',3,'2026-12-18 10:03:26','2026-12-18 10:03:26'),(6,2,1,3,'in','allocation',50.00,50.00,'2026-12-18',NULL,NULL,NULL,'Cash given',3,'2026-12-18 10:04:34','2026-12-18 10:04:34'),(7,2,1,1,'out','expense',5045.00,455.00,'2026-12-18',NULL,NULL,4,'Expense: test',3,'2026-12-18 10:06:02','2026-12-18 10:06:02');
/*!40000 ALTER TABLE `cash_in_hand_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cash_in_hands`
--

DROP TABLE IF EXISTS `cash_in_hands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cash_in_hands` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `current_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cih_holder_unique` (`tenant_id`,`company_id`,`user_id`,`site_id`),
  KEY `cash_in_hands_company_id_foreign` (`company_id`),
  KEY `cash_in_hands_user_id_foreign` (`user_id`),
  KEY `cash_in_hands_site_id_foreign` (`site_id`),
  KEY `cash_in_hands_created_by_foreign` (`created_by`),
  CONSTRAINT `cash_in_hands_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_in_hands_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_in_hands_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_in_hands_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_in_hands_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cash_in_hands`
--

LOCK TABLES `cash_in_hands` WRITE;
/*!40000 ALTER TABLE `cash_in_hands` DISABLE KEYS */;
INSERT INTO `cash_in_hands` VALUES (1,2,1,1,1,455.00,1,NULL,3,'2026-12-17 04:36:54','2026-12-18 10:06:02'),(2,2,1,3,5,500.00,1,NULL,3,'2026-12-18 05:22:13','2026-12-18 10:00:28'),(3,2,1,1,5,50.00,1,NULL,3,'2026-12-18 10:04:34','2026-12-18 10:04:34');
/*!40000 ALTER TABLE `cash_in_hands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_tenant_id_slug_unique` (`tenant_id`,`slug`),
  KEY `categories_company_id_foreign` (`company_id`),
  KEY `categories_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `categories_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `categories_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,2,1,'Cement & Concrete','cement-concrete',NULL,1,'2026-12-14 07:17:31','2026-12-14 07:17:31',NULL),(2,2,1,'Skyline Residency Tower A','skyline-residency-tower-a',NULL,1,'2026-12-15 07:50:15','2026-12-15 07:50:15',NULL),(3,2,1,'Client','client','ghfgfgd',1,'2026-12-15 07:50:26','2026-12-15 07:50:26',NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tagline` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `header_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `tin_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_percent` decimal(5,2) NOT NULL DEFAULT '15.00',
  `default_currency_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timezone` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UTC',
  `date_format` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Y-m-d',
  `bank_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_branch` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `primary_color` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `quotation_api_sites` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_tenant_id_slug_unique` (`tenant_id`,`slug`),
  UNIQUE KEY `companies_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `companies_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `companies_status_index` (`status`),
  KEY `companies_is_default_index` (`is_default`),
  CONSTRAINT `companies_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `companies`
--

LOCK TABLES `companies` WRITE;
/*!40000 ALTER TABLE `companies` DISABLE KEYS */;
INSERT INTO `companies` VALUES (1,2,'Apex Construction Pvt Ltd','apex-construction-pvt-ltd','COMP-0002','info@apexconstruction.test','+91 9876543210',NULL,NULL,NULL,NULL,NULL,NULL,15.00,'FSC','UTC','Y-m-d',NULL,NULL,NULL,NULL,'tenants/2/logo/2c4110de-47f8-4033-b193-ce1f13b729ea.png','#154fc1','active',1,0,'2026-12-14 08:34:50','2026-12-18 09:36:40',NULL);
/*!40000 ALTER TABLE `companies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_assets`
--

DROP TABLE IF EXISTS `company_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_assets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `asset_code` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_date` date NOT NULL,
  `purchase_value` decimal(15,2) NOT NULL,
  `funding_method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank',
  `bank_account_id` bigint unsigned DEFAULT NULL,
  `supplier_id` bigint unsigned DEFAULT NULL,
  `funded_at` timestamp NULL DEFAULT NULL,
  `funding_journal_entry_id` bigint unsigned DEFAULT NULL,
  `current_value` decimal(15,2) NOT NULL,
  `depreciation_method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'straight_line',
  `useful_life_months` int unsigned NOT NULL DEFAULT '60',
  `residual_value` decimal(15,2) NOT NULL DEFAULT '0.00',
  `depreciation_start_date` date DEFAULT NULL,
  `last_depreciated_on` date DEFAULT NULL,
  `accumulated_depreciation` decimal(15,2) NOT NULL DEFAULT '0.00',
  `assigned_to` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `disposed_at` timestamp NULL DEFAULT NULL,
  `book_value_at_disposal` decimal(15,2) DEFAULT NULL,
  `disposal_proceeds` decimal(15,2) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_asset_code_uq` (`tenant_id`,`company_id`,`asset_code`),
  KEY `company_assets_company_id_foreign` (`company_id`),
  KEY `company_assets_bank_account_id_foreign` (`bank_account_id`),
  KEY `company_assets_supplier_id_foreign` (`supplier_id`),
  KEY `company_assets_assigned_to_foreign` (`assigned_to`),
  KEY `company_assets_site_id_foreign` (`site_id`),
  KEY `company_assets_status_index` (`status`),
  CONSTRAINT `company_assets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `company_assets_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `company_assets_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `company_assets_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `company_assets_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `company_assets_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_assets`
--

LOCK TABLES `company_assets` WRITE;
/*!40000 ALTER TABLE `company_assets` DISABLE KEYS */;
/*!40000 ALTER TABLE `company_assets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_currencies`
--

DROP TABLE IF EXISTS `company_currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_currencies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `currency_id` bigint unsigned NOT NULL,
  `exchange_rate` decimal(18,6) NOT NULL DEFAULT '1.000000',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_currency_unique` (`company_id`,`currency_id`),
  KEY `company_currencies_currency_id_foreign` (`currency_id`),
  KEY `company_currencies_scope_idx` (`tenant_id`,`company_id`,`is_active`),
  CONSTRAINT `company_currencies_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_currencies_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_currencies_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_currencies`
--

LOCK TABLES `company_currencies` WRITE;
/*!40000 ALTER TABLE `company_currencies` DISABLE KEYS */;
INSERT INTO `company_currencies` VALUES (1,2,1,2,2300.000000,0,1,'2026-12-15 05:50:29','2026-12-17 05:54:20'),(2,2,1,12,1.000000,0,0,'2026-12-15 05:53:40','2026-12-15 05:53:52'),(3,2,1,21,1.000000,1,1,'2026-12-17 05:54:12','2026-12-17 05:54:12');
/*!40000 ALTER TABLE `company_currencies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_domain`
--

DROP TABLE IF EXISTS `company_domain`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_domain` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `domain_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_domain_domain_id_company_id_unique` (`domain_id`,`company_id`),
  KEY `company_domain_company_id_is_primary_index` (`company_id`,`is_primary`),
  KEY `company_domain_domain_id_status_index` (`domain_id`,`status`),
  CONSTRAINT `company_domain_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_domain_domain_id_foreign` FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_domain`
--

LOCK TABLES `company_domain` WRITE;
/*!40000 ALTER TABLE `company_domain` DISABLE KEYS */;
/*!40000 ALTER TABLE `company_domain` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_settings`
--

DROP TABLE IF EXISTS `company_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `group` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `type` enum('string','integer','boolean','json') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_settings_company_id_group_key_unique` (`company_id`,`group`,`key`),
  KEY `company_settings_tenant_id_company_id_index` (`tenant_id`,`company_id`),
  CONSTRAINT `company_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_settings_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_settings`
--

LOCK TABLES `company_settings` WRITE;
/*!40000 ALTER TABLE `company_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `company_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_user`
--

DROP TABLE IF EXISTS `company_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_user` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_user_company_id_user_id_unique` (`company_id`,`user_id`),
  KEY `company_user_user_id_foreign` (`user_id`),
  KEY `company_user_role_id_foreign` (`role_id`),
  KEY `company_user_tenant_id_user_id_status_index` (`tenant_id`,`user_id`,`status`),
  CONSTRAINT `company_user_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `company_user_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_user`
--

LOCK TABLES `company_user` WRITE;
/*!40000 ALTER TABLE `company_user` DISABLE KEYS */;
INSERT INTO `company_user` VALUES (1,2,1,3,NULL,'active',1,'2026-12-14 08:34:50','2026-12-14 08:34:50'),(2,2,1,4,NULL,'active',1,'2026-12-15 00:44:31','2026-12-15 00:44:31'),(3,2,1,1,7,'active',1,'2026-12-15 05:14:09','2026-12-15 05:14:09');
/*!40000 ALTER TABLE `company_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `credit_debit_note_audits`
--

DROP TABLE IF EXISTS `credit_debit_note_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `credit_debit_note_audits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `credit_debit_note_id` bigint unsigned NOT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `credit_debit_note_audits_tenant_id_foreign` (`tenant_id`),
  KEY `credit_debit_note_audits_company_id_foreign` (`company_id`),
  KEY `credit_debit_note_audits_credit_debit_note_id_foreign` (`credit_debit_note_id`),
  KEY `credit_debit_note_audits_user_id_foreign` (`user_id`),
  CONSTRAINT `credit_debit_note_audits_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_note_audits_credit_debit_note_id_foreign` FOREIGN KEY (`credit_debit_note_id`) REFERENCES `credit_debit_notes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `credit_debit_note_audits_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `credit_debit_note_audits_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_debit_note_audits`
--

LOCK TABLES `credit_debit_note_audits` WRITE;
/*!40000 ALTER TABLE `credit_debit_note_audits` DISABLE KEYS */;
/*!40000 ALTER TABLE `credit_debit_note_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `credit_debit_note_items`
--

DROP TABLE IF EXISTS `credit_debit_note_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `credit_debit_note_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `credit_debit_note_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tax_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `affects_stock` tinyint(1) NOT NULL DEFAULT '0',
  `stock_condition` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'good',
  `stock_location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `credit_debit_note_items_tenant_id_foreign` (`tenant_id`),
  KEY `credit_debit_note_items_company_id_foreign` (`company_id`),
  KEY `credit_debit_note_items_credit_debit_note_id_foreign` (`credit_debit_note_id`),
  KEY `credit_debit_note_items_product_id_foreign` (`product_id`),
  CONSTRAINT `credit_debit_note_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_note_items_credit_debit_note_id_foreign` FOREIGN KEY (`credit_debit_note_id`) REFERENCES `credit_debit_notes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `credit_debit_note_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_note_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_debit_note_items`
--

LOCK TABLES `credit_debit_note_items` WRITE;
/*!40000 ALTER TABLE `credit_debit_note_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `credit_debit_note_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `credit_debit_notes`
--

DROP TABLE IF EXISTS `credit_debit_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `credit_debit_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `note_kind` enum('credit','debit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_type` enum('sales_credit','sales_debit','purchase_credit','purchase_debit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_number` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note_date` date NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `supplier_id` bigint unsigned DEFAULT NULL,
  `sales_invoice_id` bigint unsigned DEFAULT NULL,
  `product_purchase_id` bigint unsigned DEFAULT NULL,
  `reason_code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `settlement_method` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'adjust_balance',
  `bank_account_id` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `stock_movement_confirmed` tinyint(1) NOT NULL DEFAULT '0',
  `stock_posted` tinyint(1) NOT NULL DEFAULT '0',
  `is_reversal` tinyint(1) NOT NULL DEFAULT '0',
  `reversal_of_id` bigint unsigned DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_discount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_tax` decimal(15,2) NOT NULL DEFAULT '0.00',
  `additional_charges` decimal(15,2) NOT NULL DEFAULT '0.00',
  `adjustment_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `posted_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `credit_debit_notes_tenant_id_document_number_unique` (`tenant_id`,`document_number`),
  KEY `credit_debit_notes_company_id_foreign` (`company_id`),
  KEY `credit_debit_notes_customer_id_foreign` (`customer_id`),
  KEY `credit_debit_notes_supplier_id_foreign` (`supplier_id`),
  KEY `credit_debit_notes_sales_invoice_id_foreign` (`sales_invoice_id`),
  KEY `credit_debit_notes_product_purchase_id_foreign` (`product_purchase_id`),
  KEY `credit_debit_notes_bank_account_id_foreign` (`bank_account_id`),
  KEY `credit_debit_notes_created_by_foreign` (`created_by`),
  KEY `credit_debit_notes_status_index` (`status`),
  CONSTRAINT `credit_debit_notes_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_notes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_notes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_notes_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_notes_product_purchase_id_foreign` FOREIGN KEY (`product_purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_notes_sales_invoice_id_foreign` FOREIGN KEY (`sales_invoice_id`) REFERENCES `sales_invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_notes_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_debit_notes_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_debit_notes`
--

LOCK TABLES `credit_debit_notes` WRITE;
/*!40000 ALTER TABLE `credit_debit_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `credit_debit_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `currencies`
--

DROP TABLE IF EXISTS `currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `currencies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `symbol` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `decimal_places` tinyint unsigned NOT NULL DEFAULT '2',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `currencies_code_unique` (`code`),
  KEY `currencies_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `currencies`
--

LOCK TABLES `currencies` WRITE;
/*!40000 ALTER TABLE `currencies` DISABLE KEYS */;
INSERT INTO `currencies` VALUES (1,'INR','Indian Rupee','₹',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(2,'USD','US Dollar','$',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(3,'AED','UAE Dirham','د.إ',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(4,'GBP','British Pound','£',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(5,'EUR','Euro','€',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(6,'SAR','Saudi Riyal','﷼',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(7,'QAR','Qatari Riyal','ر.ق',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(8,'OMR','Omani Rial','ر.ع.',3,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(9,'KWD','Kuwaiti Dinar','د.ك',3,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(10,'BHD','Bahraini Dinar','.د.ب',3,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(11,'SCR','Seychellois Rupee','SR',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(12,'FC','Franc','FC',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(13,'CAD','Canadian Dollar','C$',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(14,'AUD','Australian Dollar','A$',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(15,'SGD','Singapore Dollar','S$',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(16,'JPY','Japanese Yen','¥',0,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(17,'CHF','Swiss Franc','CHF',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(18,'ZAR','South African Rand','R',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(19,'KES','Kenyan Shilling','KSh',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(20,'NGN','Nigerian Naira','₦',2,1,'2026-12-15 05:50:10','2026-12-15 05:50:10'),(21,'FSC','FSC','FSC',2,1,'2026-12-17 05:54:12','2026-12-17 05:54:12');
/*!40000 ALTER TABLE `currencies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `current_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `customers_tenant_id_name_index` (`tenant_id`,`name`),
  KEY `customers_is_active_index` (`is_active`),
  KEY `customers_company_id_foreign` (`company_id`),
  KEY `customers_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `customers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,2,1,'CUST-001','Skyline Developers','accounts@skylinedev.test','+91 9825011223',NULL,NULL,NULL,0.00,0.00,1,'2026-12-14 07:17:31','2026-12-18 09:36:25',NULL),(2,2,1,'test','kaushal Patel','patelkaushal901@gmail.com','07201961243',NULL,'504 Jaihind HN Safal , Besides Newyork Tower Thaltej Cross, Road, Sarkhej - Gandhinagar Hwy, Ahmedabad, Gujarat 380054',NULL,500.00,-200.02,1,'2026-12-15 06:07:22','2026-12-18 09:36:25',NULL),(3,2,1,'CUST-095829','Yasir Dillon',NULL,'4413677243',NULL,'87 East Green Milton Lane',NULL,0.00,58190.00,1,'2026-12-15 06:08:54','2026-12-18 09:36:25',NULL),(4,2,1,'CUST-120797','Kaushal Deepcoder','kaushal.deepcoder@gmail.com','4413677243',NULL,'87 East Green Milton Lane',NULL,0.00,20778.20,1,'2026-12-15 06:09:04','2026-12-18 09:36:25',NULL);
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `document_number_sequences`
--

DROP TABLE IF EXISTS `document_number_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `document_number_sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `document_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prefix` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doc_seq_unique` (`tenant_id`,`company_id`,`document_type`,`financial_year`),
  KEY `document_number_sequences_company_id_foreign` (`company_id`),
  CONSTRAINT `document_number_sequences_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `document_number_sequences_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document_number_sequences`
--

LOCK TABLES `document_number_sequences` WRITE;
/*!40000 ALTER TABLE `document_number_sequences` DISABLE KEYS */;
/*!40000 ALTER TABLE `document_number_sequences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `domain_tenant`
--

DROP TABLE IF EXISTS `domain_tenant`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `domain_tenant` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `domain_id` bigint unsigned NOT NULL,
  `tenant_id` bigint unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `domain_tenant_domain_id_tenant_id_unique` (`domain_id`,`tenant_id`),
  KEY `domain_tenant_tenant_id_is_primary_index` (`tenant_id`,`is_primary`),
  KEY `domain_tenant_domain_id_status_index` (`domain_id`,`status`),
  CONSTRAINT `domain_tenant_domain_id_foreign` FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`) ON DELETE CASCADE,
  CONSTRAINT `domain_tenant_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `domain_tenant`
--

LOCK TABLES `domain_tenant` WRITE;
/*!40000 ALTER TABLE `domain_tenant` DISABLE KEYS */;
INSERT INTO `domain_tenant` VALUES (3,2,1,0,'active','2026-12-15 01:23:40','2026-12-15 01:23:40'),(4,2,2,0,'active','2026-12-15 01:42:17','2026-12-15 01:42:17');
/*!40000 ALTER TABLE `domain_tenant` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `domains`
--

DROP TABLE IF EXISTS `domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `domains` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `domain` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('shared','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'custom',
  `verification_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `verified_at` timestamp NULL DEFAULT NULL,
  `ssl_status` enum('none','pending','active','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `status` enum('pending','active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `domains_domain_unique` (`domain`),
  KEY `domains_type_index` (`type`),
  KEY `domains_is_verified_index` (`is_verified`),
  KEY `domains_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `domains`
--

LOCK TABLES `domains` WRITE;
/*!40000 ALTER TABLE `domains` DISABLE KEYS */;
INSERT INTO `domains` VALUES (2,'customer.logestechs.com','custom','erp-verify-sL76nK5Qs5u5Y3IQrehUUHDMoHHdUxt2',1,'2026-12-15 01:11:37','none','active','2026-12-15 01:11:27','2026-12-15 01:12:02');
/*!40000 ALTER TABLE `domains` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `erp_payments`
--

DROP TABLE IF EXISTS `erp_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `erp_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_type` enum('customer','supplier') COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `supplier_id` bigint unsigned DEFAULT NULL,
  `bank_account_id` bigint unsigned DEFAULT NULL,
  `direction` enum('inflow','outflow') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank_transfer',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `erp_payments_tenant_id_reference_no_unique` (`tenant_id`,`reference_no`),
  KEY `erp_payments_customer_id_foreign` (`customer_id`),
  KEY `erp_payments_supplier_id_foreign` (`supplier_id`),
  KEY `erp_payments_bank_account_id_foreign` (`bank_account_id`),
  KEY `erp_payments_company_id_foreign` (`company_id`),
  KEY `erp_payments_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `erp_payments_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `erp_payments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `erp_payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `erp_payments_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `erp_payments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `erp_payments`
--

LOCK TABLES `erp_payments` WRITE;
/*!40000 ALTER TABLE `erp_payments` DISABLE KEYS */;
INSERT INTO `erp_payments` VALUES (1,2,1,'PAY-QQCTKJ','customer',2,NULL,NULL,'inflow',200.02,'2026-12-17','cash',NULL,'2026-12-17 04:37:19','2026-12-17 04:37:19'),(2,2,1,'PAY-TFXLKT','supplier',NULL,1,1,'outflow',1175.30,'2026-12-17','bank_transfer','Purchase #PUR-20261217-0001','2026-12-17 06:18:12','2026-12-17 06:18:12'),(3,2,1,'PAY-PLNGXY','customer',2,NULL,NULL,'inflow',500.00,'2026-12-18','cash',NULL,'2026-12-18 05:15:59','2026-12-18 05:15:59');
/*!40000 ALTER TABLE `erp_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_categories`
--

DROP TABLE IF EXISTS `expense_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_categories_tenant_id_foreign` (`tenant_id`),
  KEY `expense_categories_company_id_foreign` (`company_id`),
  CONSTRAINT `expense_categories_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expense_categories_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_categories`
--

LOCK TABLES `expense_categories` WRITE;
/*!40000 ALTER TABLE `expense_categories` DISABLE KEYS */;
INSERT INTO `expense_categories` VALUES (1,2,1,'test',1,'2026-12-16 05:51:57','2026-12-16 05:52:16');
/*!40000 ALTER TABLE `expense_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `account_id` bigint unsigned DEFAULT NULL,
  `bank_account_id` bigint unsigned DEFAULT NULL,
  `cash_in_hand_id` bigint unsigned DEFAULT NULL,
  `expense_category_id` bigint unsigned DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(15,6) NOT NULL DEFAULT '1.000000',
  `base_currency_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `base_currency_amount` decimal(15,2) DEFAULT NULL,
  `default_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expense_date` date NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `items` json DEFAULT NULL,
  `note_lines` json DEFAULT NULL,
  `attachments` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expenses_site_id_foreign` (`site_id`),
  KEY `expenses_account_id_foreign` (`account_id`),
  KEY `expenses_bank_account_id_foreign` (`bank_account_id`),
  KEY `expenses_company_id_foreign` (`company_id`),
  KEY `expenses_tenant_company_idx` (`tenant_id`,`company_id`),
  KEY `expenses_expense_category_id_foreign` (`expense_category_id`),
  KEY `expenses_user_id_foreign` (`user_id`),
  KEY `expenses_base_currency_idx` (`tenant_id`,`company_id`,`base_currency_code`),
  KEY `expenses_cash_in_hand_id_foreign` (`cash_in_hand_id`),
  CONSTRAINT `expenses_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_cash_in_hand_id_foreign` FOREIGN KEY (`cash_in_hand_id`) REFERENCES `cash_in_hands` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expenses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES (3,2,1,1,5,NULL,NULL,NULL,1,'test','test',3100.00,'FSC',1.000000,'FSC',3100.00,3100.00,'bank_transfer',NULL,'2026-12-18',NULL,'[{\"qty\": 5, \"rate\": 500, \"amount\": 2500, \"product_id\": null, \"product_name\": \"test\"}, {\"qty\": 2, \"rate\": 300, \"amount\": 600, \"product_id\": null, \"product_name\": \"test 2\"}]',NULL,NULL,'2026-12-18 09:07:15','2026-12-18 09:08:14'),(4,2,1,1,1,NULL,NULL,1,1,'test','test',5045.00,'FSC',1.000000,'FSC',5045.00,5045.00,'cash_in_hand',NULL,'2026-12-18',NULL,NULL,NULL,NULL,'2026-12-18 10:06:02','2026-12-18 10:06:02');
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_payment_items`
--

DROP TABLE IF EXISTS `finance_payment_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_payment_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `finance_payment_id` bigint unsigned NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(15,3) NOT NULL DEFAULT '1.000',
  `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `finance_payment_items_tenant_id_foreign` (`tenant_id`),
  KEY `finance_payment_items_company_id_foreign` (`company_id`),
  KEY `finance_payment_items_finance_payment_id_foreign` (`finance_payment_id`),
  CONSTRAINT `finance_payment_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payment_items_finance_payment_id_foreign` FOREIGN KEY (`finance_payment_id`) REFERENCES `finance_payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_payment_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_payment_items`
--

LOCK TABLES `finance_payment_items` WRITE;
/*!40000 ALTER TABLE `finance_payment_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `finance_payment_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_payment_notes`
--

DROP TABLE IF EXISTS `finance_payment_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_payment_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `finance_payment_id` bigint unsigned NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `finance_payment_notes_tenant_id_foreign` (`tenant_id`),
  KEY `finance_payment_notes_company_id_foreign` (`company_id`),
  KEY `finance_payment_notes_finance_payment_id_foreign` (`finance_payment_id`),
  KEY `finance_payment_notes_created_by_foreign` (`created_by`),
  CONSTRAINT `finance_payment_notes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payment_notes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payment_notes_finance_payment_id_foreign` FOREIGN KEY (`finance_payment_id`) REFERENCES `finance_payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_payment_notes_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_payment_notes`
--

LOCK TABLES `finance_payment_notes` WRITE;
/*!40000 ALTER TABLE `finance_payment_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `finance_payment_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_payments`
--

DROP TABLE IF EXISTS `finance_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `kind` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `number` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_date` date NOT NULL,
  `method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `customer_id` bigint unsigned DEFAULT NULL,
  `supplier_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `sales_invoice_id` bigint unsigned DEFAULT NULL,
  `product_purchase_id` bigint unsigned DEFAULT NULL,
  `expense_category_id` bigint unsigned DEFAULT NULL,
  `bank_account_id` bigint unsigned DEFAULT NULL,
  `cash_in_hand_id` bigint unsigned DEFAULT NULL,
  `payee_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `withholding_vat_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `withholding_vat_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `withholding_vat_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `withholding_vat_paid_on` date DEFAULT NULL,
  `withholding_vat_bank_account_id` bigint unsigned DEFAULT NULL,
  `withholding_tax_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `withholding_tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `withholding_tax_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `withholding_tax_paid_on` date DEFAULT NULL,
  `withholding_tax_bank_account_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_payments_tenant_id_number_unique` (`tenant_id`,`number`),
  KEY `finance_payments_company_id_foreign` (`company_id`),
  KEY `finance_payments_customer_id_foreign` (`customer_id`),
  KEY `finance_payments_supplier_id_foreign` (`supplier_id`),
  KEY `finance_payments_user_id_foreign` (`user_id`),
  KEY `finance_payments_site_id_foreign` (`site_id`),
  KEY `finance_payments_order_id_foreign` (`order_id`),
  KEY `finance_payments_sales_invoice_id_foreign` (`sales_invoice_id`),
  KEY `finance_payments_product_purchase_id_foreign` (`product_purchase_id`),
  KEY `finance_payments_expense_category_id_foreign` (`expense_category_id`),
  KEY `finance_payments_bank_account_id_foreign` (`bank_account_id`),
  KEY `finance_payments_cash_in_hand_id_foreign` (`cash_in_hand_id`),
  KEY `finance_payments_withholding_vat_bank_account_id_foreign` (`withholding_vat_bank_account_id`),
  KEY `finance_payments_withholding_tax_bank_account_id_foreign` (`withholding_tax_bank_account_id`),
  KEY `finance_payments_confirmed_by_foreign` (`confirmed_by`),
  KEY `finance_payments_created_by_foreign` (`created_by`),
  KEY `finance_payments_tenant_id_company_id_kind_status_index` (`tenant_id`,`company_id`,`kind`,`status`),
  KEY `finance_payments_kind_index` (`kind`),
  KEY `finance_payments_status_index` (`status`),
  CONSTRAINT `finance_payments_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_cash_in_hand_id_foreign` FOREIGN KEY (`cash_in_hand_id`) REFERENCES `cash_in_hands` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_product_purchase_id_foreign` FOREIGN KEY (`product_purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_sales_invoice_id_foreign` FOREIGN KEY (`sales_invoice_id`) REFERENCES `sales_invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_withholding_tax_bank_account_id_foreign` FOREIGN KEY (`withholding_tax_bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_payments_withholding_vat_bank_account_id_foreign` FOREIGN KEY (`withholding_vat_bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_payments`
--

LOCK TABLES `finance_payments` WRITE;
/*!40000 ALTER TABLE `finance_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `finance_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gl_accounts`
--

DROP TABLE IF EXISTS `gl_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gl_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('asset','liability','equity','revenue','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gl_acct_company_code_uq` (`tenant_id`,`company_id`,`code`),
  KEY `gl_accounts_company_id_foreign` (`company_id`),
  CONSTRAINT `gl_accounts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `gl_accounts_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gl_accounts`
--

LOCK TABLES `gl_accounts` WRITE;
/*!40000 ALTER TABLE `gl_accounts` DISABLE KEYS */;
INSERT INTO `gl_accounts` VALUES (1,2,1,'1010','Cash In-Hand','asset',1,'2026-12-18 10:03:26','2026-12-18 10:03:26'),(2,2,1,'1000','Bank Accounts','asset',1,'2026-12-18 10:03:26','2026-12-18 10:03:26'),(3,2,1,'5000','Operating Expenses','expense',1,'2026-12-18 10:06:02','2026-12-18 10:06:02');
/*!40000 ALTER TABLE `gl_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_stocks`
--

DROP TABLE IF EXISTS `inventory_stocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_stocks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `warehouse_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL DEFAULT '0.000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inv_stock_tenant_wh_prod_uq` (`tenant_id`,`warehouse_id`,`product_id`),
  KEY `inventory_stocks_warehouse_id_foreign` (`warehouse_id`),
  KEY `inventory_stocks_product_id_foreign` (`product_id`),
  KEY `inventory_stocks_company_id_foreign` (`company_id`),
  KEY `inventory_stocks_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `inventory_stocks_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_stocks_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_stocks_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_stocks_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_stocks`
--

LOCK TABLES `inventory_stocks` WRITE;
/*!40000 ALTER TABLE `inventory_stocks` DISABLE KEYS */;
INSERT INTO `inventory_stocks` VALUES (1,2,1,1,1,159.000,'2026-12-14 07:17:31','2026-12-16 05:33:42'),(2,2,1,1,2,40.000,'2026-12-16 05:10:38','2026-12-16 05:10:38');
/*!40000 ALTER TABLE `inventory_stocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_settlements`
--

DROP TABLE IF EXISTS `invoice_settlements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_settlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `kind` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'receipt',
  `source_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` bigint unsigned NOT NULL,
  `finance_payment_id` bigint unsigned DEFAULT NULL,
  `credit_debit_note_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `settled_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_settlements_tenant_id_foreign` (`tenant_id`),
  KEY `invoice_settlements_company_id_foreign` (`company_id`),
  KEY `invoice_settlements_finance_payment_id_foreign` (`finance_payment_id`),
  KEY `invoice_settlements_credit_debit_note_id_foreign` (`credit_debit_note_id`),
  KEY `inv_settle_src_idx` (`source_type`,`source_id`),
  CONSTRAINT `invoice_settlements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_settlements_credit_debit_note_id_foreign` FOREIGN KEY (`credit_debit_note_id`) REFERENCES `credit_debit_notes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_settlements_finance_payment_id_foreign` FOREIGN KEY (`finance_payment_id`) REFERENCES `finance_payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_settlements_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_settlements`
--

LOCK TABLES `invoice_settlements` WRITE;
/*!40000 ALTER TABLE `invoice_settlements` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_settlements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
INSERT INTO `jobs` VALUES (1,'default','{\"uuid\":\"4e7e4bbe-a264-45cb-8013-f275ec2a93aa\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:3;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:1;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"812aefac-3249-4e61-8348-192f3143f0bb\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\",\"batchId\":null},\"createdAt\":1797318199,\"delay\":null}',0,NULL,1797318199,1797318199),(2,'default','{\"uuid\":\"46ac4150-d24e-4c17-92ae-80e9e0b0c187\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:3;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:1;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"812aefac-3249-4e61-8348-192f3143f0bb\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\",\"batchId\":null},\"createdAt\":1797318199,\"delay\":null}',0,NULL,1797318199,1797318199),(3,'default','{\"uuid\":\"4869caa3-2b7b-457e-8738-19fe8620ca92\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:1;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"5c31e69a-531f-4f15-88d3-4d6be1418f85\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\",\"batchId\":null},\"createdAt\":1797318199,\"delay\":null}',0,NULL,1797318199,1797318199),(4,'default','{\"uuid\":\"dc1d7db0-357d-4c8b-9bef-541c98007b1d\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:1;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"5c31e69a-531f-4f15-88d3-4d6be1418f85\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\",\"batchId\":null},\"createdAt\":1797318199,\"delay\":null}',0,NULL,1797318199,1797318199),(5,'default','{\"uuid\":\"5ce18fd8-a294-4275-9449-4988564a9648\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:3;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:2;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"e5c752a6-b9ef-4f58-952a-1da8d4b17e44\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\",\"batchId\":null},\"createdAt\":1797318672,\"delay\":null}',0,NULL,1797318672,1797318672),(6,'default','{\"uuid\":\"ba613c66-e175-4f74-a8bd-30626dfb5c59\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:3;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:2;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"e5c752a6-b9ef-4f58-952a-1da8d4b17e44\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\",\"batchId\":null},\"createdAt\":1797318672,\"delay\":null}',0,NULL,1797318672,1797318672),(7,'default','{\"uuid\":\"92ed54ab-777a-491d-936e-d43c91c62819\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:2;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"d6f2a7d9-c026-4af3-90de-ed0d4d331d42\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\",\"batchId\":null},\"createdAt\":1797318672,\"delay\":null}',0,NULL,1797318672,1797318672),(8,'default','{\"uuid\":\"d2054615-fe61-4202-bd13-1cb07fc5d460\",\"displayName\":\"App\\\\Notifications\\\\InvoiceGeneratedNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:46:\\\"App\\\\Notifications\\\\InvoiceGeneratedNotification\\\":2:{s:7:\\\"invoice\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:30:\\\"App\\\\Models\\\\SubscriptionInvoice\\\";s:2:\\\"id\\\";i:2;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:2:\\\"id\\\";s:36:\\\"d6f2a7d9-c026-4af3-90de-ed0d4d331d42\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\",\"batchId\":null},\"createdAt\":1797318672,\"delay\":null}',0,NULL,1797318672,1797318672);
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_entries`
--

DROP TABLE IF EXISTS `journal_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `journal_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `entry_date` date NOT NULL,
  `source_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` bigint unsigned NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `posted_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `je_source_unique` (`tenant_id`,`company_id`,`source_type`,`source_id`),
  KEY `journal_entries_company_id_foreign` (`company_id`),
  KEY `journal_entries_created_by_foreign` (`created_by`),
  CONSTRAINT `journal_entries_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `journal_entries_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `journal_entries_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_entries`
--

LOCK TABLES `journal_entries` WRITE;
/*!40000 ALTER TABLE `journal_entries` DISABLE KEYS */;
INSERT INTO `journal_entries` VALUES (1,2,1,'2026-12-18','cash_in_hand_transaction',5,'Cash given — Cash given','2026-12-18 10:03:26',3,'2026-12-18 10:03:26','2026-12-18 10:03:26'),(2,2,1,'2026-12-18','expense',4,'Expense: test','2026-12-18 10:06:02',3,'2026-12-18 10:06:02','2026-12-18 10:06:02');
/*!40000 ALTER TABLE `journal_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_lines`
--

DROP TABLE IF EXISTS `journal_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `journal_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `journal_entry_id` bigint unsigned NOT NULL,
  `gl_account_id` bigint unsigned NOT NULL,
  `line_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `journal_lines_company_id_foreign` (`company_id`),
  KEY `journal_lines_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `journal_lines_gl_account_id_foreign` (`gl_account_id`),
  KEY `jl_scope_type_idx` (`tenant_id`,`company_id`,`line_type`),
  CONSTRAINT `journal_lines_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `journal_lines_gl_account_id_foreign` FOREIGN KEY (`gl_account_id`) REFERENCES `gl_accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `journal_lines_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `journal_lines_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_lines`
--

LOCK TABLES `journal_lines` WRITE;
/*!40000 ALTER TABLE `journal_lines` DISABLE KEYS */;
INSERT INTO `journal_lines` VALUES (1,2,1,1,1,'cash',1,5000.00,0.00,NULL,'2026-12-18 10:03:26','2026-12-18 10:03:26'),(2,2,1,1,2,'bank',1,0.00,5000.00,NULL,'2026-12-18 10:03:26','2026-12-18 10:03:26'),(3,2,1,2,3,'expense',1,5045.00,0.00,'test','2026-12-18 10:06:02','2026-12-18 10:06:02'),(4,2,1,2,1,'cash',1,0.00,5045.00,NULL,'2026-12-18 10:06:02','2026-12-18 10:06:02');
/*!40000 ALTER TABLE `journal_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_14_103817_create_personal_access_tokens_table',1),(5,'2026_12_14_110001_create_tenants_table',2),(6,'2026_12_14_110002_add_tenant_and_profile_columns_to_users_table',2),(7,'2026_12_14_110003_create_tenant_settings_table',2),(8,'2026_12_14_110004_create_subscription_plans_table',2),(9,'2026_12_14_110005_create_plan_modules_table',2),(10,'2026_12_14_110006_create_plan_limits_table',2),(11,'2026_12_14_110007_create_subscriptions_table',2),(12,'2026_12_14_110008_create_subscription_invoices_table',2),(13,'2026_12_14_110009_create_subscription_payments_table',2),(14,'2026_12_14_110010_create_subscription_histories_table',2),(15,'2026_12_14_110011_create_roles_table',2),(16,'2026_12_14_110012_create_permissions_table',2),(17,'2026_12_14_110013_create_role_permissions_table',2),(18,'2026_12_14_110014_create_user_roles_table',2),(19,'2026_12_14_110015_create_audit_logs_table',2),(20,'2026_12_14_120001_create_platform_settings_table',3),(21,'2026_12_14_120002_create_support_tickets_table',3),(22,'2026_12_14_130001_create_erp_master_tables',4),(23,'2026_12_14_140001_create_erp_transaction_and_finance_tables',5),(24,'2026_12_14_150001_create_warehouse_transfers_table',6),(25,'2026_12_14_160001_create_notifications_table',7),(26,'2026_12_14_170001_create_domains_and_memberships_tables',8),(27,'2026_12_15_000001_create_companies_and_company_memberships_tables',9),(28,'2026_12_15_000002_enhance_erp_master_tables_for_erp_parity',9),(29,'2026_12_15_000003_create_phase_c_inventory_and_operations_tables',9),(30,'2026_12_15_000004_create_phase_d_finance_and_accounting_tables',9),(31,'2026_12_15_100001_upgrade_rbac_for_company_isolation',10),(32,'2026_12_15_200001_phase_1_company_currency_customer_site_enhancements',11),(33,'2026_12_16_000001_phase_2_multi_currency_and_purchase_to_order',12),(34,'2026_12_16_000002_make_purchases_warehouse_id_nullable',13),(35,'2026_12_16_000003_make_wastages_warehouse_id_nullable',13),(36,'2026_12_16_000004_add_expense_category_and_payment_fields_to_expenses',13),(37,'2026_12_16_000005_add_items_notes_attachments_to_expenses',13),(38,'2026_12_16_100001_create_site_stock_transfers_and_balances',14),(39,'2026_12_16_100002_add_base_currency_snapshots_to_operations',15),(40,'2026_12_18_000001_add_invoice_amount_and_item_sort_order_to_sales_invoices',16),(41,'2026_12_19_000001_backfill_company_ownership',17),(42,'2026_12_20_000001_link_expenses_to_cash_in_hand',18);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_custom_product_images`
--

DROP TABLE IF EXISTS `order_custom_product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_custom_product_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `order_custom_product_id` bigint unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_custom_product_images_tenant_id_foreign` (`tenant_id`),
  KEY `order_custom_product_images_company_id_foreign` (`company_id`),
  KEY `order_custom_product_images_order_custom_product_id_foreign` (`order_custom_product_id`),
  CONSTRAINT `order_custom_product_images_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_custom_product_images_order_custom_product_id_foreign` FOREIGN KEY (`order_custom_product_id`) REFERENCES `order_custom_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_custom_product_images_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_custom_product_images`
--

LOCK TABLES `order_custom_product_images` WRITE;
/*!40000 ALTER TABLE `order_custom_product_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_custom_product_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_custom_products`
--

DROP TABLE IF EXISTS `order_custom_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_custom_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `order_id` bigint unsigned NOT NULL,
  `custom_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_details` json DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL DEFAULT '1.000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_custom_products_tenant_id_foreign` (`tenant_id`),
  KEY `order_custom_products_company_id_foreign` (`company_id`),
  KEY `order_custom_products_order_id_foreign` (`order_id`),
  CONSTRAINT `order_custom_products_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_custom_products_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_custom_products_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_custom_products`
--

LOCK TABLES `order_custom_products` WRITE;
/*!40000 ALTER TABLE `order_custom_products` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_custom_products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `supplier_id` bigint unsigned DEFAULT NULL,
  `warehouse_id` bigint unsigned DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `deduct_stock` tinyint(1) NOT NULL DEFAULT '1',
  `deduction_store` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_tenant_id_foreign` (`tenant_id`),
  KEY `order_items_company_id_foreign` (`company_id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  KEY `order_items_supplier_id_foreign` (`supplier_id`),
  KEY `order_items_warehouse_id_foreign` (`warehouse_id`),
  CONSTRAINT `order_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `order_items_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,2,1,1,2,1,1,1.000,360.00,360.00,0,NULL,'approved','2026-12-16 05:10:38','2026-12-16 05:10:38'),(2,2,1,1,2,1,1,5.000,60.00,300.00,0,NULL,'approved','2026-12-16 05:10:38','2026-12-16 05:10:38'),(3,2,1,1,2,1,1,34.000,512.00,17408.00,0,NULL,'approved','2026-12-16 05:10:38','2026-12-16 05:10:38'),(4,2,1,2,2,1,1,1.000,150.00,150.00,0,NULL,'approved','2026-12-17 06:18:12','2026-12-17 06:18:12'),(5,2,1,2,4,1,1,1.000,512.00,512.00,0,NULL,'approved','2026-12-17 06:18:12','2026-12-17 06:18:12'),(6,2,1,2,1,1,1,1.000,360.00,360.00,0,NULL,'approved','2026-12-17 06:18:12','2026-12-17 06:18:12'),(7,2,1,3,2,1,1,1.000,1500.00,1500.00,0,NULL,'outfordelivery','2026-12-18 03:54:54','2026-12-18 04:35:42'),(8,2,1,3,2,1,1,1.000,50.00,50.00,0,NULL,'outfordelivery','2026-12-18 03:54:54','2026-12-18 04:35:42'),(9,2,1,3,3,1,1,1.000,600.00,600.00,0,NULL,'outfordelivery','2026-12-18 03:54:54','2026-12-18 04:35:42'),(12,2,1,4,2,NULL,NULL,1.000,50000.00,50000.00,1,NULL,'pending','2026-12-18 04:33:21','2026-12-18 04:33:21'),(13,2,1,4,4,NULL,NULL,1.000,600.00,600.00,1,NULL,'pending','2026-12-18 04:33:21','2026-12-18 04:33:21');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_return_items`
--

DROP TABLE IF EXISTS `order_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_return_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `order_return_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `ordered_quantity` decimal(15,3) NOT NULL DEFAULT '0.000',
  `return_quantity` decimal(15,3) NOT NULL,
  `unit_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adjust_stock` tinyint(1) NOT NULL DEFAULT '1',
  `stock_location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_return_items_tenant_id_foreign` (`tenant_id`),
  KEY `order_return_items_company_id_foreign` (`company_id`),
  KEY `order_return_items_order_return_id_foreign` (`order_return_id`),
  KEY `order_return_items_order_id_foreign` (`order_id`),
  KEY `order_return_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_return_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_return_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_return_items_order_return_id_foreign` FOREIGN KEY (`order_return_id`) REFERENCES `order_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_return_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `order_return_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_return_items`
--

LOCK TABLES `order_return_items` WRITE;
/*!40000 ALTER TABLE `order_return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_returns`
--

DROP TABLE IF EXISTS `order_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_returns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `warehouse_id` bigint unsigned DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'site_return',
  `date` date NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_returns_tenant_id_foreign` (`tenant_id`),
  KEY `order_returns_company_id_foreign` (`company_id`),
  KEY `order_returns_order_id_foreign` (`order_id`),
  KEY `order_returns_site_id_foreign` (`site_id`),
  KEY `order_returns_warehouse_id_foreign` (`warehouse_id`),
  KEY `order_returns_created_by_foreign` (`created_by`),
  KEY `order_returns_status_index` (`status`),
  CONSTRAINT `order_returns_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_returns_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_returns_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_returns_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_returns_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_returns_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_returns`
--

LOCK TABLES `order_returns` WRITE;
/*!40000 ALTER TABLE `order_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `order_number` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `site_manager_id` bigint unsigned DEFAULT NULL,
  `transport_manager_id` bigint unsigned DEFAULT NULL,
  `generated_purchase_id` bigint unsigned DEFAULT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `priority` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `is_lpo` tinyint(1) NOT NULL DEFAULT '0',
  `is_custom_product` tinyint(1) NOT NULL DEFAULT '0',
  `is_transport` tinyint(1) NOT NULL DEFAULT '0',
  `driver_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vehicle_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `drop_location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `other_charges` decimal(15,2) NOT NULL DEFAULT '0.00',
  `other_charges_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_percent` decimal(5,2) NOT NULL DEFAULT '15.00',
  `total_vat` decimal(15,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(15,6) NOT NULL DEFAULT '1.000000',
  `base_currency_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `base_currency_amount` decimal(15,2) DEFAULT NULL,
  `product_status` json DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `rejected_note` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_tenant_id_order_number_unique` (`tenant_id`,`order_number`),
  KEY `orders_company_id_foreign` (`company_id`),
  KEY `orders_site_id_foreign` (`site_id`),
  KEY `orders_customer_id_foreign` (`customer_id`),
  KEY `orders_site_manager_id_foreign` (`site_manager_id`),
  KEY `orders_transport_manager_id_foreign` (`transport_manager_id`),
  KEY `orders_generated_purchase_id_foreign` (`generated_purchase_id`),
  KEY `orders_created_by_foreign` (`created_by`),
  KEY `orders_tenant_id_company_id_status_index` (`tenant_id`,`company_id`,`status`),
  KEY `orders_status_index` (`status`),
  KEY `orders_is_lpo_index` (`is_lpo`),
  KEY `orders_base_currency_idx` (`tenant_id`,`company_id`,`base_currency_code`),
  CONSTRAINT `orders_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_generated_purchase_id_foreign` FOREIGN KEY (`generated_purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `orders_site_manager_id_foreign` FOREIGN KEY (`site_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `orders_transport_manager_id_foreign` FOREIGN KEY (`transport_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,2,1,'ORD-UEUGOAW4',1,4,NULL,NULL,2,'2026-12-16','approved','normal',0,0,0,NULL,NULL,NULL,18068.00,0.00,NULL,15.00,2710.20,20778.20,'USD',1.000000,NULL,NULL,NULL,'Auto-generated from Purchase #PO-EUOX5W',NULL,3,'2026-12-16 05:10:38','2026-12-16 05:10:38',NULL),(2,2,1,'ORD-QC5LBCSY',5,NULL,NULL,NULL,4,'2026-12-17','approved','normal',0,0,0,NULL,NULL,NULL,1022.00,0.00,NULL,15.00,153.30,1175.30,'FSC',1.000000,'FSC',1175.30,NULL,'Auto-generated from Purchase #PUR-20261217-0001',NULL,3,'2026-12-17 06:18:12','2026-12-17 06:18:12',NULL),(3,2,1,'ORD-N8QHW1YY',5,NULL,NULL,NULL,5,'2026-12-18','outfordelivery','normal',0,0,0,NULL,NULL,NULL,2150.00,450.00,NULL,15.00,322.50,2922.50,'FSC',1.000000,'FSC',2922.50,'{\"custom\": \"outfordelivery\"}','Auto-generated from Purchase #PUR-20261218-0001',NULL,3,'2026-12-18 03:54:54','2026-12-18 04:35:42',NULL),(4,2,1,'ORD-H4LNM7BU',1,3,1,NULL,NULL,'2026-12-18','pending','normal',0,0,0,NULL,NULL,NULL,50600.00,0.00,NULL,15.00,7590.00,58190.00,'FSC',1.000000,'FSC',58190.00,NULL,NULL,NULL,3,'2026-12-18 04:31:05','2026-12-18 04:31:05',NULL);
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `party_ledger_entries`
--

DROP TABLE IF EXISTS `party_ledger_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `party_ledger_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `party_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `party_id` bigint unsigned NOT NULL,
  `credit_debit_note_id` bigint unsigned DEFAULT NULL,
  `entry_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_date` date NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `reference` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `party_ledger_entries_tenant_id_foreign` (`tenant_id`),
  KEY `party_ledger_entries_company_id_foreign` (`company_id`),
  KEY `party_ledger_entries_credit_debit_note_id_foreign` (`credit_debit_note_id`),
  CONSTRAINT `party_ledger_entries_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `party_ledger_entries_credit_debit_note_id_foreign` FOREIGN KEY (`credit_debit_note_id`) REFERENCES `credit_debit_notes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `party_ledger_entries_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `party_ledger_entries`
--

LOCK TABLES `party_ledger_entries` WRITE;
/*!40000 ALTER TABLE `party_ledger_entries` DISABLE KEYS */;
/*!40000 ALTER TABLE `party_ledger_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` enum('platform','tenant') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tenant',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_module_action_scope_unique` (`module`,`action`,`scope`),
  UNIQUE KEY `permissions_slug_unique` (`slug`),
  KEY `permissions_module_index` (`module`),
  KEY `permissions_scope_index` (`scope`)
) ENGINE=InnoDB AUTO_INCREMENT=196 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'tenants','view','View Tenants','platform.tenants.view','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(2,'tenants','create','Create Tenants','platform.tenants.create','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(3,'tenants','edit','Edit Tenants','platform.tenants.edit','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(4,'tenants','delete','Delete Tenants','platform.tenants.delete','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(5,'tenants','approve','Approve Tenants','platform.tenants.approve','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(6,'tenants','export','Export Tenants','platform.tenants.export','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(7,'plans','view','View Plans','platform.plans.view','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(8,'plans','create','Create Plans','platform.plans.create','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(9,'plans','edit','Edit Plans','platform.plans.edit','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(10,'plans','delete','Delete Plans','platform.plans.delete','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(11,'plans','approve','Approve Plans','platform.plans.approve','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(12,'plans','export','Export Plans','platform.plans.export','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(13,'subscriptions','view','View Subscriptions','platform.subscriptions.view','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(14,'subscriptions','create','Create Subscriptions','platform.subscriptions.create','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(15,'subscriptions','edit','Edit Subscriptions','platform.subscriptions.edit','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(16,'subscriptions','delete','Delete Subscriptions','platform.subscriptions.delete','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(17,'subscriptions','approve','Approve Subscriptions','platform.subscriptions.approve','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(18,'subscriptions','export','Export Subscriptions','platform.subscriptions.export','platform',NULL,'2026-12-14 07:12:07','2026-12-14 07:12:07'),(19,'payments','view','View Payments','platform.payments.view','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(20,'payments','create','Create Payments','platform.payments.create','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(21,'payments','edit','Edit Payments','platform.payments.edit','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(22,'payments','delete','Delete Payments','platform.payments.delete','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(23,'payments','approve','Approve Payments','platform.payments.approve','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(24,'payments','export','Export Payments','platform.payments.export','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(25,'invoices','view','View Invoices','platform.invoices.view','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(26,'invoices','create','Create Invoices','platform.invoices.create','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(27,'invoices','edit','Edit Invoices','platform.invoices.edit','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(28,'invoices','delete','Delete Invoices','platform.invoices.delete','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(29,'invoices','approve','Approve Invoices','platform.invoices.approve','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(30,'invoices','export','Export Invoices','platform.invoices.export','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(31,'reports','view','View Reports','platform.reports.view','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(32,'reports','create','Create Reports','platform.reports.create','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(33,'reports','edit','Edit Reports','platform.reports.edit','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(34,'reports','delete','Delete Reports','platform.reports.delete','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(35,'reports','approve','Approve Reports','platform.reports.approve','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(36,'reports','export','Export Reports','platform.reports.export','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(37,'settings','view','View Settings','platform.settings.view','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(38,'settings','create','Create Settings','platform.settings.create','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(39,'settings','edit','Edit Settings','platform.settings.edit','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(40,'settings','delete','Delete Settings','platform.settings.delete','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(41,'settings','approve','Approve Settings','platform.settings.approve','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(42,'settings','export','Export Settings','platform.settings.export','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(43,'support','view','View Support','platform.support.view','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(44,'support','create','Create Support','platform.support.create','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(45,'support','edit','Edit Support','platform.support.edit','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(46,'support','delete','Delete Support','platform.support.delete','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(47,'support','approve','Approve Support','platform.support.approve','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(48,'support','export','Export Support','platform.support.export','platform',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(49,'sites','view','Sites / Projects - View','sites.view','tenant','Allows view on Sites / Projects.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(50,'sites','create','Sites / Projects - Create','sites.create','tenant','Allows create on Sites / Projects.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(51,'sites','edit','Sites / Projects - Edit','sites.edit','tenant','Allows edit on Sites / Projects.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(52,'sites','delete','Sites / Projects - Delete','sites.delete','tenant','Allows delete on Sites / Projects.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(53,'sites','approve','Approve Sites','sites.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(54,'sites','export','Sites / Projects - Export','sites.export','tenant','Allows export on Sites / Projects.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(55,'customers','view','Customers - View','customers.view','tenant','Allows view on Customers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(56,'customers','create','Customers - Create','customers.create','tenant','Allows create on Customers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(57,'customers','edit','Customers - Edit','customers.edit','tenant','Allows edit on Customers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(58,'customers','delete','Customers - Delete','customers.delete','tenant','Allows delete on Customers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(59,'customers','approve','Approve Customers','customers.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(60,'customers','export','Export Customers','customers.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(61,'suppliers','view','Suppliers - View','suppliers.view','tenant','Allows view on Suppliers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(62,'suppliers','create','Suppliers - Create','suppliers.create','tenant','Allows create on Suppliers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(63,'suppliers','edit','Suppliers - Edit','suppliers.edit','tenant','Allows edit on Suppliers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(64,'suppliers','delete','Suppliers - Delete','suppliers.delete','tenant','Allows delete on Suppliers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(65,'suppliers','approve','Approve Suppliers','suppliers.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(66,'suppliers','export','Export Suppliers','suppliers.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(67,'products','view','Products - View','products.view','tenant','Allows view on Products.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(68,'products','create','Products - Create','products.create','tenant','Allows create on Products.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(69,'products','edit','Products - Edit','products.edit','tenant','Allows edit on Products.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(70,'products','delete','Products - Delete','products.delete','tenant','Allows delete on Products.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(71,'products','approve','Approve Products','products.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(72,'products','export','Export Products','products.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(73,'warehouses','view','Warehouses / Stores - View','warehouses.view','tenant','Allows view on Warehouses / Stores.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(74,'warehouses','create','Warehouses / Stores - Create','warehouses.create','tenant','Allows create on Warehouses / Stores.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(75,'warehouses','edit','Edit Warehouses','warehouses.edit','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(76,'warehouses','delete','Warehouses / Stores - Delete','warehouses.delete','tenant','Allows delete on Warehouses / Stores.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(77,'warehouses','approve','Approve Warehouses','warehouses.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(78,'warehouses','export','Export Warehouses','warehouses.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(79,'inventory','view','Inventory & Transfers - View','inventory.view','tenant','Allows view on Inventory & Transfers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(80,'inventory','create','Create Inventory','inventory.create','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(81,'inventory','edit','Inventory & Transfers - Edit','inventory.edit','tenant','Allows edit on Inventory & Transfers.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(82,'inventory','delete','Delete Inventory','inventory.delete','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(83,'inventory','approve','Approve Inventory','inventory.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(84,'inventory','export','Export Inventory','inventory.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(85,'purchases','view','Purchases & Returns - View','purchases.view','tenant','Allows view on Purchases & Returns.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(86,'purchases','create','Purchases & Returns - Create','purchases.create','tenant','Allows create on Purchases & Returns.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(87,'purchases','edit','Purchases & Returns - Edit','purchases.edit','tenant','Allows edit on Purchases & Returns.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(88,'purchases','delete','Purchases & Returns - Delete','purchases.delete','tenant','Allows delete on Purchases & Returns.','2026-12-14 07:12:08','2026-12-18 09:36:15'),(89,'purchases','approve','Purchases & Returns - Approve','purchases.approve','tenant','Allows approve on Purchases & Returns.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(90,'purchases','export','Export Purchases','purchases.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(91,'sales','view','Sales & Returns - View','sales.view','tenant','Allows view on Sales & Returns.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(92,'sales','create','Sales & Returns - Create','sales.create','tenant','Allows create on Sales & Returns.','2026-12-14 07:12:08','2026-12-15 04:49:47'),(93,'sales','edit','Edit Sales','sales.edit','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(94,'sales','delete','Delete Sales','sales.delete','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(95,'sales','approve','Approve Sales','sales.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(96,'sales','export','Export Sales','sales.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(97,'wastage','view','Wastage - View','wastage.view','tenant','Allows view on Wastage.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(98,'wastage','create','Wastage - Create','wastage.create','tenant','Allows create on Wastage.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(99,'wastage','edit','Edit Wastage','wastage.edit','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(100,'wastage','delete','Delete Wastage','wastage.delete','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(101,'wastage','approve','Approve Wastage','wastage.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(102,'wastage','export','Export Wastage','wastage.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(103,'expenses','view','Expenses - View','expenses.view','tenant','Allows view on Expenses.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(104,'expenses','create','Expenses - Create','expenses.create','tenant','Allows create on Expenses.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(105,'expenses','edit','Expenses - Edit','expenses.edit','tenant','Allows edit on Expenses.','2026-12-14 07:12:08','2026-12-18 09:36:15'),(106,'expenses','delete','Expenses - Delete','expenses.delete','tenant','Allows delete on Expenses.','2026-12-14 07:12:08','2026-12-18 09:36:15'),(107,'expenses','approve','Approve Expenses','expenses.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(108,'expenses','export','Export Expenses','expenses.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(109,'accounting','view','View Accounting','accounting.view','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(110,'accounting','create','Create Accounting','accounting.create','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(111,'accounting','edit','Edit Accounting','accounting.edit','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(112,'accounting','delete','Delete Accounting','accounting.delete','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(113,'accounting','approve','Approve Accounting','accounting.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(114,'accounting','export','Export Accounting','accounting.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(115,'payments','view','Payments & Statements - View','payments.view','tenant','Allows view on Payments & Statements.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(116,'payments','create','Payments & Statements - Create','payments.create','tenant','Allows create on Payments & Statements.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(117,'payments','edit','Edit Payments','payments.edit','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(118,'payments','delete','Payments & Statements - Delete','payments.delete','tenant','Allows delete on Payments & Statements.','2026-12-14 07:12:08','2026-12-18 09:36:15'),(119,'payments','approve','Approve Payments','payments.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(120,'payments','export','Export Payments','payments.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(121,'budgets','view','View Budgets','budgets.view','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(122,'budgets','create','Create Budgets','budgets.create','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(123,'budgets','edit','Edit Budgets','budgets.edit','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(124,'budgets','delete','Delete Budgets','budgets.delete','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(125,'budgets','approve','Approve Budgets','budgets.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(126,'budgets','export','Export Budgets','budgets.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(127,'reports','view','Reports & Analytics - View','reports.view','tenant','Allows view on Reports & Analytics.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(128,'reports','create','Create Reports','reports.create','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(129,'reports','edit','Edit Reports','reports.edit','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(130,'reports','delete','Delete Reports','reports.delete','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(131,'reports','approve','Approve Reports','reports.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(132,'reports','export','Reports & Analytics - Export','reports.export','tenant','Allows export on Reports & Analytics.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(133,'users','view','Users - View','users.view','tenant','Allows view on Users.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(134,'users','create','Users - Create','users.create','tenant','Allows create on Users.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(135,'users','edit','Users - Edit','users.edit','tenant','Allows edit on Users.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(136,'users','delete','Users - Delete','users.delete','tenant','Allows delete on Users.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(137,'users','approve','Approve Users','users.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(138,'users','export','Export Users','users.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(139,'roles','view','Roles & Permissions - View','roles.view','tenant','Allows view on Roles & Permissions.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(140,'roles','create','Roles & Permissions - Create','roles.create','tenant','Allows create on Roles & Permissions.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(141,'roles','edit','Roles & Permissions - Edit','roles.edit','tenant','Allows edit on Roles & Permissions.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(142,'roles','delete','Roles & Permissions - Delete','roles.delete','tenant','Allows delete on Roles & Permissions.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(143,'roles','approve','Approve Roles','roles.approve','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(144,'roles','export','Export Roles','roles.export','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(145,'settings','view','Company Settings - View','settings.view','tenant','Allows view on Company Settings.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(146,'settings','create','Create Settings','settings.create','tenant',NULL,'2026-12-14 07:12:08','2026-12-14 07:12:08'),(147,'settings','edit','Company Settings - Edit','settings.edit','tenant','Allows edit on Company Settings.','2026-12-14 07:12:08','2026-12-15 04:49:48'),(148,'settings','delete','Delete Settings','settings.delete','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(149,'settings','approve','Approve Settings','settings.approve','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(150,'settings','export','Export Settings','settings.export','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(151,'billing','view','View Billing','billing.view','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(152,'billing','create','Create Billing','billing.create','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(153,'billing','edit','Edit Billing','billing.edit','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(154,'billing','delete','Delete Billing','billing.delete','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(155,'billing','approve','Approve Billing','billing.approve','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(156,'billing','export','Export Billing','billing.export','tenant',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(157,'dashboard','view','Dashboard - View','dashboard.view','tenant','Allows view on Dashboard.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(158,'site_budgets','view','Site Budgets - View','site_budgets.view','tenant','Allows view on Site Budgets.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(159,'site_budgets','create','Site Budgets - Create','site_budgets.create','tenant','Allows create on Site Budgets.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(160,'site_budgets','edit','Site Budgets - Edit','site_budgets.edit','tenant','Allows edit on Site Budgets.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(161,'materials','view','Materials - View','materials.view','tenant','Allows view on Materials.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(162,'materials','create','Materials - Create','materials.create','tenant','Allows create on Materials.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(163,'materials','edit','Materials - Edit','materials.edit','tenant','Allows edit on Materials.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(164,'materials','delete','Materials - Delete','materials.delete','tenant','Allows delete on Materials.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(165,'categories','view','Categories - View','categories.view','tenant','Allows view on Categories.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(166,'categories','create','Categories - Create','categories.create','tenant','Allows create on Categories.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(167,'categories','delete','Categories - Delete','categories.delete','tenant','Allows delete on Categories.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(168,'units','view','Units - View','units.view','tenant','Allows view on Units.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(169,'units','create','Units - Create','units.create','tenant','Allows create on Units.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(170,'units','delete','Units - Delete','units.delete','tenant','Allows delete on Units.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(171,'orders','view','Orders & LPOs - View','orders.view','tenant','Allows view on Orders & LPOs.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(172,'orders','create','Orders & LPOs - Create','orders.create','tenant','Allows create on Orders & LPOs.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(173,'orders','edit','Orders & LPOs - Edit','orders.edit','tenant','Allows edit on Orders & LPOs.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(174,'orders','delete','Orders & LPOs - Delete','orders.delete','tenant','Allows delete on Orders & LPOs.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(175,'orders','approve','Orders & LPOs - Approve','orders.approve','tenant','Allows approve on Orders & LPOs.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(176,'orders','reject','Orders & LPOs - Reject','orders.reject','tenant','Allows reject on Orders & LPOs.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(177,'invoices','view','Invoices - View','invoices.view','tenant','Allows view on Invoices.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(178,'invoices','create','Invoices - Create','invoices.create','tenant','Allows create on Invoices.','2026-12-15 04:49:47','2026-12-15 04:49:47'),(179,'invoices','approve','Invoices - Approve','invoices.approve','tenant','Allows approve on Invoices.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(180,'invoices','export','Invoices - Export','invoices.export','tenant','Allows export on Invoices.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(181,'accounts','view','Accounts & Bank - View','accounts.view','tenant','Allows view on Accounts & Bank.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(182,'accounts','create','Accounts & Bank - Create','accounts.create','tenant','Allows create on Accounts & Bank.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(183,'accounts','edit','Accounts & Bank - Edit','accounts.edit','tenant','Allows edit on Accounts & Bank.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(184,'accounts','approve','Accounts & Bank - Approve','accounts.approve','tenant','Allows approve on Accounts & Bank.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(185,'roles','assign_permissions','Roles & Permissions - Assign Permissions','roles.assign_permissions','tenant','Allows assign_permissions on Roles & Permissions.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(186,'companies','view','Operating Companies - View','companies.view','tenant','Allows view on Operating Companies.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(187,'companies','create','Operating Companies - Create','companies.create','tenant','Allows create on Operating Companies.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(188,'companies','edit','Operating Companies - Edit','companies.edit','tenant','Allows edit on Operating Companies.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(189,'companies','delete','Operating Companies - Delete','companies.delete','tenant','Allows delete on Operating Companies.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(190,'support','view','Support Tickets - View','support.view','tenant','Allows view on Support Tickets.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(191,'support','create','Support Tickets - Create','support.create','tenant','Allows create on Support Tickets.','2026-12-15 04:49:48','2026-12-15 04:49:48'),(192,'site_budgets','delete','Site Budgets - Delete','site_budgets.delete','tenant','Allows delete on Site Budgets.','2026-12-18 09:36:15','2026-12-18 09:36:15'),(193,'invoices','edit','Invoices - Edit','invoices.edit','tenant','Allows edit on Invoices.','2026-12-18 09:36:15','2026-12-18 09:36:15'),(194,'invoices','delete','Invoices - Delete','invoices.delete','tenant','Allows delete on Invoices.','2026-12-18 09:36:15','2026-12-18 09:36:15'),(195,'accounts','delete','Accounts & Bank - Delete','accounts.delete','tenant','Allows delete on Accounts & Bank.','2026-12-18 09:36:15','2026-12-18 09:36:15');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plan_limits`
--

DROP TABLE IF EXISTS `plan_limits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plan_limits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `limit_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `limit_value` bigint NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_limits_plan_id_limit_key_unique` (`plan_id`,`limit_key`),
  CONSTRAINT `plan_limits_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plan_limits`
--

LOCK TABLES `plan_limits` WRITE;
/*!40000 ALTER TABLE `plan_limits` DISABLE KEYS */;
INSERT INTO `plan_limits` VALUES (1,1,'max_users',5,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(2,1,'max_sites',3,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(3,1,'storage_mb',1024,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(4,2,'max_users',-1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(5,2,'max_sites',-1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(6,2,'storage_mb',-1,'2026-12-14 07:12:09','2026-12-14 07:12:09');
/*!40000 ALTER TABLE `plan_limits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plan_modules`
--

DROP TABLE IF EXISTS `plan_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plan_modules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `module_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_modules_plan_id_module_key_unique` (`plan_id`,`module_key`),
  KEY `plan_modules_module_key_is_enabled_index` (`module_key`,`is_enabled`),
  CONSTRAINT `plan_modules_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plan_modules`
--

LOCK TABLES `plan_modules` WRITE;
/*!40000 ALTER TABLE `plan_modules` DISABLE KEYS */;
INSERT INTO `plan_modules` VALUES (1,1,'sites',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(2,1,'customers',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(3,1,'suppliers',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(4,1,'products',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(5,1,'warehouses',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(6,1,'inventory',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(7,1,'purchases',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(8,1,'sales',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(9,2,'sites',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(10,2,'customers',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(11,2,'suppliers',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(12,2,'products',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(13,2,'warehouses',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(14,2,'inventory',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(15,2,'purchases',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(16,2,'sales',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(17,2,'wastage',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(18,2,'expenses',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(19,2,'accounting',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(20,2,'payments',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(21,2,'budgets',1,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(22,2,'reports',1,'2026-12-14 07:12:09','2026-12-14 07:12:09');
/*!40000 ALTER TABLE `plan_modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `platform_settings`
--

DROP TABLE IF EXISTS `platform_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `platform_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `type` enum('string','integer','boolean','json') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_settings_group_key_unique` (`group`,`key`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `platform_settings`
--

LOCK TABLES `platform_settings` WRITE;
/*!40000 ALTER TABLE `platform_settings` DISABLE KEYS */;
INSERT INTO `platform_settings` VALUES (1,'general','platform_name','Deepcoder Pvt Ltd','string','2026-12-14 09:39:23','2026-12-15 01:04:23'),(2,'general','support_email','support@example.com','string','2026-12-14 09:39:23','2026-12-14 09:39:23'),(3,'billing','default_currency','IND','string','2026-12-14 09:39:23','2026-12-14 23:24:06'),(4,'billing','invoice_prefix','INV','string','2026-12-14 09:39:23','2026-12-14 09:39:23'),(5,'billing','tax_rate','0','string','2026-12-14 09:39:23','2026-12-14 09:39:23'),(6,'subscription','default_trial_days','14','integer','2026-12-14 09:39:23','2026-12-14 09:39:23'),(7,'general','contact_phone','','string','2026-12-15 01:04:23','2026-12-15 01:04:23'),(8,'general','contact_address','','string','2026-12-15 01:04:23','2026-12-15 01:04:23'),(9,'general','timezone','UTC','string','2026-12-15 01:04:23','2026-12-15 01:04:23'),(10,'notifications','notify_on_payment','1','boolean','2026-12-15 01:04:23','2026-12-15 01:04:23'),(11,'notifications','notify_on_ticket','1','boolean','2026-12-15 01:04:23','2026-12-15 01:04:23'),(12,'general','platform_logo','platform/logo/5cb9de2d-4d8e-47d2-ac05-3653631e5d86.jpg','string','2026-12-15 01:05:26','2026-12-15 01:05:37');
/*!40000 ALTER TABLE `platform_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_images`
--

DROP TABLE IF EXISTS `product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_images_tenant_id_foreign` (`tenant_id`),
  KEY `product_images_company_id_foreign` (`company_id`),
  KEY `product_images_product_id_foreign` (`product_id`),
  CONSTRAINT `product_images_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_images_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_images_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_images`
--

LOCK TABLES `product_images` WRITE;
/*!40000 ALTER TABLE `product_images` DISABLE KEYS */;
INSERT INTO `product_images` VALUES (3,2,1,2,'tenants/2/products/2/NzVmmfceZfE6fqzO3GvrKkMuW533xEDLIwFDL1rK.png',1,1,'2026-12-15 07:24:49','2026-12-15 07:24:49'),(4,2,1,4,'tenants/2/products/4/DeAPvMRGSrbhPh2Matlo93XGm6B5OFNhhggy2x7V.png',1,1,'2026-12-17 00:33:14','2026-12-17 00:33:14');
/*!40000 ALTER TABLE `product_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_materials`
--

DROP TABLE IF EXISTS `product_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_materials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `material_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL DEFAULT '0.000',
  `unit_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_materials_product_id_material_id_unique` (`product_id`,`material_id`),
  KEY `product_materials_tenant_id_foreign` (`tenant_id`),
  KEY `product_materials_company_id_foreign` (`company_id`),
  KEY `product_materials_material_id_foreign` (`material_id`),
  CONSTRAINT `product_materials_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_materials_material_id_foreign` FOREIGN KEY (`material_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_materials_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_materials_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_materials`
--

LOCK TABLES `product_materials` WRITE;
/*!40000 ALTER TABLE `product_materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `category_id` bigint unsigned DEFAULT NULL,
  `unit_id` bigint unsigned DEFAULT NULL,
  `purchase_unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conversion_rate` decimal(15,4) NOT NULL DEFAULT '1.0000',
  `store` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'both',
  `store_manager_id` bigint unsigned DEFAULT NULL,
  `sku` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'product',
  `is_product` tinyint NOT NULL DEFAULT '1',
  `purchase_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `selling_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `reorder_level` decimal(15,3) NOT NULL DEFAULT '0.000',
  `low_stock_threshold` int NOT NULL DEFAULT '0',
  `store_stock_settings` json DEFAULT NULL,
  `available_qty` decimal(15,3) NOT NULL DEFAULT '0.000',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_tenant_id_sku_unique` (`tenant_id`,`sku`),
  KEY `products_category_id_foreign` (`category_id`),
  KEY `products_unit_id_foreign` (`unit_id`),
  KEY `products_tenant_id_name_index` (`tenant_id`,`name`),
  KEY `products_is_active_index` (`is_active`),
  KEY `products_company_id_foreign` (`company_id`),
  KEY `products_tenant_company_idx` (`tenant_id`,`company_id`),
  KEY `products_store_manager_id_foreign` (`store_manager_id`),
  KEY `products_is_product_index` (`is_product`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_store_manager_id_foreign` FOREIGN KEY (`store_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `products_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,2,1,1,1,NULL,1.0000,'both',NULL,'CEM-OPC53','OPC 53 Grade Cement','product',1,360.00,410.00,50.000,0,NULL,0.000,1,NULL,'2026-12-14 07:17:31','2026-12-14 07:17:31',NULL),(2,2,1,1,1,NULL,1.0000,'both',NULL,'PRD-KCPAIN','Skyline Residency Tower A','product',1,0.00,0.00,0.000,0,'[]',0.000,1,NULL,'2026-12-15 07:16:13','2026-12-15 07:16:13',NULL),(3,2,1,3,1,NULL,1.0000,'both',NULL,'PRD-KCPAIN1','Warehouse Role','product',1,1.00,1.00,0.000,0,'[]',0.000,1,NULL,'2026-12-16 04:47:36','2026-12-16 04:47:36',NULL),(4,2,1,3,1,NULL,1.0000,'both',NULL,'PRD-CEV6JH','Skyline Residency Tower A','product',1,512.00,512.00,0.000,0,'[]',50.000,1,NULL,'2026-12-17 00:33:14','2026-12-17 05:31:41',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_items`
--

DROP TABLE IF EXISTS `purchase_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `purchase_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `line_total` decimal(15,2) NOT NULL,
  `stock_location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_items_purchase_id_foreign` (`purchase_id`),
  KEY `purchase_items_product_id_foreign` (`product_id`),
  KEY `purchase_items_company_id_foreign` (`company_id`),
  KEY `purchase_items_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `purchase_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `purchase_items_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_items`
--

LOCK TABLES `purchase_items` WRITE;
/*!40000 ALTER TABLE `purchase_items` DISABLE KEYS */;
INSERT INTO `purchase_items` VALUES (1,2,1,1,1,200.000,360.00,72000.00,NULL,'2026-12-14 07:17:31','2026-12-14 07:17:31'),(2,2,1,2,2,1.000,360.00,360.00,NULL,'2026-12-16 05:10:38','2026-12-16 05:10:38'),(3,2,1,2,2,5.000,60.00,300.00,NULL,'2026-12-16 05:10:38','2026-12-16 05:10:38'),(4,2,1,2,2,34.000,512.00,17408.00,NULL,'2026-12-16 05:10:38','2026-12-16 05:10:38'),(8,2,1,4,2,1.000,150.00,150.00,NULL,'2026-12-17 06:18:11','2026-12-17 06:18:11'),(9,2,1,4,4,1.000,512.00,512.00,NULL,'2026-12-17 06:18:12','2026-12-17 06:18:12'),(10,2,1,4,1,1.000,360.00,360.00,NULL,'2026-12-17 06:18:12','2026-12-17 06:18:12'),(11,2,1,5,2,1.000,1500.00,1500.00,NULL,'2026-12-18 03:54:54','2026-12-18 03:54:54'),(12,2,1,5,2,1.000,50.00,50.00,NULL,'2026-12-18 03:54:54','2026-12-18 03:54:54'),(13,2,1,5,3,1.000,600.00,600.00,NULL,'2026-12-18 03:54:54','2026-12-18 03:54:54');
/*!40000 ALTER TABLE `purchase_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_returns`
--

DROP TABLE IF EXISTS `purchase_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_returns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchase_id` bigint unsigned DEFAULT NULL,
  `supplier_id` bigint unsigned NOT NULL,
  `warehouse_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `return_date` date NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_returns_tenant_id_reference_no_unique` (`tenant_id`,`reference_no`),
  KEY `purchase_returns_purchase_id_foreign` (`purchase_id`),
  KEY `purchase_returns_supplier_id_foreign` (`supplier_id`),
  KEY `purchase_returns_warehouse_id_foreign` (`warehouse_id`),
  KEY `purchase_returns_product_id_foreign` (`product_id`),
  KEY `purchase_returns_company_id_foreign` (`company_id`),
  KEY `purchase_returns_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `purchase_returns_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_returns_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `purchase_returns_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_returns_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `purchase_returns_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_returns_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_returns`
--

LOCK TABLES `purchase_returns` WRITE;
/*!40000 ALTER TABLE `purchase_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchases`
--

DROP TABLE IF EXISTS `purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` bigint unsigned NOT NULL,
  `warehouse_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `generated_order_id` bigint unsigned DEFAULT NULL,
  `purchase_date` date NOT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `other_charges` decimal(15,2) NOT NULL DEFAULT '0.00',
  `other_charges_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_percent` decimal(5,2) NOT NULL DEFAULT '15.00',
  `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `exchange_rate` decimal(15,6) NOT NULL DEFAULT '1.000000',
  `base_currency_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `base_currency_amount` decimal(15,2) DEFAULT NULL,
  `status` enum('draft','received','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchases_tenant_id_reference_no_unique` (`tenant_id`,`reference_no`),
  KEY `purchases_supplier_id_foreign` (`supplier_id`),
  KEY `purchases_warehouse_id_foreign` (`warehouse_id`),
  KEY `purchases_site_id_foreign` (`site_id`),
  KEY `purchases_created_by_foreign` (`created_by`),
  KEY `purchases_status_index` (`status`),
  KEY `purchases_company_id_foreign` (`company_id`),
  KEY `purchases_tenant_company_idx` (`tenant_id`,`company_id`),
  KEY `purchases_generated_order_id_foreign` (`generated_order_id`),
  KEY `purchases_base_currency_idx` (`tenant_id`,`company_id`,`base_currency_code`),
  CONSTRAINT `purchases_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchases_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchases_generated_order_id_foreign` FOREIGN KEY (`generated_order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchases_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchases_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `purchases_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchases_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchases`
--

LOCK TABLES `purchases` WRITE;
/*!40000 ALTER TABLE `purchases` DISABLE KEYS */;
INSERT INTO `purchases` VALUES (1,2,1,'PO-2026-001',1,1,1,NULL,'2026-12-14',72000.00,0.00,NULL,15.00,0.00,72000.00,'USD',1.000000,NULL,NULL,'received',NULL,3,'2026-12-14 07:17:31','2026-12-14 07:17:31',NULL),(2,2,1,'PO-EUOX5W',1,1,1,1,'2026-12-16',18068.00,0.00,NULL,15.00,2710.20,20778.20,'USD',1.000000,NULL,NULL,'received',NULL,3,'2026-12-16 05:10:38','2026-12-16 05:10:38',NULL),(4,2,1,'PUR-20261217-0001',1,1,5,2,'2026-12-17',1022.00,0.00,NULL,15.00,153.30,1175.30,'FSC',1.000000,'FSC',1175.30,'received',NULL,3,'2026-12-17 06:18:11','2026-12-17 06:18:12',NULL),(5,2,1,'PUR-20261218-0001',1,1,5,3,'2026-12-18',2150.00,450.00,NULL,15.00,322.50,2922.50,'FSC',1.000000,'FSC',2922.50,'received','test',3,'2026-12-18 03:54:54','2026-12-18 03:54:54',NULL);
/*!40000 ALTER TABLE `purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_permissions_role_id_permission_id_unique` (`role_id`,`permission_id`),
  KEY `role_permissions_permission_id_foreign` (`permission_id`),
  CONSTRAINT `role_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=191 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,6,49,'2026-12-14 07:12:09'),(2,6,50,'2026-12-14 07:12:09'),(3,6,51,'2026-12-14 07:12:09'),(4,6,52,'2026-12-14 07:12:09'),(5,6,53,'2026-12-14 07:12:09'),(6,6,54,'2026-12-14 07:12:09'),(7,6,55,'2026-12-14 07:12:09'),(8,6,56,'2026-12-14 07:12:09'),(9,6,57,'2026-12-14 07:12:09'),(10,6,58,'2026-12-14 07:12:09'),(11,6,59,'2026-12-14 07:12:09'),(12,6,60,'2026-12-14 07:12:09'),(13,6,61,'2026-12-14 07:12:09'),(14,6,62,'2026-12-14 07:12:09'),(15,6,63,'2026-12-14 07:12:09'),(16,6,64,'2026-12-14 07:12:09'),(17,6,65,'2026-12-14 07:12:09'),(18,6,66,'2026-12-14 07:12:09'),(19,6,67,'2026-12-14 07:12:09'),(20,6,68,'2026-12-14 07:12:09'),(21,6,69,'2026-12-14 07:12:09'),(22,6,70,'2026-12-14 07:12:09'),(23,6,71,'2026-12-14 07:12:09'),(24,6,72,'2026-12-14 07:12:09'),(25,6,73,'2026-12-14 07:12:09'),(26,6,74,'2026-12-14 07:12:09'),(27,6,75,'2026-12-14 07:12:09'),(28,6,76,'2026-12-14 07:12:09'),(29,6,77,'2026-12-14 07:12:09'),(30,6,78,'2026-12-14 07:12:09'),(31,6,79,'2026-12-14 07:12:09'),(32,6,80,'2026-12-14 07:12:09'),(33,6,81,'2026-12-14 07:12:09'),(34,6,82,'2026-12-14 07:12:09'),(35,6,83,'2026-12-14 07:12:09'),(36,6,84,'2026-12-14 07:12:09'),(37,6,85,'2026-12-14 07:12:09'),(38,6,86,'2026-12-14 07:12:09'),(39,6,87,'2026-12-14 07:12:09'),(40,6,88,'2026-12-14 07:12:09'),(41,6,89,'2026-12-14 07:12:09'),(42,6,90,'2026-12-14 07:12:09'),(43,6,91,'2026-12-14 07:12:09'),(44,6,92,'2026-12-14 07:12:09'),(45,6,93,'2026-12-14 07:12:09'),(46,6,94,'2026-12-14 07:12:09'),(47,6,95,'2026-12-14 07:12:09'),(48,6,96,'2026-12-14 07:12:09'),(49,6,97,'2026-12-14 07:12:09'),(50,6,98,'2026-12-14 07:12:09'),(51,6,99,'2026-12-14 07:12:09'),(52,6,100,'2026-12-14 07:12:09'),(53,6,101,'2026-12-14 07:12:09'),(54,6,102,'2026-12-14 07:12:09'),(55,6,103,'2026-12-14 07:12:09'),(56,6,104,'2026-12-14 07:12:09'),(57,6,105,'2026-12-14 07:12:09'),(58,6,106,'2026-12-14 07:12:09'),(59,6,107,'2026-12-14 07:12:09'),(60,6,108,'2026-12-14 07:12:09'),(61,6,109,'2026-12-14 07:12:09'),(62,6,110,'2026-12-14 07:12:09'),(63,6,111,'2026-12-14 07:12:09'),(64,6,112,'2026-12-14 07:12:09'),(65,6,113,'2026-12-14 07:12:09'),(66,6,114,'2026-12-14 07:12:09'),(67,6,115,'2026-12-14 07:12:09'),(68,6,116,'2026-12-14 07:12:09'),(69,6,117,'2026-12-14 07:12:09'),(70,6,118,'2026-12-14 07:12:09'),(71,6,119,'2026-12-14 07:12:09'),(72,6,120,'2026-12-14 07:12:09'),(73,6,121,'2026-12-14 07:12:09'),(74,6,122,'2026-12-14 07:12:09'),(75,6,123,'2026-12-14 07:12:09'),(76,6,124,'2026-12-14 07:12:09'),(77,6,125,'2026-12-14 07:12:09'),(78,6,126,'2026-12-14 07:12:09'),(79,6,127,'2026-12-14 07:12:09'),(80,6,128,'2026-12-14 07:12:09'),(81,6,129,'2026-12-14 07:12:09'),(82,6,130,'2026-12-14 07:12:09'),(83,6,131,'2026-12-14 07:12:09'),(84,6,132,'2026-12-14 07:12:09'),(85,6,133,'2026-12-14 07:12:09'),(86,6,134,'2026-12-14 07:12:09'),(87,6,135,'2026-12-14 07:12:09'),(88,6,136,'2026-12-14 07:12:09'),(89,6,137,'2026-12-14 07:12:09'),(90,6,138,'2026-12-14 07:12:09'),(91,6,139,'2026-12-14 07:12:09'),(92,6,140,'2026-12-14 07:12:09'),(93,6,141,'2026-12-14 07:12:09'),(94,6,142,'2026-12-14 07:12:09'),(95,6,143,'2026-12-14 07:12:09'),(96,6,144,'2026-12-14 07:12:09'),(97,6,145,'2026-12-14 07:12:09'),(98,6,146,'2026-12-14 07:12:09'),(99,6,147,'2026-12-14 07:12:09'),(100,6,148,'2026-12-14 07:12:09'),(101,6,149,'2026-12-14 07:12:09'),(102,6,150,'2026-12-14 07:12:09'),(103,6,151,'2026-12-14 07:12:09'),(104,6,152,'2026-12-14 07:12:09'),(105,6,153,'2026-12-14 07:12:09'),(106,6,154,'2026-12-14 07:12:09'),(107,6,155,'2026-12-14 07:12:09'),(108,6,156,'2026-12-14 07:12:09'),(109,8,157,'2026-12-15 04:56:43'),(110,8,49,'2026-12-15 04:56:43'),(111,8,50,'2026-12-15 04:56:43'),(112,8,51,'2026-12-15 04:56:43'),(113,8,52,'2026-12-15 04:56:43'),(114,8,53,'2026-12-15 04:56:43'),(115,8,54,'2026-12-15 04:56:43'),(116,8,55,'2026-12-15 04:56:43'),(117,8,56,'2026-12-15 04:56:43'),(118,8,57,'2026-12-15 04:56:43'),(119,8,58,'2026-12-15 04:56:43'),(120,8,59,'2026-12-15 04:56:43'),(121,8,60,'2026-12-15 04:56:43'),(122,8,61,'2026-12-15 04:56:43'),(123,8,62,'2026-12-15 04:56:43'),(124,8,63,'2026-12-15 04:56:43'),(125,8,64,'2026-12-15 04:56:43'),(126,8,65,'2026-12-15 04:56:43'),(127,8,66,'2026-12-15 04:56:43'),(128,8,67,'2026-12-15 04:56:43'),(129,8,68,'2026-12-15 04:56:43'),(130,8,69,'2026-12-15 04:56:43'),(131,8,70,'2026-12-15 04:56:43'),(132,8,71,'2026-12-15 04:56:43'),(133,8,72,'2026-12-15 04:56:43'),(134,8,161,'2026-12-15 04:56:43'),(135,8,162,'2026-12-15 04:56:43'),(136,8,163,'2026-12-15 04:56:43'),(137,8,164,'2026-12-15 04:56:43'),(138,8,165,'2026-12-15 04:56:43'),(139,8,166,'2026-12-15 04:56:43'),(140,8,167,'2026-12-15 04:56:43'),(141,8,168,'2026-12-15 04:56:43'),(142,8,169,'2026-12-15 04:56:43'),(143,8,170,'2026-12-15 04:56:43'),(144,8,73,'2026-12-15 04:56:43'),(145,8,74,'2026-12-15 04:56:43'),(146,8,75,'2026-12-15 04:56:43'),(147,8,76,'2026-12-15 04:56:43'),(148,8,77,'2026-12-15 04:56:43'),(149,8,78,'2026-12-15 04:56:43'),(150,8,79,'2026-12-15 04:56:43'),(151,8,80,'2026-12-15 04:56:43'),(152,8,81,'2026-12-15 04:56:43'),(153,8,82,'2026-12-15 04:56:43'),(154,8,83,'2026-12-15 04:56:43'),(155,8,84,'2026-12-15 04:56:43'),(156,8,85,'2026-12-15 04:56:43'),(157,8,86,'2026-12-15 04:56:43'),(158,8,87,'2026-12-15 04:56:43'),(159,8,88,'2026-12-15 04:56:43'),(160,8,89,'2026-12-15 04:56:43'),(161,8,90,'2026-12-15 04:56:43'),(162,8,171,'2026-12-15 04:56:43'),(163,8,172,'2026-12-15 04:56:43'),(164,8,173,'2026-12-15 04:56:43'),(165,8,174,'2026-12-15 04:56:43'),(166,8,175,'2026-12-15 04:56:43'),(167,8,176,'2026-12-15 04:56:43'),(168,8,91,'2026-12-15 04:56:43'),(169,8,92,'2026-12-15 04:56:43'),(170,8,93,'2026-12-15 04:56:43'),(171,8,94,'2026-12-15 04:56:43'),(172,8,95,'2026-12-15 04:56:43'),(173,8,96,'2026-12-15 04:56:43'),(174,8,177,'2026-12-15 04:56:43'),(175,8,178,'2026-12-15 04:56:43'),(176,8,179,'2026-12-15 04:56:43'),(177,8,180,'2026-12-15 04:56:43'),(178,7,157,'2026-12-15 05:15:52'),(179,7,161,'2026-12-15 05:15:52'),(180,7,162,'2026-12-15 05:15:52'),(181,7,163,'2026-12-15 05:15:52'),(182,7,164,'2026-12-15 05:15:52'),(183,7,165,'2026-12-15 05:15:52'),(184,7,166,'2026-12-15 05:15:52'),(185,7,167,'2026-12-15 05:15:52'),(186,7,168,'2026-12-15 05:15:52'),(187,7,169,'2026-12-15 05:15:52'),(188,7,170,'2026-12-15 05:15:52'),(189,7,145,'2026-12-15 05:15:52'),(190,7,147,'2026-12-15 05:15:52');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned DEFAULT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_company_id_slug_unique` (`company_id`,`slug`),
  KEY `roles_tenant_id_is_system_index` (`tenant_id`,`is_system`),
  KEY `roles_created_by_foreign` (`created_by`),
  KEY `roles_tenant_id_idx` (`tenant_id`),
  KEY `roles_company_id_status_idx` (`company_id`,`status`),
  CONSTRAINT `roles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `roles_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `roles_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,1,NULL,'Company Admin','company-admin','Full access to company workspace',1,'active',NULL,'2026-12-14 07:02:05','2026-12-14 07:02:05'),(2,1,NULL,'Manager','manager',NULL,1,'active',NULL,'2026-12-14 07:02:05','2026-12-14 07:02:05'),(3,1,NULL,'Accountant','accountant',NULL,1,'active',NULL,'2026-12-14 07:02:05','2026-12-14 07:02:05'),(4,1,NULL,'Site Manager','site-manager',NULL,1,'active',NULL,'2026-12-14 07:02:05','2026-12-14 07:02:05'),(5,1,NULL,'Store Manager','store-manager',NULL,1,'active',NULL,'2026-12-14 07:02:05','2026-12-14 07:02:05'),(6,2,1,'Company Admin','company-admin','Full access to company workspace',1,'active',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(7,2,1,'Manager','manager',NULL,1,'active',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(8,2,1,'Accountant','accountant',NULL,1,'active',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(9,2,1,'Site Manager','site-manager',NULL,1,'active',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09'),(10,2,1,'Store Manager','store-manager',NULL,1,'active',NULL,'2026-12-14 07:12:09','2026-12-14 07:12:09');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sale_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `sale_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `line_total` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_items_sale_id_foreign` (`sale_id`),
  KEY `sale_items_product_id_foreign` (`product_id`),
  KEY `sale_items_company_id_foreign` (`company_id`),
  KEY `sale_items_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `sale_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sale_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (1,2,1,1,1,40.000,410.00,16400.00,'2026-12-14 07:17:31','2026-12-14 07:17:31');
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_returns`
--

DROP TABLE IF EXISTS `sale_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sale_returns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sale_id` bigint unsigned DEFAULT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `warehouse_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `return_date` date NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sale_returns_tenant_id_reference_no_unique` (`tenant_id`,`reference_no`),
  KEY `sale_returns_sale_id_foreign` (`sale_id`),
  KEY `sale_returns_customer_id_foreign` (`customer_id`),
  KEY `sale_returns_warehouse_id_foreign` (`warehouse_id`),
  KEY `sale_returns_product_id_foreign` (`product_id`),
  KEY `sale_returns_company_id_foreign` (`company_id`),
  KEY `sale_returns_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `sale_returns_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sale_returns_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sale_returns_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sale_returns_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sale_returns_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_returns_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_returns`
--

LOCK TABLES `sale_returns` WRITE;
/*!40000 ALTER TABLE `sale_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `sale_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `warehouse_id` bigint unsigned NOT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `sale_date` date NOT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` enum('draft','confirmed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_tenant_id_reference_no_unique` (`tenant_id`,`reference_no`),
  KEY `sales_customer_id_foreign` (`customer_id`),
  KEY `sales_warehouse_id_foreign` (`warehouse_id`),
  KEY `sales_site_id_foreign` (`site_id`),
  KEY `sales_created_by_foreign` (`created_by`),
  KEY `sales_status_index` (`status`),
  KEY `sales_company_id_foreign` (`company_id`),
  KEY `sales_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `sales_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sales_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (1,2,1,'SAL-2026-001',1,1,1,'2026-12-14',16400.00,0.00,16400.00,'confirmed',NULL,3,'2026-12-14 07:17:31','2026-12-14 07:17:31',NULL);
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_invoice_items`
--

DROP TABLE IF EXISTS `sales_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `sales_invoice_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `line_subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `vat_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_invoice_items_tenant_id_foreign` (`tenant_id`),
  KEY `sales_invoice_items_company_id_foreign` (`company_id`),
  KEY `sales_invoice_items_sales_invoice_id_foreign` (`sales_invoice_id`),
  KEY `sales_invoice_items_product_id_foreign` (`product_id`),
  CONSTRAINT `sales_invoice_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoice_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoice_items_sales_invoice_id_foreign` FOREIGN KEY (`sales_invoice_id`) REFERENCES `sales_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_invoice_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_invoice_items`
--

LOCK TABLES `sales_invoice_items` WRITE;
/*!40000 ALTER TABLE `sales_invoice_items` DISABLE KEYS */;
INSERT INTO `sales_invoice_items` VALUES (1,2,1,1,2,0,'Skyline Residency Tower A','bag',1.000,360.00,0.00,0.00,15.00,54.00,414.00,'2026-12-16 05:35:41','2026-12-16 05:35:41'),(2,2,1,1,2,0,'Skyline Residency Tower A','bag',5.000,60.00,0.00,0.00,15.00,45.00,345.00,'2026-12-16 05:35:41','2026-12-16 05:35:41'),(3,2,1,1,2,0,'Skyline Residency Tower A','bag',34.000,512.00,0.00,0.00,15.00,2611.20,20019.20,'2026-12-16 05:35:41','2026-12-16 05:35:41');
/*!40000 ALTER TABLE `sales_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_invoices`
--

DROP TABLE IF EXISTS `sales_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `site_order_id` bigint unsigned DEFAULT NULL,
  `sale_id` bigint unsigned DEFAULT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `number` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `invoice_date` date NOT NULL,
  `invoice_amount` decimal(15,2) DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_discount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_vat` decimal(15,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_invoices_tenant_id_number_unique` (`tenant_id`,`number`),
  KEY `sales_invoices_company_id_foreign` (`company_id`),
  KEY `sales_invoices_site_order_id_foreign` (`site_order_id`),
  KEY `sales_invoices_sale_id_foreign` (`sale_id`),
  KEY `sales_invoices_customer_id_foreign` (`customer_id`),
  KEY `sales_invoices_created_by_foreign` (`created_by`),
  KEY `sales_invoices_tenant_id_company_id_status_index` (`tenant_id`,`company_id`,`status`),
  KEY `sales_invoices_status_index` (`status`),
  CONSTRAINT `sales_invoices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoices_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoices_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoices_site_order_id_foreign` FOREIGN KEY (`site_order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_invoices_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_invoices`
--

LOCK TABLES `sales_invoices` WRITE;
/*!40000 ALTER TABLE `sales_invoices` DISABLE KEYS */;
INSERT INTO `sales_invoices` VALUES (1,2,1,1,NULL,4,'INV-TPIVPQXJ','confirmed','2026-12-16',NULL,18068.00,0.00,2710.20,20778.20,NULL,'2026-12-16 05:35:46',3,'2026-12-16 05:35:41','2026-12-16 05:35:46');
/*!40000 ALTER TABLE `sales_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('FppTtNnwHvAD8oR3raihqrx4ErN6EbH7eUDKIcy0',NULL,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiVFRtZ05TWk5PNnlGSHhDdEtiMlhNdTBCYU9CVXRJQ3Q2b29qQXplQSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797601145),('JfvUN11XYQ5UVbyhEVXE0UGjOR0o3t0TWdHVJh4j',NULL,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiTkY1aUZoYXFKaVFsQW5mMElGa00wWncxYm9rUU5rdXhPZE9QNTZyTyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797601145),('LmBrByibKnx2ZBLz300HBTsJGKDWQGypQX6sRukL',3,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTo3OntzOjY6Il90b2tlbiI7czo0MDoidExlN04xM0lLZHY2UHc3TTZYbWN3Y2o4TDhOUWhaclo0Z0s3MEl2RSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTM6Imh0dHA6Ly9jdXN0b21lci5sb2dlc3RlY2hzLmNvbTo4MDAwL2FwcC9iYW5rLWFjY291bnRzIjtzOjU6InJvdXRlIjtzOjI3OiJjb21wYW55LmJhbmstYWNjb3VudHMuaW5kZXgiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI0ZTZkMDA0MWI4YTkzNzI2NDMxNjE3NGI2NWMwNTkwMTFkOWMxZTg0NWIyMTNmNjU5OTQ4NWJkNGUzYmMxNmM3IjtzOjE2OiJhY3RpdmVfdGVuYW50X2lkIjtpOjI7czoxNzoiYWN0aXZlX2NvbXBhbnlfaWQiO2k6MTt9',1797608191),('M0eawVPhxfbuHHOOpRU4PZMVZJafmi3qEOxdI8M2',2,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiUjRPVVg1dUZCTmNBTmtRNTVLRGNmc25BM2JrcDJBVmx4Z2tiSVZScCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6MTU6ImFkbWluLmRhc2hib2FyZCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjI7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjJlMTIzZjI4ZjliMTBiYjM2YTVhMmNmNjQ0YjJkNzZhNTFmYTBlMTc3OGU4ZWJjZjAxZDUyZGYyNGQ5MDVhNzciO30=',1797605697),('RiPXSVauOxsg86gxzL8eykL6y0E2tBx1RTnWIib6',3,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Cursor/3.27.14 Chrome/148.0.7778.280 Electron/42.11.16 Safari/537.36','YTo3OntzOjY6Il90b2tlbiI7czo0MDoiWEhFMnljN1YwQXFvNklZd3IwRGRhbTRuYWtNYWdQZVg0V0ZCcGFqdiI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hcHAvcHVyY2hhc2VzIjtzOjU6InJvdXRlIjtzOjIzOiJjb21wYW55LnB1cmNoYXNlcy5pbmRleCI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjM7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjRlNmQwMDQxYjhhOTM3MjY0MzE2MTc0YjY1YzA1OTAxMWQ5YzFlODQ1YjIxM2Y2NTk5NDg1YmQ0ZTNiYzE2YzciO3M6MTY6ImFjdGl2ZV90ZW5hbnRfaWQiO2k6MjtzOjE3OiJhY3RpdmVfY29tcGFueV9pZCI7aToxO30=',1797607922);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_budgets`
--

DROP TABLE IF EXISTS `site_budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_budgets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned NOT NULL,
  `cost_head` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `allocated_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `currency_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `spent_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `site_budgets_site_id_foreign` (`site_id`),
  KEY `site_budgets_company_id_foreign` (`company_id`),
  KEY `site_budgets_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `site_budgets_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_budgets_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_budgets_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_budgets`
--

LOCK TABLES `site_budgets` WRITE;
/*!40000 ALTER TABLE `site_budgets` DISABLE KEYS */;
INSERT INTO `site_budgets` VALUES (1,2,1,1,'Cement & Steel',500000.00,NULL,0.00,NULL,'2026-12-14 07:17:31','2026-12-14 07:17:31'),(2,2,1,1,'test',5.00,NULL,5045.00,NULL,'2026-12-15 05:09:01','2026-12-18 10:06:02'),(3,2,1,1,'test',50.00,NULL,5045.00,NULL,'2026-12-17 04:38:23','2026-12-18 10:06:02');
/*!40000 ALTER TABLE `site_budgets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_customer`
--

DROP TABLE IF EXISTS `site_customer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_customer` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_customer_unique` (`site_id`,`customer_id`),
  KEY `site_customer_company_id_foreign` (`company_id`),
  KEY `site_customer_customer_id_foreign` (`customer_id`),
  KEY `site_customer_scope_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `site_customer_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_customer_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_customer_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_customer_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_customer`
--

LOCK TABLES `site_customer` WRITE;
/*!40000 ALTER TABLE `site_customer` DISABLE KEYS */;
INSERT INTO `site_customer` VALUES (1,2,1,1,1,'2026-12-15 06:06:59','2026-12-17 05:45:11'),(2,2,1,1,2,'2026-12-15 06:08:48','2026-12-17 05:45:11'),(3,2,1,1,4,'2026-12-15 06:18:58','2026-12-17 05:45:11'),(4,2,1,1,3,'2026-12-15 06:18:58','2026-12-17 05:45:11');
/*!40000 ALTER TABLE `site_customer` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_stock_balances`
--

DROP TABLE IF EXISTS `site_stock_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_stock_balances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `site_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'main',
  `quantity` decimal(15,3) NOT NULL DEFAULT '0.000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_stock_identity_uq` (`tenant_id`,`company_id`,`site_id`,`product_id`,`location`),
  KEY `site_stock_balances_company_id_foreign` (`company_id`),
  KEY `site_stock_balances_site_id_foreign` (`site_id`),
  KEY `site_stock_balances_product_id_foreign` (`product_id`),
  KEY `site_stock_balances_tenant_id_company_id_site_id_index` (`tenant_id`,`company_id`,`site_id`),
  CONSTRAINT `site_stock_balances_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_stock_balances_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `site_stock_balances_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `site_stock_balances_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_stock_balances`
--

LOCK TABLES `site_stock_balances` WRITE;
/*!40000 ALTER TABLE `site_stock_balances` DISABLE KEYS */;
INSERT INTO `site_stock_balances` VALUES (3,2,1,5,2,'main',3.000,'2026-12-17 06:18:11','2026-12-18 03:54:54'),(4,2,1,5,4,'main',1.000,'2026-12-17 06:18:12','2026-12-17 06:18:12'),(5,2,1,5,1,'main',1.000,'2026-12-17 06:18:12','2026-12-17 06:18:12'),(8,2,1,5,3,'main',1.000,'2026-12-18 03:54:54','2026-12-18 03:54:54');
/*!40000 ALTER TABLE `site_stock_balances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_stock_transfer_items`
--

DROP TABLE IF EXISTS `site_stock_transfer_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_stock_transfer_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `site_stock_transfer_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'main',
  `quantity` decimal(15,3) NOT NULL,
  `received_quantity` decimal(15,3) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `site_stock_transfer_items_company_id_foreign` (`company_id`),
  KEY `site_stock_transfer_items_site_stock_transfer_id_foreign` (`site_stock_transfer_id`),
  KEY `site_stock_transfer_items_product_id_foreign` (`product_id`),
  KEY `site_stock_transfer_items_tenant_id_company_id_product_id_index` (`tenant_id`,`company_id`,`product_id`),
  CONSTRAINT `site_stock_transfer_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_stock_transfer_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `site_stock_transfer_items_site_stock_transfer_id_foreign` FOREIGN KEY (`site_stock_transfer_id`) REFERENCES `site_stock_transfers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_stock_transfer_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_stock_transfer_items`
--

LOCK TABLES `site_stock_transfer_items` WRITE;
/*!40000 ALTER TABLE `site_stock_transfer_items` DISABLE KEYS */;
INSERT INTO `site_stock_transfer_items` VALUES (1,2,1,1,2,'main',3.000,NULL,'2026-12-17 05:49:22','2026-12-17 05:49:22');
/*!40000 ALTER TABLE `site_stock_transfer_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_stock_transfers`
--

DROP TABLE IF EXISTS `site_stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_stock_transfers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_site_id` bigint unsigned NOT NULL,
  `to_site_id` bigint unsigned NOT NULL,
  `transfer_date` date NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_approval',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `dispatched_by` bigint unsigned DEFAULT NULL,
  `received_by` bigint unsigned DEFAULT NULL,
  `rejected_by` bigint unsigned DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `dispatched_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_stock_transfer_company_ref_uq` (`company_id`,`reference_no`),
  KEY `site_stock_transfers_from_site_id_foreign` (`from_site_id`),
  KEY `site_stock_transfers_to_site_id_foreign` (`to_site_id`),
  KEY `site_stock_transfers_created_by_foreign` (`created_by`),
  KEY `site_stock_transfers_approved_by_foreign` (`approved_by`),
  KEY `site_stock_transfers_dispatched_by_foreign` (`dispatched_by`),
  KEY `site_stock_transfers_received_by_foreign` (`received_by`),
  KEY `site_stock_transfers_rejected_by_foreign` (`rejected_by`),
  KEY `site_stock_transfers_cancelled_by_foreign` (`cancelled_by`),
  KEY `site_stock_transfer_scope_status_idx` (`tenant_id`,`company_id`,`status`,`transfer_date`),
  KEY `site_stock_transfers_status_index` (`status`),
  CONSTRAINT `site_stock_transfers_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_stock_transfers_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_stock_transfers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_stock_transfers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_stock_transfers_dispatched_by_foreign` FOREIGN KEY (`dispatched_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_stock_transfers_from_site_id_foreign` FOREIGN KEY (`from_site_id`) REFERENCES `sites` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `site_stock_transfers_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_stock_transfers_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_stock_transfers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_stock_transfers_to_site_id_foreign` FOREIGN KEY (`to_site_id`) REFERENCES `sites` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_stock_transfers`
--

LOCK TABLES `site_stock_transfers` WRITE;
/*!40000 ALTER TABLE `site_stock_transfers` DISABLE KEYS */;
INSERT INTO `site_stock_transfers` VALUES (1,2,1,'TRF-XPIJTT',1,5,'2026-12-17','2026-12-17','approved','test transfer',3,3,NULL,NULL,NULL,NULL,'2026-12-17 05:50:19',NULL,NULL,NULL,NULL,'2026-12-17 05:49:22','2026-12-17 05:50:19');
/*!40000 ALTER TABLE `site_stock_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_user`
--

DROP TABLE IF EXISTS `site_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_user` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_user_site_id_user_id_unique` (`site_id`,`user_id`),
  KEY `site_user_tenant_id_foreign` (`tenant_id`),
  KEY `site_user_company_id_foreign` (`company_id`),
  KEY `site_user_user_id_foreign` (`user_id`),
  CONSTRAINT `site_user_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_user_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_user_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `site_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_user`
--

LOCK TABLES `site_user` WRITE;
/*!40000 ALTER TABLE `site_user` DISABLE KEYS */;
INSERT INTO `site_user` VALUES (1,2,1,1,3,'2026-12-15 06:04:35','2026-12-17 05:45:11'),(2,2,1,1,1,'2026-12-15 06:04:35','2026-12-17 05:45:11'),(3,2,1,5,1,'2026-12-18 10:04:15','2026-12-18 10:04:15');
/*!40000 ALTER TABLE `site_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sites`
--

DROP TABLE IF EXISTS `sites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nearby_store` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manager_id` bigint unsigned DEFAULT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `expected_end_date` date DEFAULT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `estimated_budget` decimal(15,2) NOT NULL DEFAULT '0.00',
  `budget_currency_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `work_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zip_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_person` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('planned','active','on_hold','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sites_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `sites_manager_id_foreign` (`manager_id`),
  KEY `sites_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `sites_status_index` (`status`),
  KEY `sites_company_id_foreign` (`company_id`),
  KEY `sites_tenant_company_idx` (`tenant_id`,`company_id`),
  KEY `sites_customer_id_foreign` (`customer_id`),
  CONSTRAINT `sites_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sites_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sites_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sites_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sites`
--

LOCK TABLES `sites` WRITE;
/*!40000 ALTER TABLE `sites` DISABLE KEYS */;
INSERT INTO `sites` VALUES (1,2,1,'SITE-001','Skyline Residency Tower A','SG Highway, Ahmedabad',NULL,'Skyline Developers',3,4,'2001-12-16','2026-12-16',NULL,2500000.00,'USD','commercial','test',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active',NULL,'2026-12-14 07:17:31','2026-12-16 07:41:57',NULL),(5,2,1,'SITE-002','ABC Site','SG Highway, Ahmedabad',NULL,NULL,1,NULL,'2026-12-17','2027-03-26',NULL,5000.00,'USD','commercial','test',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active',NULL,'2026-12-17 05:43:52','2026-12-18 10:04:15',NULL);
/*!40000 ALTER TABLE `sites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `warehouse_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `adjustment_type` enum('in','out','adjustment') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `balance_after` decimal(15,3) NOT NULL DEFAULT '0.000',
  `location` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'main',
  `reference_type` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `idempotency_key` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_movements_idempotency_key_uq` (`idempotency_key`),
  KEY `stock_movements_company_id_foreign` (`company_id`),
  KEY `stock_movements_warehouse_id_foreign` (`warehouse_id`),
  KEY `stock_movements_site_id_foreign` (`site_id`),
  KEY `stock_movements_product_id_foreign` (`product_id`),
  KEY `stock_movements_created_by_foreign` (`created_by`),
  KEY `stock_mov_ref_idx` (`reference_type`,`reference_id`),
  KEY `stock_mov_scope_idx` (`tenant_id`,`company_id`,`product_id`,`location`),
  KEY `stock_movements_adjustment_type_index` (`adjustment_type`),
  KEY `stock_movements_location_index` (`location`),
  KEY `stock_movements_status_index` (`status`),
  CONSTRAINT `stock_movements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (3,2,1,NULL,5,2,'in',1.000,1.000,'main','App\\Models\\PurchaseItem',8,'PurchaseItem','Purchase #PUR-20261217-0001 received',1,3,'2026-12-17 06:18:12','2026-12-17 06:18:12','62d91dfdd28abef2b8444bf671476988f6016b249e50fd0cc8f330f0d907290f'),(4,2,1,NULL,5,4,'in',1.000,1.000,'main','App\\Models\\PurchaseItem',9,'PurchaseItem','Purchase #PUR-20261217-0001 received',1,3,'2026-12-17 06:18:12','2026-12-17 06:18:12','3c95cca5429d636815e7a7db5d554f3abdf0125d61ef49227da2b4118c3ee1fa'),(5,2,1,NULL,5,1,'in',1.000,1.000,'main','App\\Models\\PurchaseItem',10,'PurchaseItem','Purchase #PUR-20261217-0001 received',1,3,'2026-12-17 06:18:12','2026-12-17 06:18:12','c778409a07f80b78bde58dd346f87d44de3f3b47cada45d90305309c74e3c992'),(6,2,1,NULL,5,2,'in',1.000,2.000,'main','App\\Models\\PurchaseItem',11,'PurchaseItem','Purchase #PUR-20261218-0001 received',1,3,'2026-12-18 03:54:54','2026-12-18 03:54:54','ffa1c14ab6e992f654f6f15a5dc1c4920254f76adec025a1ffadeb72cdb0cc40'),(7,2,1,NULL,5,2,'in',1.000,3.000,'main','App\\Models\\PurchaseItem',12,'PurchaseItem','Purchase #PUR-20261218-0001 received',1,3,'2026-12-18 03:54:54','2026-12-18 03:54:54','ab9c741f616d3bb34ac2f284801505d84c58fd008308ffb3c7070567b7fb5982'),(8,2,1,NULL,5,3,'in',1.000,1.000,'main','App\\Models\\PurchaseItem',13,'PurchaseItem','Purchase #PUR-20261218-0001 received',1,3,'2026-12-18 03:54:54','2026-12-18 03:54:54','99adc62f52e777c542b149eb76c970d7e2a155e6c9c1be460ce6ce540567ba3f');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_histories`
--

DROP TABLE IF EXISTS `subscription_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `subscription_id` bigint unsigned NOT NULL,
  `from_plan_id` bigint unsigned DEFAULT NULL,
  `to_plan_id` bigint unsigned DEFAULT NULL,
  `action` enum('created','trial_started','activated','renewed','upgraded','downgraded','expired','cancelled','suspended','reactivated') COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `performed_by` bigint unsigned DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `subscription_histories_subscription_id_foreign` (`subscription_id`),
  KEY `subscription_histories_from_plan_id_foreign` (`from_plan_id`),
  KEY `subscription_histories_to_plan_id_foreign` (`to_plan_id`),
  KEY `subscription_histories_performed_by_foreign` (`performed_by`),
  KEY `sub_hist_tenant_sub_created_idx` (`tenant_id`,`subscription_id`,`created_at`),
  KEY `subscription_histories_action_index` (`action`),
  CONSTRAINT `subscription_histories_from_plan_id_foreign` FOREIGN KEY (`from_plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subscription_histories_performed_by_foreign` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subscription_histories_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_histories_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_histories_to_plan_id_foreign` FOREIGN KEY (`to_plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_histories`
--

LOCK TABLES `subscription_histories` WRITE;
/*!40000 ALTER TABLE `subscription_histories` DISABLE KEYS */;
INSERT INTO `subscription_histories` VALUES (1,2,1,NULL,2,'trial_started',NULL,'trial',NULL,NULL,NULL,'2026-12-14 07:12:09'),(2,2,2,NULL,1,'trial_started',NULL,'trial',2,NULL,NULL,'2026-12-14 23:44:57'),(3,2,1,2,2,'cancelled','trial','cancelled',2,NULL,NULL,'2026-12-15 01:30:49'),(4,2,2,1,1,'expired','trial','expired',2,NULL,NULL,'2026-12-15 01:32:23'),(5,2,3,NULL,1,'renewed',NULL,'pending_payment',3,NULL,NULL,'2026-12-15 01:33:19'),(6,2,3,1,1,'expired','active','expired',2,NULL,NULL,'2026-12-15 01:40:02'),(7,2,4,NULL,1,'renewed',NULL,'pending_payment',3,NULL,NULL,'2026-12-15 01:41:12'),(8,2,4,1,1,'activated','pending_payment','active',2,NULL,NULL,'2026-12-15 01:41:21'),(9,2,4,1,1,'cancelled','active','cancelled',2,NULL,NULL,'2026-12-15 01:58:01'),(10,2,4,1,1,'activated','cancelled','active',2,NULL,NULL,'2026-12-15 01:58:29');
/*!40000 ALTER TABLE `subscription_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_invoices`
--

DROP TABLE IF EXISTS `subscription_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `subscription_id` bigint unsigned NOT NULL,
  `invoice_number` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `status` enum('draft','unpaid','paid','partially_paid','void','overdue') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `issued_at` timestamp NULL DEFAULT NULL,
  `due_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `billing_snapshot` json DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_invoices_invoice_number_unique` (`invoice_number`),
  KEY `subscription_invoices_subscription_id_foreign` (`subscription_id`),
  KEY `subscription_invoices_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `subscription_invoices_status_index` (`status`),
  KEY `subscription_invoices_due_at_index` (`due_at`),
  CONSTRAINT `subscription_invoices_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_invoices_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_invoices`
--

LOCK TABLES `subscription_invoices` WRITE;
/*!40000 ALTER TABLE `subscription_invoices` DISABLE KEYS */;
INSERT INTO `subscription_invoices` VALUES (1,2,3,'INV-2026-00001',49.00,0.00,0.00,49.00,'USD','paid','2026-12-15 01:33:19','2026-12-22 01:33:19','2026-12-15 01:33:47','{\"tax_rate\": 0, \"plan_name\": \"Starter\", \"tenant_name\": \"Apex Construction Pvt Ltd\", \"billing_cycle\": \"monthly\"}',NULL,'2026-12-15 01:33:19','2026-12-15 01:33:47'),(2,2,4,'INV-2026-00002',49.00,0.00,0.00,49.00,'USD','unpaid','2026-12-15 01:41:12','2026-12-22 01:41:12',NULL,'{\"tax_rate\": 0, \"plan_name\": \"Starter\", \"tenant_name\": \"Apex Construction Pvt Ltd\", \"billing_cycle\": \"monthly\"}',NULL,'2026-12-15 01:41:12','2026-12-15 01:41:12');
/*!40000 ALTER TABLE `subscription_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_payments`
--

DROP TABLE IF EXISTS `subscription_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `subscription_id` bigint unsigned NOT NULL,
  `invoice_id` bigint unsigned DEFAULT NULL,
  `payment_reference` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `receipt_number` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `transaction_reference` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `paid_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_payments_payment_reference_unique` (`payment_reference`),
  UNIQUE KEY `subscription_payments_receipt_number_unique` (`receipt_number`),
  KEY `subscription_payments_subscription_id_foreign` (`subscription_id`),
  KEY `subscription_payments_invoice_id_foreign` (`invoice_id`),
  KEY `subscription_payments_reviewed_by_foreign` (`reviewed_by`),
  KEY `subscription_payments_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `subscription_payments_status_index` (`status`),
  CONSTRAINT `subscription_payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `subscription_invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subscription_payments_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subscription_payments_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_payments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_payments`
--

LOCK TABLES `subscription_payments` WRITE;
/*!40000 ALTER TABLE `subscription_payments` DISABLE KEYS */;
INSERT INTO `subscription_payments` VALUES (1,2,3,1,'PAY-GZTLVRJFIA','RCPT-2026-Y1BFAG',49.00,'USD','manual',NULL,NULL,'approved','2026-12-15 01:33:47',2,'2026-12-15 01:33:47',NULL,'Marked paid by Super Admin','2026-12-15 01:33:47','2026-12-15 01:33:47');
/*!40000 ALTER TABLE `subscription_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_plans`
--

DROP TABLE IF EXISTS `subscription_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `monthly_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `yearly_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `trial_days` int unsigned NOT NULL DEFAULT '0',
  `features` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `display_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_plans_slug_unique` (`slug`),
  KEY `subscription_plans_is_active_index` (`is_active`),
  KEY `subscription_plans_display_order_index` (`display_order`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_plans`
--

LOCK TABLES `subscription_plans` WRITE;
/*!40000 ALTER TABLE `subscription_plans` DISABLE KEYS */;
INSERT INTO `subscription_plans` VALUES (1,'Starter','starter','Essential tools for small contractors.',49.00,490.00,'USD',14,'[\"Up to 5 users\", \"Up to 3 sites\", \"Email support\"]',1,0,1,'2026-12-14 07:12:09','2026-12-14 07:12:09',NULL),(2,'Enterprise','enterprise','Complete Construction ERP suite for growing companies.',149.00,1490.00,'USD',14,'[\"Unlimited users\", \"Unlimited sites\", \"All ERP & accounting modules\", \"Priority support\"]',1,1,2,'2026-12-14 07:12:09','2026-12-14 07:12:09',NULL);
/*!40000 ALTER TABLE `subscription_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `plan_id` bigint unsigned NOT NULL,
  `billing_cycle` enum('trial','monthly','yearly') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('trial','active','pending_payment','expired','cancelled','suspended') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `trial_starts_at` timestamp NULL DEFAULT NULL,
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_plan_id_foreign` (`plan_id`),
  KEY `subscriptions_created_by_foreign` (`created_by`),
  KEY `subscriptions_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `subscriptions_status_ends_at_index` (`status`,`ends_at`),
  KEY `subscriptions_status_index` (`status`),
  KEY `subscriptions_trial_ends_at_index` (`trial_ends_at`),
  KEY `subscriptions_ends_at_index` (`ends_at`),
  CONSTRAINT `subscriptions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `subscriptions_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriptions`
--

LOCK TABLES `subscriptions` WRITE;
/*!40000 ALTER TABLE `subscriptions` DISABLE KEYS */;
INSERT INTO `subscriptions` VALUES (1,2,2,'trial','cancelled',0.00,'USD','2026-12-14 07:12:09','2026-12-28 07:12:09','2026-12-14 07:12:09','2026-12-28 07:12:09','2026-12-15 01:30:49',0,NULL,NULL,'2026-12-14 07:12:09','2026-12-15 01:30:49',NULL),(2,2,1,'trial','expired',0.00,'USD','2026-12-14 23:44:57','2026-12-28 23:44:57','2026-12-14 23:44:57','2026-12-28 23:44:57',NULL,0,NULL,2,'2026-12-14 23:44:57','2026-12-15 01:32:23',NULL),(3,2,1,'monthly','expired',49.00,'USD',NULL,NULL,'2026-12-15 01:33:19','2027-01-15 01:33:19',NULL,0,NULL,3,'2026-12-15 01:33:19','2026-12-15 01:40:02',NULL),(4,2,1,'monthly','active',49.00,'USD',NULL,NULL,'2026-12-15 01:41:12','2027-01-15 01:41:12','2026-12-15 01:58:01',0,NULL,3,'2026-12-15 01:41:12','2026-12-15 01:58:29',NULL);
/*!40000 ALTER TABLE `subscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supplier_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'General Supplier',
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gst_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tin_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `description` text COLLATE utf8mb4_unicode_ci,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `current_balance` decimal(15,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `suppliers_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `suppliers_tenant_id_name_index` (`tenant_id`,`name`),
  KEY `suppliers_is_active_index` (`is_active`),
  KEY `suppliers_company_id_foreign` (`company_id`),
  KEY `suppliers_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `suppliers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `suppliers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,2,1,'SUP-001','Ultratech Cement Distributors',NULL,'General Supplier','sales@ultratechdist.test','+91 9825099887',NULL,NULL,NULL,NULL,NULL,0.00,95700.70,1,'2026-12-14 07:17:31','2026-12-18 09:36:25',NULL),(2,2,1,'SUP-428984','kaushal Patel','kaushal-patel-mvi2','General Supplier','patelkaushal901@gmail.com','07201961243',NULL,NULL,'test','504 Jaihind HN Safal , Besides Newyork Tower Thaltej Cross, Road, Sarkhej - Gandhinagar Hwy, Ahmedabad, Gujarat 380054',NULL,0.00,0.00,1,'2026-12-18 09:12:40','2026-12-18 09:36:25',NULL);
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `support_tickets`
--

DROP TABLE IF EXISTS `support_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `priority` enum('low','medium','high','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('open','in_progress','resolved','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `admin_reply` text COLLATE utf8mb4_unicode_ci,
  `replied_by` bigint unsigned DEFAULT NULL,
  `replied_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_tickets_ticket_number_unique` (`ticket_number`),
  KEY `support_tickets_user_id_foreign` (`user_id`),
  KEY `support_tickets_replied_by_foreign` (`replied_by`),
  KEY `support_tickets_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `support_tickets_priority_index` (`priority`),
  KEY `support_tickets_status_index` (`status`),
  CONSTRAINT `support_tickets_replied_by_foreign` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_tickets_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `support_tickets`
--

LOCK TABLES `support_tickets` WRITE;
/*!40000 ALTER TABLE `support_tickets` DISABLE KEYS */;
INSERT INTO `support_tickets` VALUES (1,'TKT-N2D0P5LA',2,4,'Test','general','urgent','in_progress','test','i will fixed asap sd',2,'2026-12-15 01:09:01',NULL,'2026-12-15 01:07:54','2026-12-15 01:09:01'),(2,'TKT-2ICBZQGG',2,3,'Vishal Patel','general','urgent','in_progress','Vishal Patel  proper kam nathi karto','ok hu tene samjavi s',2,'2026-12-15 01:48:46',NULL,'2026-12-15 01:48:27','2026-12-15 01:48:46');
/*!40000 ALTER TABLE `support_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `taxes`
--

DROP TABLE IF EXISTS `taxes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `taxes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rate` decimal(8,4) NOT NULL DEFAULT '0.0000',
  `applied_on` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'both',
  `condition` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `taxes_tenant_id_foreign` (`tenant_id`),
  KEY `taxes_company_id_foreign` (`company_id`),
  CONSTRAINT `taxes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `taxes_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `taxes`
--

LOCK TABLES `taxes` WRITE;
/*!40000 ALTER TABLE `taxes` DISABLE KEYS */;
/*!40000 ALTER TABLE `taxes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenant_settings`
--

DROP TABLE IF EXISTS `tenant_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenant_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `group` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `type` enum('string','integer','boolean','json') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_settings_tenant_id_group_key_unique` (`tenant_id`,`group`,`key`),
  KEY `tenant_settings_tenant_id_group_index` (`tenant_id`,`group`),
  CONSTRAINT `tenant_settings_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenant_settings`
--

LOCK TABLES `tenant_settings` WRITE;
/*!40000 ALTER TABLE `tenant_settings` DISABLE KEYS */;
INSERT INTO `tenant_settings` VALUES (1,1,'general','currency','USD','string','2026-12-14 07:02:05','2026-12-14 07:02:05'),(2,1,'general','timezone','UTC','string','2026-12-14 07:02:05','2026-12-14 07:02:05'),(3,1,'general','date_format','Y-m-d','string','2026-12-14 07:02:05','2026-12-14 07:02:05'),(4,2,'general','currency','FSC','string','2026-12-14 07:12:09','2026-12-18 09:26:17'),(5,2,'general','timezone','UTC','string','2026-12-14 07:12:09','2026-12-14 07:12:09'),(6,2,'general','date_format','Y-m-d','string','2026-12-14 07:12:09','2026-12-17 04:35:31');
/*!40000 ALTER TABLE `tenant_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenant_user`
--

DROP TABLE IF EXISTS `tenant_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenant_user` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `tenant_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_user_user_id_tenant_id_unique` (`user_id`,`tenant_id`),
  KEY `tenant_user_tenant_id_foreign` (`tenant_id`),
  KEY `tenant_user_role_id_foreign` (`role_id`),
  KEY `tenant_user_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `tenant_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tenant_user_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tenant_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenant_user`
--

LOCK TABLES `tenant_user` WRITE;
/*!40000 ALTER TABLE `tenant_user` DISABLE KEYS */;
INSERT INTO `tenant_user` VALUES (1,4,2,8,'active',1,'2026-12-14 23:27:13','2026-12-14 23:27:13'),(2,1,2,7,'active',1,'2026-12-15 05:14:09','2026-12-15 05:14:09');
/*!40000 ALTER TABLE `tenant_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenants`
--

DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `primary_color` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line_1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','active','suspended','deactivated') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `activated_at` timestamp NULL DEFAULT NULL,
  `suspended_at` timestamp NULL DEFAULT NULL,
  `suspension_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_uuid_unique` (`uuid`),
  UNIQUE KEY `tenants_slug_unique` (`slug`),
  UNIQUE KEY `tenants_code_unique` (`code`),
  KEY `tenants_email_index` (`email`),
  KEY `tenants_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenants`
--

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES (1,'de0a7c90-341a-4fed-84b1-df60a10fcf76','Doctor 123','doctor-123','COMP-0001','superadmin@test.com','07201961243',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-12-14 07:02:05',NULL,NULL,'2026-12-14 07:02:05','2026-12-15 01:26:11','2026-12-15 01:26:11'),(2,'505c1a92-d10c-4b3d-85bb-72f5cc3e215c','Apex Construction Pvt Ltd','apex-construction-pvt-ltd','COMP-0002','info@apexconstruction.test','+91 9876543210','tenants/2/logo/2c4110de-47f8-4033-b193-ce1f13b729ea.png','#154fc1',NULL,NULL,'Ahmedabad','Gujarat','India',NULL,NULL,'active','2026-12-14 07:12:09',NULL,NULL,'2026-12-14 07:12:09','2026-12-18 09:36:40',NULL);
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `units`
--

DROP TABLE IF EXISTS `units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `short_name` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `units_tenant_id_short_name_unique` (`tenant_id`,`short_name`),
  KEY `units_company_id_foreign` (`company_id`),
  KEY `units_tenant_company_idx` (`tenant_id`,`company_id`),
  CONSTRAINT `units_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `units_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `units`
--

LOCK TABLES `units` WRITE;
/*!40000 ALTER TABLE `units` DISABLE KEYS */;
INSERT INTO `units` VALUES (1,2,1,'Bags (50kg)','bag',1,'2026-12-14 07:17:31','2026-12-14 07:17:31',NULL);
/*!40000 ALTER TABLE `units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned DEFAULT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_roles_company_user_role_unique` (`company_id`,`user_id`,`role_id`),
  KEY `user_roles_role_id_foreign` (`role_id`),
  KEY `user_roles_tenant_id_user_id_index` (`tenant_id`,`user_id`),
  KEY `user_roles_user_id_idx` (`user_id`),
  KEY `user_roles_company_user_idx` (`company_id`,`user_id`),
  CONSTRAINT `user_roles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_roles`
--

LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` VALUES (1,1,NULL,1,1,'2026-12-14 07:02:06'),(2,2,1,3,6,'2026-12-14 07:12:09'),(3,2,1,4,8,'2026-12-14 23:27:13'),(4,2,1,1,7,'2026-12-15 05:14:09');
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned DEFAULT NULL,
  `is_super_admin` tinyint(1) NOT NULL DEFAULT '0',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `users_is_super_admin_index` (`is_super_admin`),
  KEY `users_status_index` (`status`),
  CONSTRAINT `users_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,2,0,'kaushal Patel','patelkaushal901@gmail.com','07201961243','avatars/users/cjGrqUrNAYsW1EoDRcSodREraCdcStfNWFlwwvPY.jpg','active',NULL,'$2y$12$DJ9VNzNF6omHbu9/Hdcg4eAkGJ3BKXYxyV0tdh3fXvQTcGMvOQGhO',NULL,'2026-12-15 05:14:50','2026-12-14 07:02:06','2026-12-15 05:18:26',NULL),(2,NULL,1,'Deepcoder Pvt Ldt','superadmin@constructionerp.test',NULL,'avatars/super-admin/chptR41qhrIqLGTSzEeI3TXQguaQtjLuZijqW6fO.png','active','2026-12-14 07:12:09','$2y$12$ltaP21GreIPtc86I39opLe7nILzeDGB7JA1osa3FnHQRC3HOp47e2',NULL,'2026-12-18 09:24:57','2026-12-14 07:12:09','2026-12-18 09:24:57',NULL),(3,2,0,'Apex Admin','admin@apexconstruction.test','1111111111','avatars/users/bRwoHdlzmsEDxy6lx0Sn8W0AhtOEmRgUNTeEaxqI.png','active',NULL,'$2y$12$b8F2yUEJQOsM5UBW5ATwFevZY14BbqICme2S2P5HHT8Wu4nTAywWG',NULL,'2026-12-18 08:11:01','2026-12-14 07:12:09','2026-12-18 08:11:01',NULL),(4,2,0,'kaushal Patel','admin@gmail.com','07201961243',NULL,'active',NULL,'$2y$12$cae3CLk0IAK7/NbDhn/5P.PepOebCXrC.TJQzqAWvIA4kzIUpqIuq',NULL,'2026-12-15 00:44:31','2026-12-14 23:27:13','2026-12-15 02:04:59','2026-12-15 02:04:59');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_transfers`
--

DROP TABLE IF EXISTS `warehouse_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouse_transfers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_warehouse_id` bigint unsigned NOT NULL,
  `to_warehouse_id` bigint unsigned NOT NULL,
  `from_site_id` bigint unsigned DEFAULT NULL,
  `to_site_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `transfer_date` date NOT NULL,
  `transfer_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `expected_delivery_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `warehouse_transfers_tenant_id_reference_no_unique` (`tenant_id`,`reference_no`),
  KEY `warehouse_transfers_from_warehouse_id_foreign` (`from_warehouse_id`),
  KEY `warehouse_transfers_to_warehouse_id_foreign` (`to_warehouse_id`),
  KEY `warehouse_transfers_product_id_foreign` (`product_id`),
  KEY `warehouse_transfers_created_by_foreign` (`created_by`),
  KEY `warehouse_transfers_company_id_foreign` (`company_id`),
  KEY `warehouse_transfers_tenant_company_idx` (`tenant_id`,`company_id`),
  KEY `warehouse_transfers_from_site_id_foreign` (`from_site_id`),
  KEY `warehouse_transfers_to_site_id_foreign` (`to_site_id`),
  KEY `warehouse_transfers_transfer_status_index` (`transfer_status`),
  CONSTRAINT `warehouse_transfers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouse_transfers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouse_transfers_from_site_id_foreign` FOREIGN KEY (`from_site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouse_transfers_from_warehouse_id_foreign` FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `warehouse_transfers_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `warehouse_transfers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warehouse_transfers_to_site_id_foreign` FOREIGN KEY (`to_site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouse_transfers_to_warehouse_id_foreign` FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_transfers`
--

LOCK TABLES `warehouse_transfers` WRITE;
/*!40000 ALTER TABLE `warehouse_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `warehouse_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_user`
--

DROP TABLE IF EXISTS `warehouse_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouse_user` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `warehouse_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `warehouse_user_warehouse_id_user_id_unique` (`warehouse_id`,`user_id`),
  KEY `warehouse_user_tenant_id_foreign` (`tenant_id`),
  KEY `warehouse_user_user_id_foreign` (`user_id`),
  KEY `warehouse_user_company_id_user_id_index` (`company_id`,`user_id`),
  CONSTRAINT `warehouse_user_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warehouse_user_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warehouse_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warehouse_user_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_user`
--

LOCK TABLES `warehouse_user` WRITE;
/*!40000 ALTER TABLE `warehouse_user` DISABLE KEYS */;
/*!40000 ALTER TABLE `warehouse_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouses`
--

DROP TABLE IF EXISTS `warehouses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `manager_id` bigint unsigned DEFAULT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `is_island` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `warehouses_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `warehouses_site_id_foreign` (`site_id`),
  KEY `warehouses_company_id_foreign` (`company_id`),
  KEY `warehouses_tenant_company_idx` (`tenant_id`,`company_id`),
  KEY `warehouses_manager_id_foreign` (`manager_id`),
  KEY `warehouses_created_by_foreign` (`created_by`),
  CONSTRAINT `warehouses_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouses_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouses_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `warehouses_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouses`
--

LOCK TABLES `warehouses` WRITE;
/*!40000 ALTER TABLE `warehouses` DISABLE KEYS */;
INSERT INTO `warehouses` VALUES (1,2,1,'WH-MAIN','Central Material Yard',1,NULL,'Gota, Ahmedabad',NULL,NULL,NULL,0,1,NULL,'2026-12-14 07:17:31','2026-12-14 07:17:31',NULL);
/*!40000 ALTER TABLE `warehouses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wastage_items`
--

DROP TABLE IF EXISTS `wastage_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wastage_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `wastage_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `wastage_qty` decimal(15,3) NOT NULL,
  `unit_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adjust_stock` tinyint(1) NOT NULL DEFAULT '1',
  `stock_location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wastage_items_tenant_id_foreign` (`tenant_id`),
  KEY `wastage_items_company_id_foreign` (`company_id`),
  KEY `wastage_items_wastage_id_foreign` (`wastage_id`),
  KEY `wastage_items_product_id_foreign` (`product_id`),
  CONSTRAINT `wastage_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `wastage_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `wastage_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wastage_items_wastage_id_foreign` FOREIGN KEY (`wastage_id`) REFERENCES `wastages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wastage_items`
--

LOCK TABLES `wastage_items` WRITE;
/*!40000 ALTER TABLE `wastage_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `wastage_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wastages`
--

DROP TABLE IF EXISTS `wastages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wastages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'store_wastage',
  `warehouse_id` bigint unsigned DEFAULT NULL,
  `site_id` bigint unsigned DEFAULT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `estimated_cost` decimal(15,2) NOT NULL DEFAULT '0.00',
  `wastage_date` date NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wastages_warehouse_id_foreign` (`warehouse_id`),
  KEY `wastages_site_id_foreign` (`site_id`),
  KEY `wastages_product_id_foreign` (`product_id`),
  KEY `wastages_company_id_foreign` (`company_id`),
  KEY `wastages_tenant_company_idx` (`tenant_id`,`company_id`),
  KEY `wastages_created_by_foreign` (`created_by`),
  KEY `wastages_status_index` (`status`),
  CONSTRAINT `wastages_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `wastages_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `wastages_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `wastages_site_id_foreign` FOREIGN KEY (`site_id`) REFERENCES `sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `wastages_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wastages_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wastages`
--

LOCK TABLES `wastages` WRITE;
/*!40000 ALTER TABLE `wastages` DISABLE KEYS */;
INSERT INTO `wastages` VALUES (1,2,1,'store_wastage',1,NULL,1,1.000,360.00,'2026-12-16',NULL,'pending',NULL,'2026-12-16 05:33:42','2026-12-16 05:33:42');
/*!40000 ALTER TABLE `wastages` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-18 21:20:31
