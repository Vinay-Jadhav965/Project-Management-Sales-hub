-- Database updates and additional tables for WEMakeStudio Exhibition Platform

-- Campaign schedules table
CREATE TABLE IF NOT EXISTS campaign_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    scheduled_date DATE NOT NULL,
    scheduled_time TIME DEFAULT '09:00:00',
    recurrence_pattern ENUM('once', 'daily', 'weekly') DEFAULT 'once',
    is_active BOOLEAN DEFAULT TRUE,
    last_executed TIMESTAMP NULL,
    execution_count INT DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Campaign reminders table
CREATE TABLE IF NOT EXISTS campaign_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exhibition_id INT NOT NULL,
    reminder_type ENUM('6_month', '3_month', 'post_show') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exhibition_id) REFERENCES exhibitions(id) ON DELETE CASCADE
);

-- Campaign executions log table
CREATE TABLE IF NOT EXISTS campaign_executions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    total_targets INT NOT NULL,
    sent_count INT DEFAULT 0,
    failed_count INT DEFAULT 0,
    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    execution_details JSON,
    FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id) ON DELETE CASCADE
);

-- Add processed flag to email_logs for response processing
ALTER TABLE email_logs 
ADD COLUMN processed BOOLEAN DEFAULT FALSE AFTER status,
ADD COLUMN processed_at TIMESTAMP NULL AFTER processed,
ADD COLUMN response_text TEXT NULL AFTER processed_at;

-- Add additional columns to exhibition_stands for better contact management
ALTER TABLE exhibition_stands
ADD COLUMN contact_name VARCHAR(200) NULL AFTER company_name,
ADD COLUMN contact_position VARCHAR(100) NULL AFTER contact_email,
ADD COLUMN industry VARCHAR(100) NULL AFTER website,
ADD COLUMN assigned_to INT NULL AFTER color_code,
ADD COLUMN ai_conversation_history JSON NULL AFTER notes,
ADD COLUMN next_contact_date DATE NULL AFTER last_contacted,
ADD COLUMN source VARCHAR(50) DEFAULT 'manual' AFTER stand_number,
ADD COLUMN confidence_score DECIMAL(3,2) DEFAULT 0.50 AFTER source;

-- Add foreign key for assigned_to
ALTER TABLE exhibition_stands
ADD FOREIGN KEY (assigned_to) REFERENCES users(id);

-- Add indexes for better performance
CREATE INDEX idx_campaign_schedules_active ON campaign_schedules(is_active, scheduled_date, scheduled_time);
CREATE INDEX idx_campaign_reminders_type ON campaign_reminders(reminder_type, created_at);
CREATE INDEX idx_exhibition_stands_assigned ON exhibition_stands(assigned_to);
CREATE INDEX idx_exhibition_stands_status_date ON exhibition_stands(status, last_contacted);
CREATE INDEX idx_email_logs_processed ON email_logs(processed, status);

-- Add system performance monitoring table
CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_level ENUM('debug', 'info', 'warning', 'error', 'critical') NOT NULL,
    component VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    context JSON NULL,
    user_id INT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_system_logs_level_created (log_level, created_at),
    INDEX idx_system_logs_component_created (component, created_at),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Add email templates table
CREATE TABLE IF NOT EXISTS email_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    template_name VARCHAR(200) NOT NULL UNIQUE,
    template_type ENUM('campaign', 'auto_response', 'notification') NOT NULL,
    subject_template TEXT NOT NULL,
    body_template TEXT NOT NULL,
    ai_prompt_template TEXT NULL,
    variables JSON NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Insert default email templates
INSERT INTO email_templates (template_name, template_type, subject_template, body_template, ai_prompt_template, variables, created_by) VALUES
('Pre-Show 6 Months', 'campaign', 'Exhibition Stand Planning for {exhibition_name}', 'Planning your exhibition presence requires expertise and time. Let us help you create a standout stand at {exhibition_name}.', 'Focus on early planning benefits, design consultation, and early booking discounts.', '{"exhibition_name": "string", "company_name": "string", "contact_name": "string"}', 1),
('Pre-Show 3 Months', 'campaign', 'Your Exhibition Stand at {exhibition_name}', 'With {exhibition_name} approaching, it\'s time to finalize your exhibition stand design. Our team is ready to bring your vision to life.', 'Emphasize timeline, our expertise, and portfolio of similar projects.', '{"exhibition_name": "string", "company_name": "string", "contact_name": "string"}', 1),
('Post-Show Follow-up', 'campaign', 'How was your {exhibition_name} experience?', 'We hope your exhibition at {exhibition_name} was successful. We\'d love to hear about your experience and discuss future collaborations.', 'Ask about their experience, offer improvements for next time, and build relationship.', '{"exhibition_name": "string", "company_name": "string", "contact_name": "string"}', 1);

