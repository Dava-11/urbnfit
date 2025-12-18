-- Update Database Script for URBNFIT (Manual Version)
-- Use this if your MySQL version doesn't support IF NOT EXISTS in ALTER TABLE
-- Run each section separately if needed

USE urbnfit_db;

-- ============================================
-- 1. Update users table
-- ============================================
-- Check if columns exist first, then add them
-- If you get "Duplicate column name" error, skip that column

ALTER TABLE users 
  ADD COLUMN phone VARCHAR(20) AFTER email;

ALTER TABLE users 
  ADD COLUMN address TEXT AFTER phone;

ALTER TABLE users 
  ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- ============================================
-- 2. Update carts table
-- ============================================
-- Add user_id column to carts
ALTER TABLE carts 
  ADD COLUMN user_id INT NULL AFTER session_id;

-- Add foreign key constraint (if it doesn't exist)
ALTER TABLE carts 
  ADD CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- ============================================
-- 3. Create orders table
-- ============================================
-- Drop table first if you want to recreate it (CAREFUL: This deletes data!)
-- DROP TABLE IF EXISTS order_items;
-- DROP TABLE IF EXISTS orders;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  order_number VARCHAR(50) NOT NULL UNIQUE,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  shipping_address TEXT,
  shipping_name VARCHAR(100),
  shipping_phone VARCHAR(20),
  payment_method VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================
-- 4. Create order_items table
-- ============================================
CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  product_title VARCHAR(255) NOT NULL,
  product_price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  size VARCHAR(10),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- 5. Create indexes for better performance
-- ============================================
CREATE INDEX idx_orders_user_id ON orders(user_id);
CREATE INDEX idx_orders_order_number ON orders(order_number);
CREATE INDEX idx_order_items_order_id ON order_items(order_id);
CREATE INDEX idx_carts_user_id ON carts(user_id);

-- ============================================
-- Verification queries (run these to check)
-- ============================================
-- Check users table structure
-- DESCRIBE users;

-- Check carts table structure
-- DESCRIBE carts;

-- Check if orders table exists
-- SHOW TABLES LIKE 'orders';

-- Check if order_items table exists
-- SHOW TABLES LIKE 'order_items';

SELECT 'Database update completed! Check for any errors above.' AS message;

