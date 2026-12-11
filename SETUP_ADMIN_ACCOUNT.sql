-- SQL Setup Script for Admin Account
-- Run this script in phpMyAdmin or your MySQL client

-- ============================================
-- Step 1: Modify the users table to support 'admin' role
-- ============================================
-- Check if the role enum needs to be updated
-- Current: enum('department_head','faculty')
-- New: enum('department_head','faculty','admin','super_admin')

ALTER TABLE `users` 
MODIFY `role` enum('department_head','faculty','admin','super_admin') NOT NULL;

-- ============================================
-- Step 2: Create Admin Account
-- ============================================
-- Username: admin
-- Password: admin123
-- Email: admin@facoms.edu.ph
-- First Name: Admin
-- Last Name: Account

INSERT INTO `users` 
(`first_name`, `last_name`, `email`, `username`, `password`, `role`, `created_at`) 
VALUES 
('Admin', 'Account', 'admin@facoms.edu.ph', 'admin', 'admin123', 'admin', NOW());

-- ============================================
-- Verification Queries
-- ============================================
-- After running the above, you can verify:

-- Check if admin account was created
SELECT * FROM users WHERE username = 'admin' AND role = 'admin';

-- Check all admin accounts
SELECT id, first_name, last_name, username, role FROM users WHERE role IN ('admin', 'super_admin');

-- Check user count by role
SELECT role, COUNT(*) as count FROM users GROUP BY role;
