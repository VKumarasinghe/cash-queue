-- Cash Queue - Personal Finance Management System
-- Import in phpMyAdmin (Import tab) or run: mysql -u root < database/cash_queue.sql
CREATE DATABASE IF NOT EXISTS cash_queue_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cash_queue_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS deleted_transactions, savings_contributions, savings_goals, reminders, budgets, transactions, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- user_id NULL = default (system) category shared by everyone
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(60) NOT NULL,
  type ENUM('Income','Expense') NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cat_user (user_id),
  CONSTRAINT fk_cat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type ENUM('Income','Expense','Transfer') NOT NULL,
  title VARCHAR(120) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  category_id INT UNSIGNED NULL,
  transaction_date DATE NOT NULL,
  payment_method ENUM('Cash','Debit Card','Credit Card','Bank Transfer','Digital Wallet') NOT NULL DEFAULT 'Cash',
  description TEXT NULL,
  receipt_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tx_user_date (user_id, transaction_date),
  INDEX idx_tx_category (category_id),
  CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_tx_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- category_id NULL = overall monthly budget. budget_month format YYYY-MM
CREATE TABLE budgets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NULL,
  budget_month CHAR(7) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_budget_user_month (user_id, budget_month),
  CONSTRAINT fk_bud_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bud_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE savings_goals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  target_amount DECIMAL(14,2) NOT NULL,
  target_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_goal_user (user_id),
  CONSTRAINT fk_goal_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE savings_contributions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  goal_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  contribution_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_contrib_goal (goal_id),
  CONSTRAINT fk_contrib_goal FOREIGN KEY (goal_id) REFERENCES savings_goals(id) ON DELETE CASCADE,
  CONSTRAINT fk_contrib_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reminders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  amount DECIMAL(14,2) NULL,
  due_date DATE NOT NULL,
  is_completed TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rem_user_due (user_id, due_date),
  CONSTRAINT fk_rem_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Persistent storage behind the Transaction Recovery Stack (NEW FEATURE 2)
CREATE TABLE deleted_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  original_id INT UNSIGNED NOT NULL,
  type ENUM('Income','Expense','Transfer') NOT NULL,
  title VARCHAR(120) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  category_id INT UNSIGNED NULL,
  transaction_date DATE NOT NULL,
  payment_method VARCHAR(30) NOT NULL,
  description TEXT NULL,
  receipt_path VARCHAR(255) NULL,
  deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_del_user (user_id, id),
  CONSTRAINT fk_del_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO categories (user_id, name, type, is_default) VALUES
(NULL,'Food & Groceries','Expense',1),(NULL,'Transportation','Expense',1),(NULL,'Housing','Expense',1),
(NULL,'Healthcare','Expense',1),(NULL,'Education','Expense',1),(NULL,'Entertainment','Expense',1),
(NULL,'Shopping','Expense',1),(NULL,'Utilities','Expense',1),(NULL,'Personal Care','Expense',1),
(NULL,'Other','Expense',1),
(NULL,'Salary','Income',1),(NULL,'Freelancing','Income',1),(NULL,'Business','Income',1),
(NULL,'Investments','Income',1),(NULL,'Other','Income',1);
