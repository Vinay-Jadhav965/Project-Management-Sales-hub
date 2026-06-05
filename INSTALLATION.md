# WEMakeStudio Exhibition Platform - Installation Guide

## Overview
WEMakeStudio is a comprehensive cloud-based exhibition management and lead generation platform that helps businesses manage exhibition shows, track leads, and automate email campaigns using AI.

## System Requirements

### Server Requirements
- **PHP**: 8.0 or higher
- **MySQL**: 5.7 or higher / MariaDB 10.2 or higher
- **Web Server**: Apache (with mod_rewrite) or Nginx
- **Memory**: Minimum 2GB RAM (4GB recommended)
- **Storage**: Minimum 10GB free space

### PHP Extensions Required
- mysqli
- curl
- json
- gd
- mbstring
- openssl
- fileinfo
- zip

### Optional Dependencies
- **Composer**: For managing PHP dependencies
- **Tesseract OCR**: For floor plan text extraction
- **Node.js**: For frontend build tools (optional)

## Installation Steps

### 1. Download and Extract
```bash
# Extract the platform files to your web directory
cd /var/www/html/
unzip wemakestudio-exhibition-platform.zip
cd "Project Management Sales hub"
```

### 2. Install PHP Dependencies
```bash
# Install using Composer
composer install

# If Composer is not installed, install it first:
curl -sS https://getcomposer.org/installer | php
php composer.phar install
```

### 3. Database Setup

#### Option A: Using Setup Script (Recommended)
1. Ensure your MySQL server is running
2. Open your web browser and navigate to: `http://your-domain.com/setup.php`
3. Follow the on-screen instructions to configure:
   - Database connection details
   - Admin account credentials
   - System settings

#### Option B: Manual Database Setup
1. Create a new database:
   ```sql
   CREATE DATABASE wemakestudio_exhibitions CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'wemakestudio'@'localhost' IDENTIFIED BY 'your_password';
   GRANT ALL PRIVILEGES ON wemakestudio_exhibitions.* TO 'wemakestudio'@'localhost';
   FLUSH PRIVILEGES;
   ```

2. Import the database schema:
   ```bash
   mysql -u wemakestudio -p wemakestudio_exhibitions < database/schema.sql
   mysql -u wemakestudio -p wemakestudio_exhibitions < database/updates.sql
   ```

3. Update database configuration in `config/database.php`:
   ```php
   private $host = 'localhost';
   private $db_name = 'wemakestudio_exhibitions';
   private $username = 'wemakestudio';
   private $password = 'your_password';
   ```

### 4. Configure File Permissions
```bash
# Set appropriate permissions
chmod -R 755 .
chmod -R 777 assets/floorplans
chmod -R 777 assets/uploads
chmod -R 777 logs
chmod -R 777 backups

# Set secure permissions for config files
chmod 644 config/database.php
chmod 644 config/ai.php
chmod 644 config/email.php
```

### 5. Web Server Configuration

#### Apache Configuration
Create or update `.htaccess` in the root directory (already included in the project):
```apache
# Enable URL rewriting
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# Security headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection '1; mode=block'
</IfModule>
```

#### Nginx Configuration
Create a new server block:
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/html/Project Management Sales hub;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\. {
        deny all;
    }
}
```

### 6. Configure External Services

#### AI Service (OpenAI)
1. Sign up for OpenAI API access at https://platform.openai.com/
2. Get your API key
3. Update system settings via admin panel or directly in database:
   ```sql
   UPDATE system_settings SET setting_value = 'your-openai-api-key' WHERE setting_key = 'ai_api_key';
   ```

#### Email Service (SMTP)
Configure SMTP settings in the admin panel or database:
```sql
UPDATE system_settings SET setting_value = 'smtp.gmail.com' WHERE setting_key = 'smtp_host';
UPDATE system_settings SET setting_value = '587' WHERE setting_key = 'smtp_port';
UPDATE system_settings SET setting_value = 'your-email@gmail.com' WHERE setting_key = 'smtp_username';
UPDATE system_settings SET setting_value = 'your-app-password' WHERE setting_key = 'smtp_password';
UPDATE system_settings SET setting_value = 'noreply@yourdomain.com' WHERE setting_key = 'default_email_from';
```

### 7. Set Up Scheduled Tasks

#### Cron Job Setup
Add the following to your crontab (`crontab -e`):
```bash
# Run scheduler every 5 minutes
*/5 * * * * /usr/bin/php /path/to/project/cron_scheduler.php