-- Add API rate limiting table
CREATE TABLE IF NOT EXISTS api_rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key VARCHAR(100) NOT NULL,
    endpoint VARCHAR(200) NOT NULL,
    requests_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NOT NULL,
    INDEX idx_api_rate_limits_key_endpoint (api_key, endpoint),
    INDEX idx_api_rate_limits_window (window_start)
);

-- Add user preferences table
CREATE TABLE IF NOT EXISTS user_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    preferences JSON NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default preferences for existing users
INSERT INTO user_preferences (user_id, preferences) 
SELECT id, '{"theme": "light", "notifications": true, "language": "en"}' 
FROM users 
WHERE id NOT IN (SELECT user_id FROM user_preferences);

-- Add audit trail table
CREATE TABLE IF NOT EXISTS audit_trail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(100) NOT NULL,
    record_id INT NOT NULL,
    action ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    changed_fields JSON NULL,
    user_id INT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_trail_table_record (table_name, record_id),
    INDEX idx_audit_trail_user_created (user_id, created_at),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Create triggers for audit trail (simplified example)
DELIMITER //

-- Trigger for exhibition_stands
CREATE TRIGGER exhibition_stands_audit_insert
AFTER INSERT ON exhibition_stands
FOR EACH ROW
BEGIN
    INSERT INTO audit_trail (table_name, record_id, action, new_values, user_id)
    VALUES ('exhibition_stands', NEW.id, 'INSERT', 
            JSON_OBJECT('company_name', NEW.company_name, 'stand_number', NEW.stand_number, 'status', NEW.status),
            NEW.assigned_to);
END//

CREATE TRIGGER exhibition_stands_audit_update
AFTER UPDATE ON exhibition_stands
FOR EACH ROW
BEGIN
    INSERT INTO audit_trail (table_name, record_id, action, old_values, new_values, changed_fields, user_id)
    VALUES ('exhibition_stands', NEW.id, 'UPDATE',
            JSON_OBJECT('status', OLD.status, 'notes', OLD.notes),
            JSON_OBJECT('status', NEW.status, 'notes', NEW.notes),
            JSON_OBJECT('status', OLD.status != NEW.status, 'notes', OLD.notes != NEW.notes),
            NEW.assigned_to);
END//

DELIMITER ;

-- Add performance metrics table
CREATE TABLE IF NOT EXISTS performance_metrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    metric_name VARCHAR(100) NOT NULL,
    metric_value DECIMAL(10,2) NOT NULL,
    metric_unit VARCHAR(20) DEFAULT 'count',
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    context JSON NULL,
    INDEX idx_performance_metrics_name_recorded (metric_name, recorded_at)
);

-- Add sample performance metrics collection procedure
DELIMITER //

CREATE PROCEDURE CollectPerformanceMetrics()
BEGIN
    -- Collect lead conversion rate
    DECLARE total_leads INT DEFAULT 0;
    DECLARE won_leads INT DEFAULT 0;
    DECLARE conversion_rate DECIMAL(5,2);
    
    SELECT COUNT(*), SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END)
    INTO total_leads, won_leads
    FROM exhibition_stands;
    
    SET conversion_rate = CASE WHEN total_leads > 0 THEN (won_leads / total_leads) * 100 ELSE 0 END;
    
    INSERT INTO performance_metrics (metric_name, metric_value, metric_unit, context)
    VALUES ('lead_conversion_rate', conversion_rate, 'percentage', 
            JSON_OBJECT('total_leads', total_leads, 'won_leads', won_leads));
    
    -- Collect email open rate
    DECLARE total_emails INT DEFAULT 0;
    DECLARE opened_emails INT DEFAULT 0;
    DECLARE open_rate DECIMAL(5,2);
    
    SELECT COUNT(*), SUM(CASE WHEN status = 'opened' THEN 1 ELSE 0 END)
    INTO total_emails, opened_emails
    FROM email_logs WHERE status IN ('sent', 'delivered', 'opened');
    
    SET open_rate = CASE WHEN total_emails > 0 THEN (opened_emails / total_emails) * 100 ELSE 0 END;
    
    INSERT INTO performance_metrics (metric_name, metric_value, metric_unit, context)
    VALUES ('email_open_rate', open_rate, 'percentage',
            JSON_OBJECT('total_emails', total_emails, 'opened_emails', opened_emails));
END//

DELIMITER ;

-- Create event to automatically collect metrics daily
CREATE EVENT IF NOT EXISTS collect_daily_metrics
ON SCHEDULE EVERY 1 DAY
STARTS TIMESTAMP(CURRENT_DATE, '23:59:00')
DO
  CALL CollectPerformanceMetrics();

-- Enable the event scheduler (may need to be enabled in MySQL configuration)
SET GLOBAL event_scheduler = ON;
