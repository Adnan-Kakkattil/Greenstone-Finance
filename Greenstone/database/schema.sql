-- Greenstone Finance Application Database Schema
-- MySQL 5.7+ / MariaDB 10.3+

SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- USERS TABLE
-- Users from Identity Service (synced)
-- =====================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `identity_user_id` CHAR(36) NOT NULL UNIQUE COMMENT 'Reference to Identity Service user ID',
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `first_name` VARCHAR(100),
    `last_name` VARCHAR(100),
    `phone` VARCHAR(20),
    `role` ENUM('admin', 'user') DEFAULT 'user',
    `account_number` VARCHAR(20) UNIQUE,
    `routing_number` VARCHAR(20),
    `account_status` ENUM('active', 'suspended', 'closed') DEFAULT 'active',
    `kyc_status` ENUM('pending', 'verified', 'rejected', 'not_started') DEFAULT 'not_started',
    `kyc_verified_at` TIMESTAMP NULL,
    `balance` DECIMAL(15, 2) DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`),
    INDEX `idx_role` (`role`),
    INDEX `idx_account_status` (`account_status`),
    INDEX `idx_kyc_status` (`kyc_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ACCOUNTS TABLE
-- Bank accounts for users
-- =====================================================
DROP TABLE IF EXISTS `accounts`;
CREATE TABLE `accounts` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `user_id` CHAR(36) NOT NULL,
    `account_type` ENUM('checking', 'savings', 'investment') DEFAULT 'checking',
    `account_number` VARCHAR(20) NOT NULL UNIQUE,
    `routing_number` VARCHAR(20),
    `balance` DECIMAL(15, 2) DEFAULT 0.00,
    `currency` VARCHAR(3) DEFAULT 'USD',
    `is_primary` TINYINT(1) DEFAULT 0,
    `status` ENUM('active', 'frozen', 'closed') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_account_number` (`account_number`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TRANSACTIONS TABLE
-- All financial transactions
-- =====================================================
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `transaction_id` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` CHAR(36) NOT NULL,
    `account_id` CHAR(36) NOT NULL,
    `type` ENUM('deposit', 'withdrawal', 'transfer', 'p2p', 'bill_payment', 'loan_payment', 'dividend', 'fee') NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL,
    `currency` VARCHAR(3) DEFAULT 'USD',
    `recipient_id` CHAR(36) NULL COMMENT 'For transfers - recipient user ID',
    `recipient_name` VARCHAR(255) NULL,
    `recipient_account` VARCHAR(50) NULL,
    `description` TEXT,
    `reference` VARCHAR(100),
    `status` ENUM('pending', 'processing', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    `metadata` JSON,
    `processed_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_account_id` (`account_id`),
    INDEX `idx_transaction_id` (`transaction_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- KYC_REQUESTS TABLE
-- Know Your Customer verification requests
-- =====================================================
DROP TABLE IF EXISTS `kyc_requests`;
CREATE TABLE `kyc_requests` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `user_id` CHAR(36) NOT NULL,
    `document_type` ENUM('passport', 'driving_license', 'national_id', 'other') NOT NULL,
    `document_number` VARCHAR(100),
    `document_country` VARCHAR(3),
    `document_file_url` VARCHAR(500),
    `status` ENUM('pending', 'approved', 'rejected', 'under_review') DEFAULT 'pending',
    `reviewed_by` CHAR(36) NULL COMMENT 'Admin user ID who reviewed',
    `reviewed_at` TIMESTAMP NULL,
    `rejection_reason` TEXT,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_submitted_at` (`submitted_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- LOANS TABLE
-- Loan applications and management
-- =====================================================
DROP TABLE IF EXISTS `loans`;
CREATE TABLE `loans` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `loan_number` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` CHAR(36) NOT NULL,
    `loan_type` ENUM('personal', 'business', 'mortgage', 'auto', 'green_energy') NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL,
    `interest_rate` DECIMAL(5, 2) NOT NULL,
    `term_months` INT NOT NULL,
    `monthly_payment` DECIMAL(15, 2),
    `credit_score` INT,
    `status` ENUM('pending', 'underwriting', 'approved', 'rejected', 'active', 'completed', 'defaulted') DEFAULT 'pending',
    `approved_by` CHAR(36) NULL COMMENT 'Admin user ID who approved',
    `approved_at` TIMESTAMP NULL,
    `rejection_reason` TEXT,
    `disbursed_at` TIMESTAMP NULL,
    `maturity_date` DATE NULL,
    `outstanding_balance` DECIMAL(15, 2) DEFAULT 0.00,
    `metadata` JSON,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_loan_number` (`loan_number`),
    INDEX `idx_status` (`status`),
    INDEX `idx_loan_type` (`loan_type`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- LOAN_PAYMENTS TABLE
-- Loan payment history
-- =====================================================
DROP TABLE IF EXISTS `loan_payments`;
CREATE TABLE `loan_payments` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `loan_id` CHAR(36) NOT NULL,
    `transaction_id` CHAR(36) NULL,
    `payment_number` INT NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL,
    `principal` DECIMAL(15, 2) NOT NULL,
    `interest` DECIMAL(15, 2) NOT NULL,
    `due_date` DATE NOT NULL,
    `paid_at` TIMESTAMP NULL,
    `status` ENUM('pending', 'paid', 'overdue', 'missed') DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_loan_id` (`loan_id`),
    INDEX `idx_due_date` (`due_date`),
    INDEX `idx_status` (`status`),
    FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`transaction_id`) REFERENCES `transactions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- AUDIT_LOGS TABLE
-- System audit trail
-- =====================================================
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `user_id` CHAR(36) NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50),
    `entity_id` CHAR(36),
    `old_values` JSON,
    `new_values` JSON,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- SAMPLE DATA (Optional - for testing)
-- =====================================================

-- Note: Users will be synced from Identity Service
-- Sample transactions and loans can be inserted for testing