# Optional: Daily backup at 2 AM
0 2 * * * /usr/bin/php /path/to/project/backend/api/admin.php?action=backup
```

#### Alternative: Systemd Timer
Create `/etc/systemd/system/wemakestudio-scheduler.service`:
```ini
[Unit]
Description=WEMakeStudio Scheduler
After=network.target

[Service]
User=www-data
ExecStart=/usr/bin/php /var/www/html/Project Management Sales hub/cron_scheduler.php
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

Create `/etc/systemd/system/wemakestudio-scheduler.timer`:
```ini
[Unit]
Description=Run WEMakeStudio Scheduler every 5 minutes

[Timer]
OnCalendar=*:0/5
Persistent=true

[Install]
WantedBy=timers.target
```

Enable and start:
```bash
systemctl enable wemakestudio-scheduler.timer
systemctl start wemakestudio-scheduler.timer
```

### 8. Optional: Install Tesseract OCR
For automatic floor plan text extraction:

#### Ubuntu/Debian:
```bash
sudo apt update
sudo apt install tesseract-ocr tesseract-ocr-eng
```

#### CentOS/RHEL:
```bash
sudo yum install tesseract tesseract-langpack-eng
```

#### macOS:
```bash
brew install tesseract
```

### 9. Final Setup
1. Remove the setup script for security:
   ```bash
   rm setup.php
   ```

2. Test the installation by navigating to: `http://your-domain.com/frontend/index.html`

3. Log in with the admin credentials you created during setup

## Post-Installation Configuration

### 1. Configure AI Settings
- Go to Admin Panel → Settings → AI Configuration
- Enter your OpenAI API key
- Test the AI connection

### 2. Set Up Email Templates
- Go to Admin Panel → Email Templates
- Customize templates for different campaign types
- Test email sending

### 3. Create User Accounts
- Go to Admin Panel → Users
- Create accounts for your team members
- Assign appropriate roles (admin, manager, staff)

### 4. Configure Exhibition Types
- Define standard exhibition categories
- Set up default campaign schedules
- Configure reminder timing

## Troubleshooting

### Common Issues

#### 1. Database Connection Errors
- Check MySQL server is running
- Verify database credentials in `config/database.php`
- Ensure database user has proper permissions

#### 2. Permission Errors
- Check file permissions on `assets/`, `logs/`, and `backups/` directories
- Ensure web server can write to these directories

#### 3. Email Not Sending
- Verify SMTP settings
- Check if firewall blocks SMTP ports
- Test with different SMTP providers

#### 4. AI Features Not Working
- Verify OpenAI API key is valid
- Check if curl is enabled in PHP
- Review API quota limits

#### 5. Floor Plan Upload Issues
- Check GD library is installed
- Verify upload_max_filesize and post_max_size in php.ini
- Ensure sufficient disk space

### Debug Mode
To enable debug mode, add to `config/database.php`:
```php
// At the top of the file
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Log Files
Check the following log files for errors:
- `logs/scheduler.log` - Scheduler execution logs
- `logs/error.log` - Application errors
- Web server error logs (Apache/Nginx)

## Security Considerations

1. **Change Default Passwords**: Immediately change the default admin password
2. **HTTPS Setup**: Configure SSL/TLS certificates
3. **Firewall**: Configure firewall to restrict access
4. **Regular Updates**: Keep PHP and dependencies updated
5. **Backups**: Set up regular database backups
6. **Access Control**: Limit admin panel access to trusted IPs

## Performance Optimization

1. **Database Optimization**: Add indexes for frequently queried columns
2. **Caching**: Implement Redis or Memcached for caching
3. **CDN**: Use CDN for static assets
4. **Load Balancing**: Set up load balancing for high traffic
5. **Monitoring**: Implement application monitoring

## Support

For support and documentation:
- Email: christian@wemakestudio.com
- Documentation: Check the `/docs` directory
- Community: Visit our support forums

## Updates

To update the platform:
1. Backup your database and files
2. Download the latest version
3. Replace files (except `config/` and `assets/uploads/`)
4. Run any database migration scripts
5. Clear browser cache

---

**Note**: This platform is designed to be continuously expanded and developed. Regular updates and new features will be released to enhance functionality and user experience.
