-- APONSHOP MASTER installer schema (tables only — no shop data)
-- Canonical file for a NEW empty database. Prefer /install.php which creates tables.
-- Generated 2026-12-01 17:50:23 UTC
-- The complete ZIP also writes sql/aponshop_empty_tables.sql as a copy of this file.
SET NAMES utf8mb4;
SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS `account_ledger` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `balance_after` decimal(15,2) NOT NULL,
  `ref_type` varchar(50) DEFAULT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_reconciled` tinyint(1) NOT NULL DEFAULT 0,
  `attachment` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `merchant_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`),
  KEY `ref_type` (`ref_type`),
  KEY `account_id` (`account_id`),
  KEY `idx_al_ref` (`ref_type`,`ref_id`),
  KEY `idx_da_al_created` (`created_at`,`type`,`ref_type`),
  KEY `idx_da_al_account_created` (`account_id`,`created_at`),
  CONSTRAINT `account_ledger_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `account_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_account` int(11) DEFAULT NULL,
  `to_account` int(11) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `transfer_date` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_name` varchar(100) NOT NULL,
  `account_type` enum('Cash','Bank','Mobile') DEFAULT 'Cash',
  `balance` decimal(15,2) DEFAULT 0.00,
  `is_default` tinyint(1) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `context` enum('business','personal') DEFAULT 'business',
  `low_balance_threshold` decimal(12,2) DEFAULT NULL,
  `alert_phone` varchar(20) DEFAULT NULL,
  `last_alert_sent_at` datetime DEFAULT NULL,
  `account_number` varchar(50) DEFAULT NULL,
  `bank_branch` varchar(150) DEFAULT NULL,
  `owner_member_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_acc_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `module` varchar(50) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `username` varchar(120) DEFAULT NULL,
  `action_type` varchar(40) DEFAULT NULL,
  `page_url` varchar(255) DEFAULT NULL,
  `entity_type` varchar(40) DEFAULT NULL,
  `entity_id` varchar(40) DEFAULT NULL,
  `reference` varchar(80) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(180) DEFAULT NULL,
  `party_type` varchar(20) DEFAULT NULL,
  `party_id` int(11) DEFAULT NULL,
  `party_name` varchar(180) DEFAULT NULL,
  `amount_total` decimal(14,2) DEFAULT NULL,
  `amount_paid` decimal(14,2) DEFAULT NULL,
  `amount_due` decimal(14,2) DEFAULT NULL,
  `amount_discount` decimal(14,2) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `old_json` text DEFAULT NULL,
  `new_json` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `device_info` varchar(80) DEFAULT NULL,
  `session_key` varchar(64) DEFAULT NULL,
  `prev_hash` char(64) DEFAULT NULL,
  `row_hash` char(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_al_action_type` (`action_type`,`created_at`),
  KEY `idx_al_module` (`module`),
  KEY `idx_al_reference` (`reference`),
  KEY `idx_da_alogs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ame_ledger_seal` (
  `id` tinyint(3) unsigned NOT NULL,
  `sealed` tinyint(1) NOT NULL DEFAULT 1,
  `sealed_at` datetime NOT NULL,
  `note` varchar(190) NOT NULL DEFAULT '',
  `version` varchar(20) NOT NULL DEFAULT '',
  `supplier_due_sum` decimal(14,2) DEFAULT NULL,
  `customer_recv_sum` decimal(14,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ame_once` (
  `token` varchar(64) NOT NULL,
  `done_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ame_page_layouts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `page_path` varchar(190) NOT NULL,
  `layout_json` mediumtext NOT NULL,
  `locked` tinyint(4) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_page` (`user_id`,`page_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ame_stock_shortlist` (
  `product_id` int(11) NOT NULL,
  `store_id` int(11) NOT NULL DEFAULT 0,
  `flagged_at` datetime NOT NULL,
  PRIMARY KEY (`product_id`,`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `att_date` date DEFAULT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Leave','Late') DEFAULT 'Present',
  `activated_at` datetime DEFAULT NULL,
  `source` varchar(40) DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `changed_at` datetime DEFAULT NULL,
  `previous_status` varchar(20) DEFAULT NULL,
  `changed_by_name` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_emp_date` (`employee_id`,`att_date`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bank_loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_name` varchar(150) NOT NULL,
  `bank_name` varchar(150) NOT NULL,
  `loan_type` varchar(50) NOT NULL DEFAULT 'ব্যবসায়িক লোন',
  `principal_amount` decimal(14,2) NOT NULL,
  `paid_principal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `interest_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `loan_date` date NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `tenure_months` int(11) NOT NULL DEFAULT 0,
  `installment_count` int(11) NOT NULL DEFAULT 0,
  `installment_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `first_installment_date` date DEFAULT NULL,
  `last_installment_date` date DEFAULT NULL,
  `processing_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `other_charges` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `closed_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_bank` (`bank_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `banks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bank_name` varchar(150) NOT NULL,
  `branch_name` varchar(150) DEFAULT NULL,
  `branch_address` text DEFAULT NULL,
  `account_info` varchar(255) DEFAULT NULL,
  `contact_info` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bank_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bill_collections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `month_year` varchar(20) DEFAULT NULL,
  `collected_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bill_partners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `monthly_share` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `biz_loan_txns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `txn_date` date NOT NULL,
  `kind` varchar(20) NOT NULL,
  `principal_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `balance_after` decimal(15,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `voided` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `savings_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_loan` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `biz_loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `source_type` varchar(20) NOT NULL DEFAULT 'bank',
  `lender_name` varchar(160) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `mobile` varchar(40) DEFAULT NULL,
  `principal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `profit_rate` decimal(8,3) NOT NULL DEFAULT 0.000,
  `profit_note` varchar(80) DEFAULT NULL,
  `repay_type` varchar(20) NOT NULL DEFAULT 'monthly',
  `installment_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `due_date` date DEFAULT NULL,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `loan_date` date NOT NULL,
  `principal_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'running',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `savings_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `savings_opening` decimal(15,2) NOT NULL DEFAULT 0.00,
  `branch_name` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lender` (`lender_name`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_no` varchar(30) NOT NULL,
  `application_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `approved_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `disbursed_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_rate` decimal(8,3) NOT NULL DEFAULT 0.000,
  `interest_type` varchar(20) NOT NULL DEFAULT 'flat',
  `monthly_payment` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tenure_months` int(11) NOT NULL DEFAULT 1,
  `installment_count` int(11) NOT NULL DEFAULT 1,
  `frequency` varchar(20) NOT NULL DEFAULT 'monthly',
  `installment_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `principal_outstanding` decimal(15,2) NOT NULL DEFAULT 0.00,
  `principal_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `charges_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `disbursed_on` date DEFAULT NULL,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_loan_no` (`loan_no`),
  UNIQUE KEY `uniq_application` (`application_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_no` varchar(30) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `apply_date` date NOT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tenure_months` int(11) NOT NULL DEFAULT 1,
  `interest_rate` decimal(8,3) NOT NULL DEFAULT 0.000,
  `interest_type` varchar(20) NOT NULL DEFAULT 'flat',
  `monthly_payment` decimal(15,2) NOT NULL DEFAULT 0.00,
  `frequency` varchar(20) NOT NULL DEFAULT 'monthly',
  `processing_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `other_charge` decimal(15,2) NOT NULL DEFAULT 0.00,
  `guarantee_note` varchar(500) DEFAULT NULL,
  `documents_note` varchar(500) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_app_no` (`app_no`),
  KEY `idx_provider` (`provider_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_id` int(11) DEFAULT NULL,
  `loan_id` int(11) DEFAULT NULL,
  `title` varchar(160) NOT NULL,
  `file_name` varchar(180) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_facilities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `provider_id` int(11) NOT NULL,
  `monthly_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `started_on` date NOT NULL,
  `stopped_on` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_facility_provider` (`provider_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_facility_months` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `facility_id` int(11) NOT NULL,
  `period_key` varchar(16) NOT NULL,
  `txn_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(15,2) NOT NULL DEFAULT 0.00,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bfm_period` (`facility_id`,`period_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_installments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `installment_no` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `principal_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `charge_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `paid_on` date DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'upcoming',
  PRIMARY KEY (`id`),
  KEY `idx_loan` (`loan_id`),
  KEY `idx_due` (`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_providers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `provider_type` varchar(30) NOT NULL DEFAULT 'bank',
  `name` varchar(160) NOT NULL,
  `branch` varchar(150) DEFAULT NULL,
  `officer_name` varchar(120) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `account_ref` varchar(80) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_provider` (`provider_type`,`name`,`branch`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bloan_txns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `installment_id` int(11) DEFAULT NULL,
  `txn_date` date NOT NULL,
  `kind` varchar(30) NOT NULL,
  `principal_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `charge_part` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(15,2) NOT NULL DEFAULT 0.00,
  `method` varchar(30) NOT NULL DEFAULT 'bank',
  `account_id` int(11) NOT NULL DEFAULT 0,
  `reference_no` varchar(80) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_loan` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brands` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cash_closing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) NOT NULL,
  `closing_date` date NOT NULL,
  `system_balance` decimal(12,2) NOT NULL,
  `counted_balance` decimal(12,2) NOT NULL,
  `difference` decimal(12,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_account` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `is_partnership_shared` tinyint(1) NOT NULL DEFAULT 0,
  `is_exchange` tinyint(1) NOT NULL DEFAULT 0,
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clip_drafts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `kind` varchar(20) NOT NULL,
  `payload` mediumtext NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `posted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status_kind` (`status`,`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clip_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `detail` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `group_id` (`group_id`),
  CONSTRAINT `contacts_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `contact_groups` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `critical_action_otps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action_key` varchar(40) NOT NULL,
  `otp_hash` varchar(64) NOT NULL,
  `channel` varchar(20) NOT NULL,
  `destination` varchar(120) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_id`,`action_key`,`used`,`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_areas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `area_name` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_call_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `outcome` varchar(20) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_customer_date` (`customer_id`,`log_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_name` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_ledger` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `module_type` varchar(50) DEFAULT 'GENERAL',
  `ref_no` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `debit` decimal(12,2) DEFAULT 0.00,
  `credit` decimal(12,2) DEFAULT 0.00,
  `running_balance` decimal(12,2) DEFAULT 0.00,
  `txn_date` date DEFAULT curdate(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `balance_field` varchar(30) NOT NULL DEFAULT 'receivable_balance',
  PRIMARY KEY (`id`),
  KEY `idx_cl_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_ledgers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `txn_type` varchar(50) NOT NULL,
  `narration` text DEFAULT NULL,
  `debit` decimal(15,2) DEFAULT 0.00,
  `credit` decimal(15,2) DEFAULT 0.00,
  `balance_type` varchar(50) DEFAULT 'receivable_balance',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_date` date NOT NULL,
  `method` varchar(30) NOT NULL DEFAULT 'CASH',
  `account_id` int(11) DEFAULT NULL,
  `reference_no` varchar(50) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `idempotency_token` varchar(80) DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` int(11) DEFAULT NULL,
  `reversal_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_payment_token` (`idempotency_token`),
  KEY `idx_customer` (`customer_id`),
  KEY `idx_pay_date` (`payment_date`,`id`),
  KEY `idx_cp_customer` (`customer_id`),
  KEY `idx_cp_pay_date` (`payment_date`),
  KEY `idx_cp_customer_date` (`customer_id`,`payment_date`),
  KEY `idx_da_cp_date` (`payment_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_rentals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `rent_amount` decimal(15,2) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('active','returned') DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_to_shop_buys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `product_details` text DEFAULT NULL,
  `buying_price` decimal(15,2) DEFAULT NULL,
  `payment_status` enum('paid','due') DEFAULT 'paid',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_withdrawals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `withdraw_date` date NOT NULL,
  `method` varchar(30) NOT NULL DEFAULT 'CASH',
  `account_id` int(11) DEFAULT NULL,
  `reference_no` varchar(50) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `idempotency_token` varchar(80) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cw_customer` (`customer_id`),
  KEY `idx_cw_date` (`withdraw_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cus_id_code` varchar(50) DEFAULT NULL,
  `area_id` int(11) DEFAULT NULL,
  `group_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `alt_phone` varchar(20) DEFAULT NULL,
  `nid_number` varchar(30) DEFAULT NULL,
  `blood_group` varchar(5) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `guarantor_name` varchar(100) DEFAULT NULL,
  `guarantor_phone` varchar(20) DEFAULT NULL,
  `guarantor_nid` varchar(30) DEFAULT NULL,
  `guarantor_photo` varchar(255) DEFAULT NULL,
  `total_due` decimal(15,2) DEFAULT 0.00,
  `credit_limit` decimal(15,2) DEFAULT 50000.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_installment_active` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `loyalty_points` int(11) DEFAULT 0,
  `custom_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_data`)),
  `next_payment_date` date DEFAULT NULL,
  `customer_code` varchar(30) NOT NULL,
  `nid` varchar(30) DEFAULT NULL,
  `is_customer` tinyint(1) NOT NULL DEFAULT 1,
  `is_supplier` tinyint(1) NOT NULL DEFAULT 0,
  `is_installment` tinyint(1) NOT NULL DEFAULT 0,
  `is_rental` tinyint(1) NOT NULL DEFAULT 0,
  `receivable_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payable_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rental_deposit_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ai_credit_score` int(11) NOT NULL DEFAULT 70,
  `ai_risk_level` varchar(20) NOT NULL DEFAULT 'Normal',
  `notes` text DEFAULT NULL,
  `additional_notes` text DEFAULT NULL,
  `pdf_file` varchar(255) DEFAULT NULL,
  `custom_requirement` text DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `next_due_amount` decimal(12,2) DEFAULT NULL,
  `due_note` varchar(255) DEFAULT NULL,
  `is_borrower` tinyint(1) NOT NULL DEFAULT 0,
  `due_watch` tinyint(1) NOT NULL DEFAULT 0,
  `due_watch_on` date DEFAULT NULL,
  `next_pay_date` date DEFAULT NULL,
  `next_pay_amount` decimal(12,2) DEFAULT 0.00,
  `linked_supplier_id` int(11) DEFAULT NULL,
  `purged_at` datetime DEFAULT NULL,
  `purged_by` int(11) DEFAULT NULL,
  `due_notify_suppressed` tinyint(1) NOT NULL DEFAULT 0,
  `agreement_signature` varchar(255) DEFAULT NULL,
  `agreement_signed_at` datetime DEFAULT NULL,
  `always_wholesale` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_customer_code` (`customer_code`),
  UNIQUE KEY `cus_id_code` (`cus_id_code`),
  UNIQUE KEY `nid_number` (`nid_number`),
  KEY `idx_cust_phone` (`phone`),
  KEY `idx_cust_name` (`name`),
  KEY `idx_cus_phone` (`phone`),
  KEY `idx_cus_name` (`name`),
  KEY `idx_cus_supplier` (`is_supplier`),
  KEY `idx_cus_code` (`cus_id_code`),
  KEY `idx_cus_due_date` (`next_due_date`),
  KEY `idx_cus_due_bal` (`receivable_balance`),
  KEY `idx_cus_due_watch` (`due_watch`),
  KEY `idx_cus_due_watch_on` (`due_watch_on`),
  KEY `idx_cust_linked_supplier` (`linked_supplier_id`),
  KEY `idx_cus_customer_code` (`customer_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_audit_closings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `close_date` date NOT NULL,
  `opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `system_closing` decimal(14,2) NOT NULL DEFAULT 0.00,
  `physical_cash` decimal(14,2) DEFAULT NULL,
  `cash_difference` decimal(14,2) DEFAULT NULL,
  `difference_note` varchar(500) DEFAULT NULL,
  `cash_in` decimal(14,2) NOT NULL DEFAULT 0.00,
  `cash_out` decimal(14,2) NOT NULL DEFAULT 0.00,
  `bank_in` decimal(14,2) NOT NULL DEFAULT 0.00,
  `mfs_in` decimal(14,2) NOT NULL DEFAULT 0.00,
  `expenses` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payments` decimal(14,2) NOT NULL DEFAULT 0.00,
  `transfer_in` decimal(14,2) NOT NULL DEFAULT 0.00,
  `transfer_out` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_da_close_date` (`close_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `damages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) DEFAULT NULL,
  `qty` decimal(15,2) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dashboard_banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `image_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dept_name` varchar(100) DEFAULT NULL,
  `total_employees` int(11) DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `dept_name` (`dept_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `display_widgets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `title` varchar(200) NOT NULL DEFAULT '',
  `message` text DEFAULT NULL,
  `icon_key` varchar(40) NOT NULL DEFAULT 'megaphone',
  `icon_color` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `icon_bg` varchar(20) NOT NULL DEFAULT '#0B1E4D',
  `text_color` varchar(20) NOT NULL DEFAULT '#1B5E20',
  `bg_color` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `accent_color` varchar(20) NOT NULL DEFAULT '#FFD600',
  `digit_color` varchar(20) NOT NULL DEFAULT '#0B1E4D',
  `digit_bg` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `label_color` varchar(20) NOT NULL DEFAULT '#E2E8F0',
  `font_size` int(11) NOT NULL DEFAULT 13,
  `font_weight` varchar(10) NOT NULL DEFAULT '700',
  `speed_seconds` int(11) NOT NULL DEFAULT 22,
  `direction` varchar(10) NOT NULL DEFAULT 'left',
  `ends_at` datetime DEFAULT NULL,
  `ended_message` varchar(255) NOT NULL DEFAULT 'সময় শেষ হয়েছে',
  `hide_when_ended` tinyint(1) NOT NULL DEFAULT 0,
  `show_days` tinyint(1) NOT NULL DEFAULT 1,
  `show_hours` tinyint(1) NOT NULL DEFAULT 1,
  `show_minutes` tinyint(1) NOT NULL DEFAULT 1,
  `show_seconds` tinyint(1) NOT NULL DEFAULT 1,
  `box_style` varchar(20) NOT NULL DEFAULT 'boxed',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `digit_font_size` int(11) NOT NULL DEFAULT 14,
  `digit_font_weight` varchar(10) NOT NULL DEFAULT '800',
  `digit_font_family` varchar(120) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `kind_enabled` (`kind`,`is_enabled`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_advances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `kind` varchar(20) NOT NULL DEFAULT 'give',
  `advance_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `previous_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `current_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `affects_cash` tinyint(1) NOT NULL DEFAULT 1,
  `idempotency_token` varchar(64) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'posted',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_adv_idem` (`idempotency_token`),
  KEY `employee_id` (`employee_id`),
  KEY `advance_date` (`advance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_hub_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `employee_name` varchar(150) DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `field_name` varchar(60) DEFAULT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `actor_name` varchar(120) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_money_adjustments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `box` varchar(20) NOT NULL,
  `adj_date` date NOT NULL,
  `delta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `emp_box` (`employee_id`,`box`,`adj_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_shop_deposits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `kind` varchar(20) NOT NULL DEFAULT 'deposit',
  `deposit_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `previous_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `current_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `idempotency_token` varchar(64) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_shop_dep_idem` (`idempotency_token`),
  KEY `employee_id` (`employee_id`),
  KEY `deposit_date` (`deposit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_snacks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `employee_name` varchar(150) DEFAULT NULL,
  `snack_date` date NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'daily',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_by_name` varchar(120) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `payout_status` varchar(20) NOT NULL DEFAULT 'pending',
  `salary_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `snack_date` (`snack_date`),
  KEY `idx_snack_payout` (`employee_id`,`payout_status`,`snack_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_work_descriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `engineer_id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_work_desc_engineer` (`engineer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_works` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `employee_name` varchar(150) DEFAULT NULL,
  `work_date` date NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `vehicle` varchar(120) DEFAULT NULL,
  `vehicle_no` varchar(60) DEFAULT NULL,
  `service_type` varchar(120) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `work_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `employee_percent` decimal(6,2) NOT NULL DEFAULT 0.00,
  `employee_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `snack` decimal(12,2) NOT NULL DEFAULT 0.00,
  `other_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shop_contribution` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_by` int(11) DEFAULT NULL,
  `created_by_name` varchar(120) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `work_time` time DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `updated_by_name` varchar(120) DEFAULT NULL,
  `customer_phone` varchar(40) DEFAULT NULL,
  `invoice_ref` varchar(100) DEFAULT NULL,
  `memo_no` varchar(100) DEFAULT NULL,
  `imei_serial` varchar(150) DEFAULT NULL,
  `bonus_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `source_type` varchar(30) NOT NULL DEFAULT 'manual',
  `source_id` int(11) DEFAULT NULL,
  `payout_status` varchar(20) NOT NULL DEFAULT 'pending',
  `salary_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `work_date` (`work_date`),
  KEY `customer_id` (`customer_id`),
  KEY `vehicle_no` (`vehicle_no`),
  KEY `idx_work_payout` (`employee_id`,`payout_status`,`work_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `designation` varchar(50) DEFAULT NULL,
  `salary` decimal(15,2) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `department_id` int(11) DEFAULT NULL,
  `salary_type` varchar(20) NOT NULL DEFAULT 'monthly',
  `photo` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `employee_code` varchar(30) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `service_share_percent` decimal(5,2) NOT NULL DEFAULT 50.00,
  `worker_type` varchar(40) NOT NULL DEFAULT 'artisan',
  `payment_type` varchar(20) NOT NULL DEFAULT 'percentage',
  `advance_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `removed_at` datetime DEFAULT NULL,
  `removed_by` int(11) DEFAULT NULL,
  `shop_deposit_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` int(11) DEFAULT NULL,
  `archive_note` varchar(255) DEFAULT NULL,
  `purged_at` datetime DEFAULT NULL,
  `purged_by` int(11) DEFAULT NULL,
  `daily_snack_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `snack_mode` varchar(20) NOT NULL DEFAULT 'none',
  `is_engineer` tinyint(1) NOT NULL DEFAULT 1,
  `is_service` tinyint(1) NOT NULL DEFAULT 0,
  `is_repair` tinyint(1) NOT NULL DEFAULT 0,
  `is_sales` tinyint(1) NOT NULL DEFAULT 0,
  `user_role` varchar(40) DEFAULT NULL,
  `name_snapshot` varchar(150) DEFAULT NULL,
  `salary_pay_day` tinyint(4) NOT NULL DEFAULT 5,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_employee_code` (`employee_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `engineers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `employee_id` int(11) DEFAULT NULL,
  `purged_at` datetime DEFAULT NULL,
  `removed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_engineer_employee` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expense_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `is_partnership_shared` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(100) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `expense_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `account_id` (`account_id`),
  KEY `idx_exp_date` (`expense_date`),
  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_access` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `role_key` varchar(20) NOT NULL DEFAULT 'member',
  `can_health` tinyint(1) NOT NULL DEFAULT 1,
  `can_money` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_bazaar_demand` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ym` char(7) NOT NULL,
  `memo_no` varchar(24) NOT NULL,
  `title` varchar(160) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ym` (`ym`),
  KEY `memo_no` (`memo_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_bazaar_lines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `demand_id` int(11) NOT NULL,
  `category` varchar(80) NOT NULL DEFAULT 'অন্যান্য',
  `name` varchar(160) NOT NULL,
  `qty` varchar(40) DEFAULT NULL,
  `unit` varchar(24) DEFAULT 'কেজি',
  `est_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_bought` tinyint(1) NOT NULL DEFAULT 0,
  `buy_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `demand_id` (`demand_id`),
  KEY `category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_book_folds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `page_no` int(11) NOT NULL,
  `note` varchar(160) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `title` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `book_fold` (`book_id`,`page_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_book_highlights` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `page_no` int(11) NOT NULL,
  `quote` varchar(500) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `book_page` (`book_id`,`page_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_book_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `page_no` int(11) NOT NULL DEFAULT 1,
  `progress_pct` int(11) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'reading',
  `read_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `book_user` (`book_id`,`user_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_book_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `page_no` int(11) NOT NULL,
  `note_text` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `book_page` (`book_id`,`page_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_book_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `page_no` int(11) NOT NULL,
  `image_file` varchar(255) NOT NULL DEFAULT '',
  `ocr_text` mediumtext DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `book_page` (`book_id`,`page_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_book_progress` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `page_no` int(11) NOT NULL DEFAULT 1,
  `status` varchar(20) NOT NULL DEFAULT 'reading',
  `updated_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `book_user` (`book_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_book_toc` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `page_no` int(11) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `book_id` (`book_id`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `author` varchar(160) DEFAULT NULL,
  `publisher` varchar(160) DEFAULT NULL,
  `subject` varchar(80) DEFAULT NULL,
  `language` varchar(40) DEFAULT NULL,
  `copies` int(11) NOT NULL DEFAULT 1,
  `buy_date` date DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `source` varchar(160) DEFAULT NULL,
  `location_note` varchar(160) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `pdf_file` varchar(255) DEFAULT NULL,
  `page_count` int(11) NOT NULL DEFAULT 0,
  `last_page` int(11) NOT NULL DEFAULT 1,
  `subtitle` varchar(255) DEFAULT NULL,
  `translator` varchar(160) DEFAULT NULL,
  `edition` varchar(80) DEFAULT NULL,
  `pub_year` varchar(12) DEFAULT NULL,
  `subcategory` varchar(80) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `cover_file` varchar(255) DEFAULT NULL,
  `file_size` int(11) NOT NULL DEFAULT 0,
  `file_type` varchar(20) DEFAULT NULL,
  `tags` varchar(500) DEFAULT NULL,
  `favorite` tinyint(1) NOT NULL DEFAULT 0,
  `read_status` varchar(20) NOT NULL DEFAULT 'not_started',
  `visibility` varchar(20) NOT NULL DEFAULT 'family',
  `updated_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `alt_mobile` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `profession` varchar(120) DEFAULT NULL,
  `organization` varchar(120) DEFAULT NULL,
  `relation_note` varchar(80) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `group_id` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_doctors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `specialist` varchar(80) DEFAULT NULL,
  `hospital` varchar(160) DEFAULT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `chamber_time` varchar(160) DEFAULT NULL,
  `appointment_date` date DEFAULT NULL,
  `last_visit` date DEFAULT NULL,
  `next_visit` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `visit_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `kind` varchar(80) DEFAULT 'অন্যান্য',
  `file_name` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `rx_date` date DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `kind` varchar(40) NOT NULL DEFAULT 'অন্যান্য',
  `event_date` date NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `ref_kind` varchar(40) DEFAULT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `event_date` (`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `spent_by` varchar(80) DEFAULT NULL,
  `purpose` varchar(200) DEFAULT NULL,
  `pay_method` varchar(40) DEFAULT 'নগদ',
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `exp_date` (`exp_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(160) NOT NULL,
  `category` varchar(80) DEFAULT NULL,
  `qty` varchar(40) DEFAULT '1',
  `buy_date` date DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `condition_note` varchar(80) DEFAULT 'ভালো',
  `location_note` varchar(160) DEFAULT NULL,
  `warranty_until` date DEFAULT NULL,
  `receipt_file` varchar(255) DEFAULT NULL,
  `maintain_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_med_buys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `medicine_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `buy_date` date DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `qty` decimal(10,2) NOT NULL DEFAULT 0.00,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `pharmacy` varchar(160) DEFAULT NULL,
  `invoice_file` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_medicines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `generic_name` varchar(160) DEFAULT NULL,
  `company` varchar(120) DEFAULT NULL,
  `strength` varchar(40) DEFAULT NULL,
  `bought_qty` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `when_to_take` varchar(160) DEFAULT NULL,
  `times_per_day` int(11) NOT NULL DEFAULT 1,
  `days_for` int(11) NOT NULL DEFAULT 0,
  `rx_date` date DEFAULT NULL,
  `refill_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `document_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'other',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `relation_name` varchar(80) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `emergency_name` varchar(120) DEFAULT NULL,
  `emergency_phone` varchar(30) DEFAULT NULL,
  `important_info` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `title` varchar(160) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_rx_lines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_id` int(11) NOT NULL,
  `medicine_id` int(11) DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `strength` varchar(40) DEFAULT NULL,
  `when_to_take` varchar(160) DEFAULT NULL,
  `times_per_day` int(11) NOT NULL DEFAULT 1,
  `days_for` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `document_id` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `family_shopping` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `category` varchar(80) DEFAULT NULL,
  `qty` varchar(40) DEFAULT NULL,
  `est_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `priority` varchar(20) DEFAULT 'মাঝারি',
  `buyer` varchar(80) DEFAULT NULL,
  `shop_name` varchar(160) DEFAULT NULL,
  `is_bought` tinyint(1) NOT NULL DEFAULT 0,
  `buy_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `idempotency_keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scope` varchar(40) NOT NULL,
  `token` varchar(80) NOT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_scope_token` (`scope`,`token`),
  KEY `idx_scope_created` (`scope`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `installment_contracts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `contract_no` varchar(100) NOT NULL,
  `product_condition` varchar(50) DEFAULT 'NEW',
  `product_details` text NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `down_payment` decimal(12,2) DEFAULT 0.00,
  `remaining_balance` decimal(12,2) NOT NULL,
  `total_installments` int(11) DEFAULT 12,
  `installment_type` varchar(50) DEFAULT 'MONTHLY',
  `status` varchar(50) DEFAULT 'ACTIVE',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `contract_letter` mediumtext DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `installments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `total_installment` int(11) DEFAULT NULL,
  `paid_installment` int(11) DEFAULT 0,
  `per_installment_amount` decimal(15,2) DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `status` enum('running','completed') DEFAULT 'running',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_damage` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `store_id` int(11) DEFAULT NULL,
  `qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `loss_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(40) NOT NULL DEFAULT 'other',
  `note` varchar(255) DEFAULT NULL,
  `damage_date` date NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'posted',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_damage_date` (`damage_date`,`id`),
  KEY `idx_damage_product` (`product_id`),
  KEY `idx_damage_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_layout_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `layout_json` longtext NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `footer_note` varchar(255) DEFAULT 'ধন্যবাদ, আবার আসবেন!',
  `show_discount` tinyint(1) NOT NULL DEFAULT 1,
  `show_payment_method` tinyint(1) NOT NULL DEFAULT 1,
  `show_address` tinyint(1) NOT NULL DEFAULT 1,
  `paper_width` varchar(10) NOT NULL DEFAULT '80mm',
  `accent_color` varchar(20) NOT NULL DEFAULT 'green',
  `pos_discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `pos_discount_auto` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `islamic_audio_prefs` (
  `id` tinyint(3) unsigned NOT NULL,
  `show_home_fab` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `islamic_audio_tracks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `display_serial` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `speaker` varchar(200) NOT NULL DEFAULT '',
  `category` varchar(60) NOT NULL DEFAULT 'general',
  `file_name` varchar(220) NOT NULL,
  `duration_sec` decimal(10,2) NOT NULL DEFAULT 0.00,
  `file_size_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `orig_size_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `source_type` varchar(20) NOT NULL DEFAULT 'upload',
  `source_url` varchar(2048) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_serial` (`display_serial`),
  KEY `idx_pub` (`is_published`,`sort_order`,`display_serial`),
  KEY `idx_cat` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `leave_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `leave_type` varchar(50) NOT NULL DEFAULT 'সাধারণ ছুটি',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) NOT NULL DEFAULT 1,
  `reason` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `applied_at` datetime DEFAULT current_timestamp(),
  `decided_by` int(11) DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ledger_provenance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL,
  `ref_id` int(11) NOT NULL,
  `stamp` varchar(24) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `prev_hash` char(64) NOT NULL DEFAULT '',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `label` varchar(80) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_stamp` (`stamp`),
  UNIQUE KEY `uniq_kind_ref` (`kind`,`ref_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ledger_provenance_meta` (
  `id` int(11) NOT NULL,
  `pepper` varchar(64) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `requested_amount` decimal(12,2) NOT NULL,
  `requested_term_months` int(11) NOT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `guarantor_name` varchar(150) DEFAULT NULL,
  `guarantor_phone` varchar(20) DEFAULT NULL,
  `status` enum('pending','approved','rejected','disbursed','cancelled') NOT NULL DEFAULT 'pending',
  `applied_by` int(11) DEFAULT NULL,
  `applied_at` datetime DEFAULT current_timestamp(),
  `decided_by` int(11) DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decision_note` varchar(255) DEFAULT NULL,
  `resulting_loan_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `product_id` (`product_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_fees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `fee_type` enum('processing','penalty','other') NOT NULL DEFAULT 'other',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `charged_by` int(11) DEFAULT NULL,
  `charged_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_installments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `installment_no` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `installment_amount` decimal(14,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loan` (`loan_id`),
  KEY `idx_due` (`due_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `interest_type` enum('flat','reducing') NOT NULL DEFAULT 'flat',
  `default_term_months` int(11) NOT NULL DEFAULT 12,
  `min_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `processing_fee_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `penalty_rate_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_recovery_actions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `action_type` enum('call','visit','notice','legal','other') NOT NULL DEFAULT 'call',
  `action_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `done_by` int(11) DEFAULT NULL,
  `next_follow_up_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_repayment_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `installment_no` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `due_principal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_interest` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','partial','paid','overdue') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`),
  KEY `due_date` (`due_date`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_restructure_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `old_amount` decimal(12,2) NOT NULL,
  `old_term_months` int(11) NOT NULL,
  `old_interest_rate` decimal(5,2) NOT NULL,
  `new_amount` decimal(12,2) NOT NULL,
  `new_term_months` int(11) NOT NULL,
  `new_interest_rate` decimal(5,2) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `restructured_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grace_period_days` int(11) NOT NULL DEFAULT 3,
  `default_penalty_rate_percent` decimal(5,2) NOT NULL DEFAULT 2.00,
  `require_guarantor` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_settlements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `settlement_type` enum('full_payment','early_settlement','written_off') NOT NULL DEFAULT 'full_payment',
  `waived_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `settled_by` int(11) DEFAULT NULL,
  `settled_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loan_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `txn_type` varchar(20) NOT NULL,
  `txn_date` date NOT NULL,
  `total_amount` decimal(14,2) NOT NULL,
  `principal_part` decimal(14,2) NOT NULL DEFAULT 0.00,
  `interest_part` decimal(14,2) NOT NULL DEFAULT 0.00,
  `charge_part` decimal(14,2) NOT NULL DEFAULT 0.00,
  `account_id` int(11) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_loan` (`loan_id`),
  KEY `idx_type` (`txn_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `person_name` varchar(100) NOT NULL,
  `type` enum('taken','given') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `paid_amount` decimal(15,2) DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `customer_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `application_id` int(11) DEFAULT NULL,
  `interest_rate` decimal(5,2) DEFAULT NULL,
  `interest_type` varchar(20) DEFAULT NULL,
  `term_months` int(11) DEFAULT NULL,
  `disbursed_at` datetime DEFAULT NULL,
  `disbursed_by` int(11) DEFAULT NULL,
  `disbursement_account_id` int(11) DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(190) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_time` (`username`,`attempted_at`),
  KEY `idx_ip_time` (`ip`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `merchants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `module_controls` (
  `module_key` varchar(40) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `reason` varchar(255) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`module_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `notification_type` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notification_user` (`user_id`,`is_read`),
  KEY `idx_notification_schedule` (`scheduled_at`,`is_read`),
  KEY `idx_notification_reference` (`reference_type`,`reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `doc_category` varchar(30) NOT NULL DEFAULT 'owner',
  `ref_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(20) DEFAULT NULL,
  `file_size` int(11) NOT NULL DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_odoc_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_loan_disbursements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `bank_id` int(11) DEFAULT NULL,
  `disbursement_date` date NOT NULL,
  `approved_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `disbursed_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `processing_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `other_charges` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_amount_received` decimal(14,2) NOT NULL DEFAULT 0.00,
  `bank_ref_no` varchar(100) DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_old_loan` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_loan_installments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `installment_no` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `principal_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `interest_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `other_charges` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_installment` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'upcoming',
  PRIMARY KEY (`id`),
  KEY `idx_oli_loan` (`loan_id`),
  KEY `idx_oli_due` (`due_date`),
  KEY `idx_oli_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_loan_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `installment_id` int(11) DEFAULT NULL,
  `payment_date` date NOT NULL,
  `principal_paid` decimal(14,2) NOT NULL DEFAULT 0.00,
  `interest_paid` decimal(14,2) NOT NULL DEFAULT 0.00,
  `penalty_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_payment` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(30) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `collected_by` int(11) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_olp_loan` (`loan_id`),
  KEY `idx_olp_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `bank_id` int(11) DEFAULT NULL,
  `loan_type` varchar(80) DEFAULT NULL,
  `loan_purpose` varchar(255) DEFAULT NULL,
  `approved_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `interest_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `loan_term_months` int(11) NOT NULL DEFAULT 0,
  `installment_count` int(11) NOT NULL DEFAULT 0,
  `installment_frequency` varchar(20) NOT NULL DEFAULT 'monthly',
  `installment_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `approval_date` date DEFAULT NULL,
  `disbursement_date` date DEFAULT NULL,
  `total_payable` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `outstanding_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ol_owner` (`owner_id`),
  KEY `idx_ol_bank` (`bank_id`),
  KEY `idx_ol_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_savings_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `account_opening_date` date NOT NULL,
  `opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `current_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_osa_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_savings_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `savings_account_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `txn_date` date NOT NULL,
  `txn_type` varchar(20) NOT NULL DEFAULT 'deposit',
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `previous_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `new_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(30) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `collected_by` int(11) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ost_account` (`savings_account_id`),
  KEY `idx_ost_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_savings_withdrawals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `savings_account_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `withdrawal_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `previous_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `remaining_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `paid_by` int(11) DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_osw_account` (`savings_account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_transaction_ledger` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `loan_id` int(11) DEFAULT NULL,
  `savings_account_id` int(11) DEFAULT NULL,
  `txn_date` date NOT NULL,
  `txn_type` varchar(30) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `debit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reference` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_otl_owner` (`owner_id`),
  KEY `idx_otl_loan` (`loan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_color_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page_key` varchar(255) NOT NULL,
  `header_color` varchar(20) NOT NULL,
  `primary_color` varchar(20) NOT NULL,
  `secondary_color` varchar(20) NOT NULL,
  `accent_color` varchar(20) NOT NULL,
  `gold_color` varchar(20) NOT NULL,
  `bg_color` varchar(20) NOT NULL,
  `surface_color` varchar(20) NOT NULL,
  `text_color` varchar(20) NOT NULL,
  `muted_color` varchar(20) NOT NULL,
  `sidebar_color` varchar(20) NOT NULL,
  `border_color` varchar(20) NOT NULL,
  `danger_color` varchar(20) NOT NULL,
  `clock_color` varchar(20) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_page_color_key` (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_acct_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `actor_id` int(11) DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `entity` varchar(40) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `period_ym` char(7) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_entity` (`entity`,`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_acct_balance_edits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_id` int(11) NOT NULL,
  `period_ym` char(7) NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_partner_period` (`partner_id`,`period_ym`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_acct_books_start` (
  `id` tinyint(4) NOT NULL,
  `start_date` date NOT NULL,
  `opening_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `opening_note` varchar(255) DEFAULT NULL,
  `set_at` datetime NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_acct_expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `expense_date` date NOT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'other',
  `description` varchar(255) NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `period_ym` char(7) NOT NULL,
  `reference` varchar(80) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `voucher_no` varchar(40) DEFAULT NULL,
  `payee` varchar(120) DEFAULT NULL,
  `payment_method` varchar(40) NOT NULL DEFAULT 'cash',
  `receipt_path` varchar(255) DEFAULT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'active',
  `void_reason` varchar(255) DEFAULT NULL,
  `voided_by` int(11) DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `idempotency_token` varchar(80) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_period` (`period_ym`),
  KEY `idx_date` (`expense_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_acct_months` (
  `period_ym` char(7) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `closed_by` int(11) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`period_ym`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_acct_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_id` int(11) NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_method` varchar(40) NOT NULL DEFAULT 'cash',
  `period_ym` char(7) NOT NULL,
  `reference` varchar(80) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_partner` (`partner_id`),
  KEY `idx_period` (`period_ym`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_capital_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_id` int(11) NOT NULL,
  `type` varchar(25) NOT NULL DEFAULT 'investment',
  `amount` decimal(14,2) NOT NULL,
  `transaction_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_partner` (`partner_id`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_expense_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(40) NOT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`),
  KEY `idx_active` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_audit` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `event_id` varchar(70) NOT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` varchar(80) DEFAULT NULL,
  `period_ym` char(7) DEFAULT NULL,
  `before_json` longtext DEFAULT NULL,
  `after_json` longtext DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pv2_audit_event` (`event_id`),
  KEY `idx_pv2_audit_entity` (`entity_type`,`entity_id`),
  KEY `idx_pv2_audit_period` (`period_ym`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_category_rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `partner_one_id` int(11) NOT NULL,
  `partner_one_ratio` decimal(7,4) NOT NULL DEFAULT 50.0000,
  `partner_two_id` int(11) NOT NULL,
  `partner_two_ratio` decimal(7,4) NOT NULL DEFAULT 50.0000,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pv2_cat_rule_start` (`category_id`,`effective_from`),
  KEY `idx_pv2_cat_rule_effective` (`category_id`,`effective_from`,`effective_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_direct_costs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `cost_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `reference` varchar(90) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'approved',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pv2_direct_ref` (`reference`),
  KEY `idx_pv2_direct_sale` (`sale_id`,`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `expense_date` date NOT NULL,
  `voucher_no` varchar(80) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_method` varchar(40) NOT NULL DEFAULT 'cash',
  `payer_type` varchar(20) NOT NULL DEFAULT 'business',
  `payer_partner_id` int(11) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'approved',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `voided_by` int(11) DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `void_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pv2_expense_voucher` (`voucher_no`),
  KEY `idx_pv2_expense_date` (`expense_date`),
  KEY `idx_pv2_expense_partner` (`payer_partner_id`),
  KEY `idx_pv2_expense_account` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_months` (
  `period_ym` char(7) NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `snapshot_json` longtext DEFAULT NULL,
  `snapshot_hash` char(64) DEFAULT NULL,
  `closed_by` int(11) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `reopened_by` int(11) DEFAULT NULL,
  `reopened_at` datetime DEFAULT NULL,
  `close_note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`period_ym`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_id` int(11) NOT NULL,
  `movement_date` date NOT NULL,
  `movement_type` varchar(40) NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_method` varchar(40) NOT NULL DEFAULT 'cash',
  `account_id` int(11) DEFAULT NULL,
  `reference` varchar(90) NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'posted',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `reversed_by` int(11) DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversal_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pv2_movement_ref` (`reference`),
  KEY `idx_pv2_move_partner_date` (`partner_id`,`movement_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_product_rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `partner_one_id` int(11) NOT NULL,
  `partner_one_ratio` decimal(7,4) NOT NULL DEFAULT 50.0000,
  `partner_two_id` int(11) NOT NULL,
  `partner_two_ratio` decimal(7,4) NOT NULL DEFAULT 50.0000,
  `terms` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pv2_rule_start` (`product_id`,`effective_from`),
  KEY `idx_pv2_rule_effective` (`product_id`,`effective_from`,`effective_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_v2_settings` (
  `id` tinyint(4) NOT NULL,
  `cutoff_date` date NOT NULL,
  `initialized_by` int(11) DEFAULT NULL,
  `initialized_at` datetime DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_withdrawals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `withdrawal_date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_partner` (`partner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `share_percentage` decimal(5,2) NOT NULL DEFAULT 50.00,
  `created_at` datetime DEFAULT current_timestamp(),
  `partner_type` varchar(30) NOT NULL DEFAULT 'equity',
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `join_date` date DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `initial_capital` decimal(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partnership_adjustments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `adjustment_date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partnership_openings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partner_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `as_of_date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_partner` (`partner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `party_balance_adjustments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `party_type` varchar(16) NOT NULL,
  `party_id` int(11) NOT NULL,
  `memo_no` varchar(50) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `kind` varchar(24) NOT NULL,
  `reason` varchar(500) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_party` (`party_type`,`party_id`),
  KEY `idx_memo` (`memo_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_otps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `otp_hash` varchar(64) NOT NULL,
  `channel` varchar(20) NOT NULL,
  `destination` varchar(120) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_otp` (`user_id`,`used`,`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `salary_month` varchar(20) DEFAULT NULL,
  `salary_year` int(11) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `payment_date` timestamp NULL DEFAULT current_timestamp(),
  `status` enum('Paid','Pending') DEFAULT 'Paid',
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  CONSTRAINT `payroll_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `personal_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `type` enum('income','expense') NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pf_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `parent_group` varchar(50) NOT NULL DEFAULT 'অন্যান্য',
  `type` varchar(10) NOT NULL DEFAULT 'expense',
  `icon` varchar(10) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pf_family_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'other',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pf_merchants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pf_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `txn_date` date NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `to_account_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `merchant_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `source_label` varchar(150) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `related_txn_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_account` (`account_id`),
  KEY `idx_date` (`txn_date`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_title_line` (
  `id` tinyint(3) unsigned NOT NULL,
  `line_text` text NOT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `text_color` varchar(20) NOT NULL DEFAULT '#0D47A1',
  `font_size` int(11) NOT NULL DEFAULT 13,
  `font_weight` varchar(10) NOT NULL DEFAULT '800',
  `font_family` varchar(120) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `positions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `position_name` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_position_name` (`position_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_serials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) DEFAULT NULL,
  `serial_no` varchar(80) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'in_stock',
  `customer_id` int(11) DEFAULT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `job_id` int(11) DEFAULT NULL,
  `warranty_months` int(11) NOT NULL DEFAULT 0,
  `warranty_expiry` date DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `store_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_serial_no` (`serial_no`),
  KEY `idx_serial_product` (`product_id`),
  KEY `idx_serial_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_unit_factors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `from_unit_id` int(11) NOT NULL,
  `to_unit_id` int(11) NOT NULL,
  `factor` decimal(18,6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_factor` (`product_id`,`from_unit_id`,`to_unit_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_unit_map` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `can_purchase` tinyint(1) NOT NULL DEFAULT 1,
  `can_sell` tinyint(1) NOT NULL DEFAULT 1,
  `is_base` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_product_unit` (`product_id`,`unit_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_unit_prices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `purchase_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `wholesale_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dealer_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_price` (`product_id`,`unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_units` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `unit_name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `purchase_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `wholesale_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dealer_price` decimal(15,2) DEFAULT 0.00,
  `sale_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `stock` decimal(15,2) DEFAULT 0.00,
  `min_stock` decimal(15,2) DEFAULT 5.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `brand_id` int(11) DEFAULT 0,
  `unit_id` int(11) DEFAULT 1,
  `qr_code` varchar(255) DEFAULT NULL,
  `shelf_location` varchar(100) DEFAULT NULL,
  `oem_code` varchar(80) DEFAULT NULL,
  `supplier_code` varchar(80) DEFAULT NULL,
  `is_old_battery` tinyint(1) NOT NULL DEFAULT 0,
  `barcode` varchar(64) DEFAULT NULL,
  `manufacturer_name` varchar(150) DEFAULT NULL,
  `sub_category` varchar(100) DEFAULT NULL,
  `product_type` varchar(32) NOT NULL DEFAULT 'part',
  `short_description` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `highlights` text DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  `reference_no` varchar(80) DEFAULT NULL,
  `vat_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `moq` decimal(10,2) NOT NULL DEFAULT 1.00,
  `warranty_months` int(11) DEFAULT NULL,
  `warranty_type` varchar(80) DEFAULT NULL,
  `return_policy` text DEFAULT NULL,
  `model_name` varchar(120) DEFAULT NULL,
  `size_label` varchar(80) DEFAULT NULL,
  `color_label` varchar(80) DEFAULT NULL,
  `weight_kg` decimal(10,3) DEFAULT NULL,
  `country_origin` varchar(80) DEFAULT NULL,
  `hs_code` varchar(32) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `seo_title` varchar(180) DEFAULT NULL,
  `seo_keywords` varchar(255) DEFAULT NULL,
  `rental_qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `damaged_qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `sku_2` (`sku`),
  KEY `name` (`name`),
  KEY `stock` (`stock`),
  KEY `idx_prod_status` (`status`),
  KEY `idx_prod_barcode` (`barcode`),
  KEY `idx_pro_name` (`name`),
  KEY `idx_pro_sku` (`sku`),
  KEY `idx_pro_status` (`status`),
  KEY `idx_pro_barcode` (`barcode`),
  KEY `idx_pro_min_stock` (`min_stock`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profit_allocation_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `allocation_id` int(11) NOT NULL,
  `partner_id` int(11) NOT NULL,
  `share_percentage_used` decimal(5,2) NOT NULL,
  `allocated_amount` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_allocation` (`allocation_id`),
  KEY `idx_partner` (`partner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profit_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `period_label` varchar(100) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `gross_profit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_expenses` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_adjustments` decimal(14,2) NOT NULL DEFAULT 0.00,
  `net_profit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'proposed',
  `created_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_drafts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `draft_number` varchar(40) NOT NULL DEFAULT '',
  `supplier_id` int(11) DEFAULT NULL,
  `memo_no` varchar(50) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `items_json` mediumtext NOT NULL,
  `expenses_json` mediumtext DEFAULT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `account_id` int(11) DEFAULT NULL,
  `payment_type` varchar(10) NOT NULL DEFAULT 'cash',
  `grand_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_by` int(11) DEFAULT NULL,
  `store_id` int(11) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pd_status` (`status`),
  KEY `idx_pd_user` (`created_by`),
  KEY `idx_pd_store` (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `memo_no` varchar(50) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `expense_type` varchar(50) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_memo` (`memo_no`),
  KEY `idx_pex_memo` (`memo_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_memo_adjustments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `memo_no` varchar(50) NOT NULL,
  `supplier_id` int(11) NOT NULL DEFAULT 0,
  `discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rounding` decimal(12,2) NOT NULL DEFAULT 0.00,
  `special_discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pma_memo` (`supplier_id`,`memo_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_memo_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `memo_no` varchar(50) NOT NULL,
  `action` varchar(40) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `old_json` longtext DEFAULT NULL,
  `new_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_memo_audit` (`memo_no`),
  KEY `idx_audit_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_payment_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL,
  `source_memo` varchar(50) NOT NULL,
  `target_memo` varchar(50) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_alloc_source` (`source_memo`),
  KEY `idx_alloc_target` (`target_memo`),
  KEY `idx_alloc_supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_return_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `purchased_qty` decimal(10,2) DEFAULT NULL,
  `returned_qty` decimal(10,2) NOT NULL,
  `free_qty` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit_price` decimal(12,2) NOT NULL,
  `line_total` decimal(14,2) NOT NULL,
  `unit_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_return` (`return_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_return_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_id` int(11) NOT NULL,
  `action` varchar(30) NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) DEFAULT NULL,
  `comment` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_return` (`return_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_no` varchar(30) NOT NULL,
  `credit_note_no` varchar(30) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `supplier_name` varchar(100) DEFAULT NULL,
  `memo_no` varchar(50) DEFAULT NULL,
  `return_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `refund_type` varchar(20) NOT NULL DEFAULT 'supplier_credit',
  `account_id` int(11) DEFAULT NULL,
  `inspection_status` varchar(20) NOT NULL DEFAULT 'pending',
  `inspection_note` varchar(255) DEFAULT NULL,
  `supplier_response` varchar(20) NOT NULL DEFAULT 'pending',
  `supplier_response_note` varchar(255) DEFAULT NULL,
  `dispatch_date` date DEFAULT NULL,
  `dispatch_note` varchar(255) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `reason_category` varchar(30) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_no` (`return_no`),
  KEY `idx_status` (`status`),
  KEY `idx_supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `memo_no` varchar(50) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `qty` decimal(10,2) NOT NULL,
  `purchase_price` decimal(10,2) NOT NULL,
  `wholesale_price` decimal(10,2) NOT NULL,
  `dealer_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(10,2) NOT NULL,
  `total_cost` decimal(10,2) NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `payment_type` varchar(10) NOT NULL DEFAULT 'cash',
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` varchar(500) DEFAULT NULL,
  `store_id` int(11) DEFAULT NULL,
  `previous_supplier_due` decimal(12,2) DEFAULT NULL,
  `previous_customer_balance` decimal(12,2) DEFAULT NULL,
  `supplier_due_after` decimal(12,2) DEFAULT NULL,
  `customer_balance_after` decimal(12,2) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `base_qty` decimal(18,6) DEFAULT NULL,
  `free_qty` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_at` (`created_at`),
  KEY `idx_pur_customer_id` (`customer_id`),
  KEY `idx_supplier_memo` (`supplier_id`,`memo_no`),
  KEY `idx_pur_memo` (`memo_no`),
  KEY `idx_pur_supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_accruals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `accrual_no` varchar(50) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `period_key` varchar(24) NOT NULL,
  `period_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rate_used` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rate_type` varchar(20) NOT NULL DEFAULT 'DAILY',
  `ledger_ref` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_racc_period` (`contract_id`,`period_key`),
  KEY `idx_racc_cust` (`customer_id`),
  KEY `idx_racc_date` (`period_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_agreement_signs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agreement_id` int(11) NOT NULL,
  `version_no` int(11) NOT NULL DEFAULT 1,
  `role` varchar(20) NOT NULL,
  `signer_name` varchar(180) DEFAULT NULL,
  `signed_at` datetime NOT NULL,
  `ip` varchar(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `sha256` char(64) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ras_agr` (`agreement_id`),
  KEY `idx_ras_role` (`agreement_id`,`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_agreements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agreement_no` varchar(40) NOT NULL,
  `version_no` int(11) NOT NULL DEFAULT 1,
  `contract_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `customer_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'DRAFT',
  `customer_code` varchar(40) DEFAULT NULL,
  `customer_name` varchar(180) NOT NULL DEFAULT '',
  `father_or_spouse` varchar(180) DEFAULT NULL,
  `nid` varchar(40) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `phone_alt` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `present_address` text DEFAULT NULL,
  `occupation` varchar(180) DEFAULT NULL,
  `customer_extra` text DEFAULT NULL,
  `item_name` varchar(255) NOT NULL DEFAULT '',
  `product_sku` varchar(80) DEFAULT NULL,
  `serial_no` varchar(80) DEFAULT NULL,
  `qty` decimal(12,3) NOT NULL DEFAULT 1.000,
  `item_condition` varchar(180) DEFAULT NULL,
  `security_deposit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rent_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rate_type` varchar(20) NOT NULL DEFAULT 'DAILY',
  `rent_pay_on` varchar(80) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `agreement_date` date DEFAULT NULL,
  `other_charges` text DEFAULT NULL,
  `guarantor_code` varchar(40) DEFAULT NULL,
  `guarantor_name` varchar(180) DEFAULT NULL,
  `guarantor_father` varchar(180) DEFAULT NULL,
  `guarantor_nid` varchar(40) DEFAULT NULL,
  `guarantor_phone` varchar(30) DEFAULT NULL,
  `guarantor_phone_alt` varchar(30) DEFAULT NULL,
  `guarantor_address` text DEFAULT NULL,
  `guarantor_occupation` varchar(180) DEFAULT NULL,
  `guarantor_relation` varchar(80) DEFAULT NULL,
  `guarantor_extra` text DEFAULT NULL,
  `special_terms` text DEFAULT NULL,
  `terms_snapshot` mediumtext DEFAULT NULL,
  `verify_ref` varchar(24) DEFAULT NULL,
  `customer_signed_at` datetime DEFAULT NULL,
  `guarantor_signed_at` datetime DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_agr_ver` (`agreement_no`,`version_no`),
  KEY `idx_agr_contract` (`contract_id`),
  KEY `idx_agr_customer` (`customer_id`),
  KEY `idx_agr_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_name` varchar(40) NOT NULL,
  `row_id` int(11) NOT NULL,
  `action` varchar(20) NOT NULL,
  `old_json` text DEFAULT NULL,
  `new_json` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_raud_row` (`table_name`,`row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_contracts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `rental_no` varchar(100) NOT NULL,
  `item_name` text NOT NULL,
  `security_deposit` decimal(12,2) NOT NULL,
  `rent_rate` decimal(12,2) NOT NULL,
  `rate_type` varchar(50) DEFAULT 'DAILY',
  `status` varchar(50) DEFAULT 'ACTIVE',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `last_charged_date` date DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `owner_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `owner_cycle` varchar(16) NOT NULL DEFAULT 'monthly',
  `owner_custom_days` int(11) NOT NULL DEFAULT 7,
  `owner_start_date` date DEFAULT NULL,
  `vehicle_no` varchar(40) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_sku` varchar(80) DEFAULT NULL,
  `serial_no` varchar(80) DEFAULT NULL,
  `barcode` varchar(80) DEFAULT NULL,
  `product_category` varchar(120) DEFAULT NULL,
  `qty` decimal(12,3) NOT NULL DEFAULT 1.000,
  `start_date` date DEFAULT NULL,
  `expected_return` date DEFAULT NULL,
  `billing_start` date DEFAULT NULL,
  `billing_day` tinyint(4) NOT NULL DEFAULT 1,
  `billing_method` varchar(24) NOT NULL DEFAULT 'calendar_month',
  `advance_usage` tinyint(1) NOT NULL DEFAULT 0,
  `account_id` int(11) DEFAULT NULL,
  `payment_method` varchar(30) NOT NULL DEFAULT 'CASH',
  `notes` text DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `pause_start` date DEFAULT NULL,
  `pause_end` date DEFAULT NULL,
  `late_fee_type` varchar(20) NOT NULL DEFAULT 'none',
  `late_fee_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `returned_at` datetime DEFAULT NULL,
  `return_condition` varchar(40) DEFAULT NULL,
  `meter_reading` varchar(40) DEFAULT NULL,
  `damage_notes` text DEFAULT NULL,
  `damage_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `received_by` int(11) DEFAULT NULL,
  `parent_contract_id` int(11) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `term_months` int(11) NOT NULL DEFAULT 0,
  `term_days` int(11) NOT NULL DEFAULT 0,
  `follow_date` date DEFAULT NULL,
  `follow_amount` decimal(12,2) DEFAULT NULL,
  `follow_note` varchar(255) DEFAULT NULL,
  `monthly_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `contract_letter` mediumtext DEFAULT NULL,
  `rental_source` varchar(12) NOT NULL DEFAULT 'OWN',
  `item_kind` varchar(24) NOT NULL DEFAULT 'product',
  `owner_deposit` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_rc_status_start` (`status`,`start_date`),
  KEY `idx_rc_serial` (`serial_no`),
  KEY `idx_rc_product` (`product_id`),
  KEY `idx_rc_expected` (`expected_return`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_deposit_moves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `move_no` varchar(40) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `kind` varchar(16) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_after` decimal(12,2) NOT NULL DEFAULT 0.00,
  `account_id` int(11) DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `ledger_ref` varchar(50) DEFAULT NULL,
  `reversed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rdm_contract` (`contract_id`),
  KEY `idx_rdm_customer` (`customer_id`),
  KEY `idx_rdm_kind` (`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_hire_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pay_no` varchar(40) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `account_id` int(11) DEFAULT NULL,
  `payment_method` varchar(30) NOT NULL DEFAULT 'CASH',
  `pay_date` date NOT NULL,
  `reference_no` varchar(80) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `ledger_ref` varchar(50) DEFAULT NULL,
  `reversed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rhp_pay_no` (`pay_no`),
  KEY `idx_rhp_contract` (`contract_id`),
  KEY `idx_rhp_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contract_id` int(11) NOT NULL,
  `field_name` varchar(60) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rh_contract` (`contract_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_owner_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `method` varchar(30) NOT NULL DEFAULT 'CASH',
  `paid_at` datetime NOT NULL,
  `ref` varchar(80) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'posted',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rop_owner` (`owner_id`),
  KEY `idx_rop_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_owners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `pay_cycle` varchar(16) NOT NULL DEFAULT 'monthly',
  `pay_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `custom_days` int(11) NOT NULL DEFAULT 7,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `vehicle_no` varchar(40) DEFAULT NULL,
  `vehicle_name` varchar(120) DEFAULT NULL,
  `entry_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ro_status` (`status`),
  KEY `idx_ro_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` varchar(255) NOT NULL DEFAULT '',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_stock_moves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contract_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `kind` varchar(20) NOT NULL,
  `serial_no` varchar(80) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rsm_contract` (`contract_id`),
  KEY `idx_rsm_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_vehicles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `vehicle_no` varchar(40) NOT NULL,
  `vehicle_name` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rv_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_key` varchar(50) NOT NULL,
  `module_key` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_role_module` (`role_key`,`module_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `salaries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `month_year` varchar(20) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `base_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `bonus_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `deduction_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `snacks_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `commission_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `house_rent_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `medical_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `transport_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `other_allowance_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fine_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `late_deduction_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `advance_cut_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `gross_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(20) NOT NULL DEFAULT 'cash',
  `reference_number` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(50) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'paid',
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` int(11) DEFAULT NULL,
  `reverse_note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `reference_no` varchar(80) DEFAULT NULL,
  `advance_cut` decimal(15,2) NOT NULL DEFAULT 0.00,
  `pay_mode_snapshot` varchar(20) DEFAULT NULL,
  `pay_rule_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_due_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','partial','paid','overdue','cancelled') NOT NULL DEFAULT 'pending',
  `note` varchar(255) DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_due_customer` (`customer_id`),
  KEY `idx_due_sale` (`sale_id`),
  KEY `idx_due_date_status` (`due_date`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_exchange_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL DEFAULT '',
  `qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `exchange_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `sale_id` (`sale_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `qty` decimal(15,2) DEFAULT NULL,
  `purchase_price` decimal(15,2) DEFAULT NULL,
  `sale_price` decimal(15,2) DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `legacy_key` varchar(96) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `base_qty` decimal(18,6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sale_item_legacy_key` (`legacy_key`),
  KEY `sale_id` (`sale_id`),
  KEY `product_id` (`product_id`),
  KEY `idx_si_sale` (`sale_id`),
  KEY `idx_si_product` (`product_id`),
  CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `reference_number` varchar(100) DEFAULT NULL,
  `payment_status` enum('planned','posted','reversed') NOT NULL DEFAULT 'posted',
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sale_payments_sale` (`sale_id`),
  KEY `idx_sale_payments_account` (`account_id`),
  KEY `idx_sale_payments_status` (`payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_return_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `original_qty` decimal(10,2) DEFAULT NULL,
  `returned_qty` decimal(10,2) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `discount_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `line_reason` varchar(100) DEFAULT NULL,
  `line_total` decimal(14,2) NOT NULL,
  `is_replacement` tinyint(1) NOT NULL DEFAULT 0,
  `return_to_stock` tinyint(1) NOT NULL DEFAULT 1,
  `unit_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_return` (`return_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) DEFAULT NULL,
  `total_return_amount` decimal(12,2) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `return_date` timestamp NULL DEFAULT current_timestamp(),
  `product_id` int(11) DEFAULT NULL,
  `qty` decimal(10,2) DEFAULT NULL,
  `return_type` enum('with_invoice','without_invoice','exchange') NOT NULL DEFAULT 'with_invoice',
  `customer_name` varchar(100) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `exchange_product_id` int(11) DEFAULT NULL,
  `exchange_qty` decimal(10,2) DEFAULT NULL,
  `price_difference` decimal(12,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sr_sale` (`sale_id`),
  KEY `idx_sr_date` (`return_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_returns_v2` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_no` varchar(30) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `sales_type` varchar(20) NOT NULL DEFAULT 'retail',
  `return_type` varchar(30) NOT NULL DEFAULT 'invoice_based',
  `return_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `previous_due` decimal(14,2) DEFAULT NULL,
  `balance_after` decimal(14,2) DEFAULT NULL,
  `exchange_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `customer_adjustment` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_status` varchar(20) NOT NULL DEFAULT 'pending',
  `account_id` int(11) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `refund_method` varchar(20) NOT NULL DEFAULT 'customer_balance',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` varchar(500) DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_no` (`return_no`),
  KEY `idx_status` (`status`),
  KEY `idx_customer` (`customer_id`),
  KEY `idx_sale` (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) DEFAULT NULL,
  `engineer_id` int(11) DEFAULT NULL,
  `service_type` varchar(255) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `engineer_name` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_id` (`sale_id`),
  CONSTRAINT `sale_services_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_submit_guards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `fingerprint` char(64) NOT NULL,
  `sale_id` int(10) unsigned NOT NULL,
  `invoice_number` varchar(64) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sale_guard_user_fp` (`user_id`,`fingerprint`,`created_at`),
  KEY `idx_sale_guard_sale` (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_warranties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `serial_no` varchar(255) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_id` (`sale_id`),
  CONSTRAINT `sale_warranties_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_type` enum('Retail','Registered') DEFAULT 'Retail',
  `guest_customer_name` varchar(150) DEFAULT NULL,
  `guest_customer_phone` varchar(30) DEFAULT NULL,
  `guest_customer_note` varchar(255) DEFAULT NULL,
  `status` enum('draft','completed','cancelled') NOT NULL DEFAULT 'completed',
  `total_bill` decimal(15,2) NOT NULL,
  `discount` decimal(15,2) DEFAULT 0.00,
  `vat_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `service_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `rounding_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `net_payable` decimal(15,2) NOT NULL,
  `paid_amount` decimal(15,2) NOT NULL,
  `due_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `previous_customer_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `due_adjustment_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `customer_balance_after` decimal(15,2) NOT NULL DEFAULT 0.00,
  `change_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `draft_note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `account_id` int(11) DEFAULT NULL,
  `sale_date` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  `offline_client_ref` varchar(80) DEFAULT NULL,
  `store_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `exchange_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cash_paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `vehicle_no` varchar(40) DEFAULT NULL,
  `next_pay_date` date DEFAULT NULL,
  `next_pay_amount` decimal(12,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sales_invoice_number` (`invoice_number`),
  UNIQUE KEY `uniq_offline_client_ref` (`offline_client_ref`),
  KEY `account_id` (`account_id`),
  KEY `sale_date` (`sale_date`),
  KEY `idx_sales_customer_id` (`customer_id`),
  KEY `idx_sales_status` (`status`),
  KEY `idx_sales_customer_status` (`customer_id`,`status`),
  KEY `idx_sales_guest_phone` (`guest_customer_phone`),
  KEY `idx_sales_created_at` (`created_at`),
  KEY `idx_sales_date` (`sale_date`),
  KEY `idx_sales_status_updated` (`status`,`updated_at`),
  KEY `idx_sales_customer` (`customer_id`),
  KEY `idx_sales_store` (`store_id`),
  KEY `idx_sales_invoice` (`invoice_number`),
  KEY `idx_sales_customer_date` (`customer_id`,`sale_date`),
  KEY `idx_da_sales_date_status` (`sale_date`,`status`),
  CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_commissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `service_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 50.00,
  `commission_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','paid') NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `shop_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `engineer_id` int(11) DEFAULT NULL,
  `service_type` varchar(255) DEFAULT NULL,
  `payout_id` int(11) DEFAULT NULL,
  `source_type` varchar(30) NOT NULL DEFAULT 'sale_service',
  `source_id` int(11) DEFAULT NULL,
  `salary_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_commission_source` (`source_type`,`source_id`),
  KEY `employee_id` (`employee_id`),
  KEY `status` (`status`),
  KEY `idx_commission_source` (`source_type`,`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_name` varchar(180) NOT NULL DEFAULT 'আমার ব্যবসা প্রতিষ্ঠান',
  `shop_phone` varchar(20) DEFAULT NULL,
  `shop_address` text DEFAULT NULL,
  `currency` varchar(10) DEFAULT '৳',
  `shop_logo` varchar(255) DEFAULT NULL,
  `shop_favicon` varchar(255) DEFAULT NULL,
  `invoice_footer` text DEFAULT NULL,
  `shop_banner` varchar(255) DEFAULT NULL,
  `shop_tagline` varchar(180) DEFAULT NULL,
  `brand_type_json` text DEFAULT NULL,
  `default_pay_account_id` int(11) DEFAULT NULL,
  `memo_header_json` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shop_owners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_name` varchar(150) NOT NULL,
  `parent_name` varchar(150) DEFAULT NULL,
  `nid_no` varchar(60) DEFAULT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `shop_name` varchar(150) DEFAULT NULL,
  `shop_type` varchar(80) DEFAULT NULL,
  `business_address` text DEFAULT NULL,
  `trade_license_no` varchar(80) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sho_status` (`status`),
  KEY `idx_sho_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shop_rent_agreements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `monthly_rent` decimal(12,2) NOT NULL DEFAULT 0.00,
  `pay_day` tinyint(4) NOT NULL DEFAULT 5,
  `advance_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `advance_account_id` int(11) NOT NULL DEFAULT 0,
  `advance_posted` tinyint(4) NOT NULL DEFAULT 0,
  `increment_months` int(11) NOT NULL DEFAULT 0,
  `increment_percent` decimal(6,2) NOT NULL DEFAULT 0.00,
  `next_increment_on` date DEFAULT NULL,
  `alert_months` tinyint(4) NOT NULL DEFAULT 3,
  `alert_email` varchar(150) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sra_shop` (`shop_id`),
  KEY `idx_sra_end` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shop_rent_charges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agreement_id` int(11) NOT NULL,
  `period_ym` char(7) NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'rent',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'due',
  `paid_at` datetime DEFAULT NULL,
  `account_id` int(11) NOT NULL DEFAULT 0,
  `pay_method` varchar(30) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_src_agr` (`agreement_id`,`period_ym`),
  KEY `idx_src_status` (`status`,`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shop_rent_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_id` int(11) NOT NULL,
  `agreement_id` int(11) NOT NULL DEFAULT 0,
  `kind` varchar(20) NOT NULL,
  `period_ym` char(7) DEFAULT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `stored_name` varchar(80) NOT NULL,
  `mime` varchar(80) NOT NULL,
  `taken_at` datetime NOT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_srf_shop` (`shop_id`,`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shop_rent_landlords` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `emergency_phone` varchar(30) DEFAULT NULL,
  `pay_method` varchar(30) NOT NULL DEFAULT 'cash',
  `bank_name` varchar(120) DEFAULT NULL,
  `account_name` varchar(150) DEFAULT NULL,
  `account_no` varchar(80) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shop_rent_mail_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alert_key` varchar(80) NOT NULL,
  `sent_on` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sr_alert` (`alert_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shop_rent_shops` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `landlord_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `size_sqft` decimal(10,2) NOT NULL DEFAULT 0.00,
  `condition_note` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_srs_landlord` (`landlord_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sms_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipient` varchar(20) NOT NULL,
  `message` text DEFAULT NULL,
  `purpose` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'sent',
  `response_note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_recipient` (`recipient`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sms_outbox` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mobile` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `purpose` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `attempts` int(11) NOT NULL DEFAULT 0,
  `last_error` varchar(255) DEFAULT NULL,
  `log_id` int(11) DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `queued_at` datetime DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  `sim_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_sms_out_status` (`status`,`queued_at`),
  KEY `idx_sms_out_sim` (`sim_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sms_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `api_url` varchar(255) DEFAULT NULL,
  `api_key` varchar(100) DEFAULT NULL,
  `sender_id` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'inactive',
  `channel` varchar(20) NOT NULL DEFAULT 'sim',
  `gateway_phone` varchar(20) NOT NULL DEFAULT '',
  `device_last_seen` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sms_sims` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(80) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `slot` tinyint(4) NOT NULL DEFAULT 1,
  `token` varchar(64) NOT NULL,
  `is_default` tinyint(4) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `last_seen` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sms_sim_token` (`token`),
  KEY `idx_sms_sim_live` (`status`,`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_duty_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `event_date` date NOT NULL,
  `event_at` datetime NOT NULL,
  `action` varchar(16) NOT NULL,
  `source` varchar(40) NOT NULL DEFAULT '',
  `note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_staff_duty_emp_date` (`employee_id`,`event_date`),
  KEY `idx_staff_duty_date` (`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_count_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `count_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `system_qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `counted_qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `variance` decimal(12,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `idx_count_item` (`count_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_counts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `count_no` varchar(24) NOT NULL,
  `store_id` int(11) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'draft',
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_count_no` (`count_no`),
  KEY `idx_count_store` (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `store_id` int(11) DEFAULT NULL,
  `qty_in` decimal(12,3) NOT NULL DEFAULT 0.000,
  `qty_out` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unit_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `movement_type` varchar(32) NOT NULL,
  `ref_type` varchar(32) NOT NULL,
  `ref_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `ref_type` (`ref_type`,`ref_id`),
  KEY `movement_type` (`movement_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_stock` (
  `store_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`store_id`,`product_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_transfer_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `idx_tr_item` (`transfer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_no` varchar(24) NOT NULL,
  `from_store_id` int(11) NOT NULL,
  `to_store_id` int(11) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'draft',
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transfer_no` (`transfer_no`),
  KEY `idx_tr_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_store_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `super_admin_gate_settings` (
  `id` tinyint(3) unsigned NOT NULL,
  `otp_email` varchar(190) NOT NULL DEFAULT '',
  `otp_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `super_admin_otp` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `gate_token` char(64) NOT NULL,
  `code_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `sent_at` datetime NOT NULL,
  `attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `ip_hint` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sa_otp_user_active` (`user_id`,`used`,`expires_at`),
  KEY `sa_otp_gate` (`gate_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `supplier_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(20) DEFAULT NULL,
  `file_size` int(11) NOT NULL DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_supdoc_supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `supplier_settlement_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `settlement_id` int(11) NOT NULL,
  `action` varchar(30) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_spay_audit` (`settlement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `supplier_settlement_lines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `settlement_id` int(11) NOT NULL,
  `memo_no` varchar(50) NOT NULL DEFAULT '',
  `allocated` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_spay_line` (`settlement_id`),
  KEY `idx_spay_memo` (`memo_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `supplier_settlements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_no` varchar(40) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'BDT',
  `fx_rate` decimal(14,6) NOT NULL DEFAULT 1.000000,
  `amount_bdt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `method` varchar(30) NOT NULL DEFAULT 'cash',
  `account_id` int(11) NOT NULL DEFAULT 0,
  `reference_no` varchar(80) DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `allocation_mode` varchar(20) NOT NULL DEFAULT 'oldest',
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `previous_due` decimal(14,2) NOT NULL DEFAULT 0.00,
  `remaining_due` decimal(14,2) NOT NULL DEFAULT 0.00,
  `ledger_id` int(11) DEFAULT NULL,
  `idempotency_token` varchar(80) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `reversed_by` int(11) DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversal_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `cheque_no` varchar(40) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_spay_no` (`payment_no`),
  UNIQUE KEY `uniq_spay_token` (`idempotency_token`),
  KEY `idx_spay_supplier` (`supplier_id`),
  KEY `idx_spay_date` (`payment_date`),
  KEY `idx_spay_status` (`status`),
  KEY `idx_spay_ref` (`reference_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `total_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `credit_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `email` varchar(150) DEFAULT NULL,
  `alt_phone` varchar(30) DEFAULT NULL,
  `business_name` varchar(150) DEFAULT NULL,
  `business_type` varchar(80) DEFAULT NULL,
  `tax_number` varchar(60) DEFAULT NULL,
  `trade_license_no` varchar(60) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `payment_terms` varchar(80) DEFAULT NULL,
  `preferred_payment_method` varchar(40) DEFAULT NULL,
  `bank_name` varchar(120) DEFAULT NULL,
  `bank_account_no` varchar(60) DEFAULT NULL,
  `bank_branch` varchar(120) DEFAULT NULL,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `supply_categories` varchar(255) DEFAULT NULL,
  `lead_time_days` int(11) DEFAULT NULL,
  `minimum_order_note` varchar(120) DEFAULT NULL,
  `supply_notes` text DEFAULT NULL,
  `rating` tinyint(4) DEFAULT NULL,
  `performance_note` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `party_code` varchar(40) DEFAULT NULL,
  `credit_limit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `purged_at` datetime DEFAULT NULL,
  `purged_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sup_phone` (`phone`),
  KEY `idx_sup_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_flags` (
  `flag_name` varchar(50) NOT NULL,
  `flag_value` varchar(50) NOT NULL DEFAULT '1',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`flag_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_routes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_slug` varchar(120) NOT NULL,
  `target_file` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`request_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `theme_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `primary_color` varchar(20) DEFAULT '#1A237E',
  `secondary_color` varchar(20) DEFAULT '#1B5E20',
  `bg_color` varchar(20) DEFAULT '#FFFFFF',
  `text_color` varchar(20) DEFAULT '#333333',
  `header_color` varchar(20) DEFAULT '#0D47A1',
  `accent_color` varchar(20) DEFAULT '#1D9BF0',
  `gold_color` varchar(20) DEFAULT '#C9A227',
  `surface_color` varchar(20) DEFAULT '#FFFFFF',
  `muted_color` varchar(20) DEFAULT '#64748B',
  `sidebar_color` varchar(20) DEFAULT '#FFFFFF',
  `border_color` varchar(20) DEFAULT '#CFE3F7',
  `danger_color` varchar(20) DEFAULT '#D32F2F',
  `clock_color` varchar(20) DEFAULT '#2DD4BF',
  `module_key` varchar(40) NOT NULL DEFAULT '',
  `page_key` varchar(190) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `unit_stock_ledger` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `txn_date` date NOT NULL,
  `kind` varchar(30) NOT NULL,
  `entered_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `unit_id` int(11) NOT NULL DEFAULT 0,
  `base_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `balance_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `ref_type` varchar(40) DEFAULT NULL,
  `ref_id` int(11) NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_product` (`product_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_name_memory` (
  `user_id` int(11) NOT NULL,
  `display_name` varchar(160) NOT NULL DEFAULT '',
  `deleted_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `user_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `module_key` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_module` (`user_id`,`module_key`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_presence` (
  `user_id` int(10) unsigned NOT NULL,
  `last_activity_at` datetime NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `current_page` varchar(190) NOT NULL DEFAULT '',
  `device_label` varchar(80) NOT NULL DEFAULT '',
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`user_id`),
  KEY `idx_presence_last` (`last_activity_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_role_changes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `actor_id` int(11) NOT NULL,
  `old_role` varchar(100) NOT NULL DEFAULT '',
  `new_role` varchar(100) NOT NULL DEFAULT '',
  `old_super` tinyint(1) NOT NULL DEFAULT 0,
  `new_super` tinyint(1) NOT NULL DEFAULT 0,
  `reason` varchar(255) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_urc_user` (`user_id`,`created_at`),
  KEY `idx_urc_actor` (`actor_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_key` varchar(50) NOT NULL,
  `role_label` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_key` (`role_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_stores` (
  `user_id` int(11) NOT NULL,
  `store_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cashier',
  `photo` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `document` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `employee_id` int(11) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `auth_version` int(10) unsigned NOT NULL DEFAULT 0,
  `whatsapp` varchar(20) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `use_custom_perms` tinyint(1) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `removed_at` datetime DEFAULT NULL,
  `removed_by` int(11) DEFAULT NULL,
  `removed_username` varchar(120) DEFAULT NULL,
  `is_super_admin` tinyint(1) NOT NULL DEFAULT 0,
  `purged_at` datetime DEFAULT NULL,
  `full_name` varchar(160) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vd_styles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scope` varchar(12) NOT NULL,
  `page_key` varchar(80) NOT NULL DEFAULT '',
  `element_key` varchar(40) NOT NULL,
  `device` varchar(12) NOT NULL DEFAULT 'all',
  `property` varchar(40) NOT NULL,
  `value` varchar(180) NOT NULL,
  `updated_by` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vd_style` (`scope`,`page_key`,`element_key`,`device`,`property`),
  KEY `idx_vd_page` (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_settings` (
  `id` tinyint(3) unsigned NOT NULL,
  `api_url` varchar(255) NOT NULL DEFAULT 'https://graph.facebook.com/v21.0',
  `access_token` varchar(500) NOT NULL DEFAULT '',
  `phone_number_id` varchar(40) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'inactive',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `worker_audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `actor_id` int(11) DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `entity_type` varchar(40) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`),
  KEY `employee_id` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `worker_earnings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `engineer_id` int(11) DEFAULT NULL,
  `source_type` varchar(30) NOT NULL DEFAULT 'sale_service',
  `source_id` int(11) DEFAULT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `order_ref` varchar(80) DEFAULT NULL,
  `customer_name` varchar(120) DEFAULT NULL,
  `job_label` varchar(255) DEFAULT NULL,
  `work_date` date NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1.00,
  `work_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_type` varchar(20) NOT NULL DEFAULT 'percentage',
  `rule_label` varchar(80) NOT NULL DEFAULT '',
  `percent_rate` decimal(6,2) NOT NULL DEFAULT 0.00,
  `fixed_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `earning_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `company_share` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `pay_status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `locked` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_source` (`source_type`,`source_id`),
  KEY `employee_id` (`employee_id`),
  KEY `work_date` (`work_date`),
  KEY `sale_id` (`sale_id`),
  KEY `pay_status` (`pay_status`),
  KEY `idx_we_sale` (`sale_id`),
  KEY `idx_we_employee` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `worker_earnings_settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `worker_payment_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_id` int(11) NOT NULL,
  `earning_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reversed` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `payment_id` (`payment_id`),
  KEY `earning_id` (`earning_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `worker_payment_rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `worker_type` varchar(40) NOT NULL DEFAULT 'artisan',
  `payment_type` varchar(20) NOT NULL DEFAULT 'percentage',
  `percent_rate` decimal(6,2) NOT NULL DEFAULT 50.00,
  `fixed_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fixed_scope` varchar(20) NOT NULL DEFAULT 'per_job',
  `daily_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `monthly_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `custom_note` varchar(255) DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `effective_from` (`effective_from`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `worker_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `method` varchar(20) NOT NULL DEFAULT 'cash',
  `payment_date` date NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'posted',
  `approval_status` varchar(20) NOT NULL DEFAULT 'none',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `reverses_id` int(11) DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reverse_reason` varchar(255) DEFAULT NULL,
  `reversed_by` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `payment_date` (`payment_date`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `worker_payouts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payout_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `payout_date` (`payout_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workshop_job_parts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(200) NOT NULL DEFAULT '',
  `qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reserved` tinyint(1) NOT NULL DEFAULT 1,
  `issued` tinyint(1) NOT NULL DEFAULT 0,
  `line_kind` varchar(20) NOT NULL DEFAULT 'repair',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_part_job` (`job_id`),
  KEY `idx_part_product` (`product_id`),
  KEY `idx_part_reserve` (`product_id`,`reserved`,`issued`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workshop_jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_no` varchar(24) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL DEFAULT '',
  `phone` varchar(30) DEFAULT NULL,
  `item_name` varchar(200) NOT NULL DEFAULT '',
  `serial_no` varchar(80) DEFAULT NULL,
  `complaint` text DEFAULT NULL,
  `diagnosis` text DEFAULT NULL,
  `engineer_id` int(11) DEFAULT NULL,
  `store_id` int(11) DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'received',
  `labor_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `parts_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `quote_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `received_at` datetime DEFAULT current_timestamp(),
  `delivered_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `machine_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `warranty_months` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_job_no` (`job_no`),
  KEY `idx_job_status` (`status`),
  KEY `idx_job_customer` (`customer_id`),
  KEY `idx_job_serial` (`serial_no`),
  KEY `idx_job_store` (`store_id`),
  KEY `idx_job_machine` (`machine_id`),
  KEY `idx_wj_customer` (`customer_id`),
  KEY `idx_wj_engineer` (`engineer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workshop_machine_parts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `machine_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `oem_code` varchar(80) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wsm_part` (`machine_id`,`product_id`),
  KEY `idx_wsmp_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workshop_machines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `machine_type` varchar(40) NOT NULL DEFAULT 'other',
  `brand` varchar(120) NOT NULL DEFAULT '',
  `model` varchar(160) NOT NULL DEFAULT '',
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_wsm_type` (`machine_type`),
  KEY `idx_wsm_model` (`brand`,`model`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workshop_quote_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quote_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(200) NOT NULL DEFAULT '',
  `qty` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_qitem_quote` (`quote_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workshop_quotes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quote_no` varchar(24) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL DEFAULT '',
  `phone` varchar(30) DEFAULT NULL,
  `item_name` varchar(200) NOT NULL DEFAULT '',
  `machine_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `labor_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `parts_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(32) NOT NULL DEFAULT 'open',
  `job_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quote_no` (`quote_no`),
  KEY `idx_quote_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
