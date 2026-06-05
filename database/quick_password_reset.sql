-- Quick password reset for admin user - Run this in phpMyAdmin or MySQL console

-- Reset admin password to 'admin123'
UPDATE users 
SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE username = 'admin';

-- Verify the update
SELECT username, email, full_name, role, is_active FROM users WHERE username = 'admin';

-- Alternative: Create new admin user if needed
INSERT INTO users (username, email, password_hash, full_name, role, is_active) 
VALUES ('admin', 'admin@wemakestudio.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', TRUE)
ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);

-- Note: '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' is the hash for 'admin123'
