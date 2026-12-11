-- Insert Admin Account
-- Username: admin
-- Password: admin123 (stored as plain text as per existing system)
-- Role: admin

INSERT INTO `users` (`first_name`, `last_name`, `email`, `username`, `password`, `role`, `created_at`)
VALUES ('Admin', 'Account', 'admin@facoms.edu.ph', 'admin', 'admin123', 'admin', CURRENT_TIMESTAMP());

-- If the above fails due to enum restriction, you may need to first alter the table:
-- ALTER TABLE `users` MODIFY `role` enum('department_head','faculty','admin') NOT NULL;
-- Then run the INSERT statement again.
