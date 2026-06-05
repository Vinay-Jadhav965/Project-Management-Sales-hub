-- WEMakeStudio Exhibition Management Platform Database Schema

CREATE DATABASE IF NOT EXISTS wemakestudio_exhibitions;
USE wemakestudio_exhibitions;

-- Users table for staff authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff', 'manager') DEFAULT 'staff',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Exhibitions table
CREATE TABLE exhibitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    venue VARCHAR(200),
    city VARCHAR(100),
    country VARCHAR(100),
    start_date DATE,
    end_date DATE,
    floorplan_url VARCHAR(500),
    floorplan_image_path VARCHAR(500),
    website_url VARCHAR(500),
    status ENUM('upcoming', 'active', 'completed') DEFAULT 'upcoming',
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Exhibition stands/booths
CREATE TABLE exhibition_stands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exhibition_id INT NOT NULL,
    stand_number VARCHAR(50) NOT NULL,
    company_name VARCHAR(200),
    contact_email VARCHAR(200),
    contact_phone VARCHAR(50),
    website VARCHAR(300),
    status ENUM('uncontacted', 'contacted', 'responded', 'brief_sent', 'won', 'lost', 'not_interested') DEFAULT 'uncontacted',
    color_code VARCHAR(7) DEFAULT '#CCCCCC',
    notes TEXT,
    ai_conversation_history JSON,
    last_contacted DATE,
    next_contact_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (exhibition_id) REFERENCES exhibitions(id) ON DELETE CASCADE,
    INDEX idx_exhibition_stand (exhibition_id, stand_number)
);

-- Email campaigns
CREATE TABLE email_campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exhibition_id INT NOT NULL,
    campaign_name VARCHAR(200) NOT NULL,
    campaign_type ENUM('pre_show_6mo', 'pre_show_3mo', 'post_show', 'custom') NOT NULL,
    subject_template TEXT,
    body_template TEXT,
    ai_prompt_template TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    send_date DATE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (exhibition_id) REFERENCES exhibitions(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Email logs
CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    stand_id INT NOT NULL,
    recipient_email VARCHAR(200) NOT NULL,
    subject VARCHAR(500),
    body TEXT,
    status ENUM('pending', 'sent', 'delivered', 'opened', 'replied', 'bounced', 'failed') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    opened_at TIMESTAMP NULL,
    replied_at TIMESTAMP NULL,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (stand_id) REFERENCES exhibition_stands(id) ON DELETE CASCADE
);

-- AI conversations requiring human review
CREATE TABLE human_review_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stand_id INT NOT NULL,
    conversation_context JSON,
    question TEXT NOT NULL,
    ai_response TEXT,
    status ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
    assigned_to INT,
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (stand_id) REFERENCES exhibition_stands(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
);

-- System settings
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('ai_api_key', '', 'OpenAI API key for email generation'),
('smtp_host', '', 'SMTP server host'),
('smtp_port', '587', 'SMTP server port'),
('smtp_username', '', 'SMTP username'),
('smtp_password', '', 'SMTP password'),
('default_email_from', 'noreply@wemakestudio.com', 'Default from email address'),
('auto_email_enabled', '1', 'Enable automatic email campaigns'),
('human_review_required', '1', 'Require human review for complex questions');

-- Create admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@wemakestudio.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin');
