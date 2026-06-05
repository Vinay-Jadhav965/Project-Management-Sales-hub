<?php
namespace WEMakeStudio;

class AdminManager {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function getSystemSettings() {
        try {
            $stmt = $this->db->prepare("SELECT * FROM system_settings ORDER BY setting_key");
            $stmt->execute();
            $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Convert to key-value format
            $settingsArray = [];
            foreach ($settings as $setting) {
                $settingsArray[$setting['setting_key']] = $setting['setting_value'];
            }
            
            return [
                'success' => true,
                'settings' => $settingsArray
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch system settings: ' . $e->getMessage()
            ];
        }
    }
    
    public function updateSystemSettings($settings, $updatedBy) {
        try {
            $this->db->beginTransaction();
            
            foreach ($settings as $key => $value) {
                $stmt = $this->db->prepare("
                    INSERT INTO system_settings (setting_key, setting_value, updated_by, updated_at)
                    VALUES (?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    updated_by = VALUES(updated_by),
                    updated_at = VALUES(updated_at)
                ");
                
                $stmt->execute([$key, $value, $updatedBy]);
            }
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'System settings updated successfully'
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return [
                'success' => false,
                'message' => 'Failed to update system settings: ' . $e->getMessage()
            ];
        }
    }
    
    public function getSystemStatistics() {
        try {
            $stats = [];
            
            // User statistics
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_users,
                    SUM(CASE WHEN role = 'staff' THEN 1 ELSE 0 END) as staff_users,
                    SUM(CASE WHEN role = 'manager' THEN 1 ELSE 0 END) as manager_users
                FROM users
            ");
            $stmt->execute();
            $stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Exhibition statistics
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_exhibitions,
                    SUM(CASE WHEN status = 'upcoming' THEN 1 ELSE 0 END) as upcoming_exhibitions,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_exhibitions,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_exhibitions
                FROM exhibitions
            ");
            $stmt->execute();
            $stats['exhibitions'] = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Lead statistics
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_leads,
                    SUM(CASE WHEN status = 'uncontacted' THEN 1 ELSE 0 END) as uncontacted_leads,
                    SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted_leads,
                    SUM(CASE WHEN status = 'responded' THEN 1 ELSE 0 END) as responded_leads,
                    SUM(CASE WHEN status = 'brief_sent' THEN 1 ELSE 0 END) as brief_sent_leads,
                    SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won_leads,
                    SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost_leads,
                    SUM(CASE WHEN contact_email IS NOT NULL AND contact_email != '' THEN 1 ELSE 0 END) as leads_with_email
                FROM exhibition_stands
            ");
            $stmt->execute();
            $stats['leads'] = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Campaign statistics
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_campaigns,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_campaigns,
                    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_campaigns
                FROM email_campaigns
            ");
            $stmt->execute();
            $stats['campaigns'] = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Email statistics
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_emails,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent_emails,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_emails,
                    SUM(CASE WHEN status = 'opened' THEN 1 ELSE 0 END) as opened_emails,
                    SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied_emails,
                    SUM(CASE WHEN status = 'bounced' THEN 1 ELSE 0 END) as bounced_emails,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_emails
                FROM email_logs
            ");
            $stmt->execute();
            $stats['emails'] = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Calculate conversion rates
            $totalContacted = $stats['leads']['contacted_leads'] + $stats['leads']['responded_leads'] + 
                            $stats['leads']['brief_sent_leads'] + $stats['leads']['won_leads'] + $stats['leads']['lost_leads'];
            $stats['leads']['contact_rate'] = $stats['leads']['total_leads'] > 0 ? 
                round(($totalContacted / $stats['leads']['total_leads']) * 100, 2) : 0;
            $stats['leads']['win_rate'] = $totalContacted > 0 ? 
                round(($stats['leads']['won_leads'] / $totalContacted) * 100, 2) : 0;
            
            $stats['emails']['open_rate'] = $stats['emails']['delivered_emails'] > 0 ? 
                round(($stats['emails']['opened_emails'] / $stats['emails']['delivered_emails']) * 100, 2) : 0;
            
            return [
                'success' => true,
                'statistics' => $stats
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch system statistics: ' . $e->getMessage()
            ];
        }
    }
    
    public function getActivityLog($limit = 50, $offset = 0) {
        try {
            $activities = [];
            
            // Get recent user registrations
            $stmt = $this->db->prepare("
                SELECT 'user_registered' as activity_type, full_name as title, 
                       'New user registered' as description, created_at as timestamp
                FROM users
                ORDER BY created_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $activities = array_merge($activities, $stmt->fetchAll(PDO::FETCH_ASSOC));
            
            // Get recent exhibitions
            $stmt = $this->db->prepare("
                SELECT 'exhibition_created' as activity_type, name as title, 
                       CONCAT('New exhibition: ', name) as description, created_at as timestamp
                FROM exhibitions
                ORDER BY created_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $activities = array_merge($activities, $stmt->fetchAll(PDO::FETCH_ASSOC));
            
            // Get recent campaigns
            $stmt = $this->db->prepare("
                SELECT 'campaign_created' as activity_type, campaign_name as title, 
                       CONCAT('Campaign created for ', campaign_name) as description, created_at as timestamp
                FROM email_campaigns
                ORDER BY created_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $activities = array_merge($activities, $stmt->fetchAll(PDO::FETCH_ASSOC));
            
            // Get recent email sends
            $stmt = $this->db->prepare("
                SELECT 'email_sent' as activity_type, recipient_email as title, 
                       CONCAT('Email sent to ', recipient_email) as description, sent_at as timestamp
                FROM email_logs
                WHERE status = 'sent'
                ORDER BY sent_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $activities = array_merge($activities, $stmt->fetchAll(PDO::FETCH_ASSOC));
            
            // Sort all activities by timestamp
            usort($activities, function($a, $b) {
                return strtotime($b['timestamp']) - strtotime($a['timestamp']);
            });
            
            // Limit results
            $activities = array_slice($activities, $offset, $limit);
            
            return [
                'success' => true,
                'activities' => $activities
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch activity log: ' . $e->getMessage()
            ];
        }
    }
    
    public function getSystemHealth() {
        try {
            $health = [
                'database' => $this->checkDatabaseHealth(),
                'file_system' => $this->checkFileSystemHealth(),
                'email_service' => $this->checkEmailServiceHealth(),
                'ai_service' => $this->checkAIServiceHealth(),
                'scheduler' => $this->checkSchedulerHealth()
            ];
            
            $overallHealth = 'healthy';
            foreach ($health as $component => $status) {
                if ($status['status'] === 'critical') {
                    $overallHealth = 'critical';
                    break;
                } elseif ($status['status'] === 'warning' && $overallHealth === 'healthy') {
                    $overallHealth = 'warning';
                }
            }
            
            $health['overall'] = [
                'status' => $overallHealth,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            return [
                'success' => true,
                'health' => $health
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to check system health: ' . $e->getMessage()
            ];
        }
    }
    
    private function checkDatabaseHealth() {
        try {
            $stmt = $this->db->query("SELECT 1");
            $stmt->fetch();
            
            return [
                'status' => 'healthy',
                'message' => 'Database connection successful'
            ];
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'Database connection failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function checkFileSystemHealth() {
        $issues = [];
        
        // Check required directories
        $requiredDirs = ['assets/floorplans', 'assets/uploads', 'logs'];
        foreach ($requiredDirs as $dir) {
            if (!is_dir($dir)) {
                $issues[] = "Directory missing: {$dir}";
            } elseif (!is_writable($dir)) {
                $issues[] = "Directory not writable: {$dir}";
            }
        }
        
        // Check disk space
        $freeSpace = disk_free_space('.');
        $totalSpace = disk_total_space('.');
        $usedPercent = (($totalSpace - $freeSpace) / $totalSpace) * 100;
        
        if ($usedPercent > 90) {
            $issues[] = "Disk usage critical: " . round($usedPercent, 2) . "%";
        } elseif ($usedPercent > 80) {
            $issues[] = "Disk usage high: " . round($usedPercent, 2) . "%";
        }
        
        if (empty($issues)) {
            return [
                'status' => 'healthy',
                'message' => 'File system healthy',
                'details' => [
                    'free_space' => round($freeSpace / 1024 / 1024 / 1024, 2) . ' GB',
                    'used_percent' => round($usedPercent, 2) . '%'
                ]
            ];
        }
        
        return [
            'status' => count($issues) > 2 ? 'critical' : 'warning',
            'message' => implode('; ', $issues),
            'issues' => $issues
        ];
    }
    
    private function checkEmailServiceHealth() {
        try {
            $emailConfig = new \EmailConfig();
            $testResult = $emailConfig->testEmailConfiguration();
            
            if ($testResult['success']) {
                return [
                    'status' => 'healthy',
                    'message' => 'Email service configuration valid'
                ];
            } else {
                return [
                    'status' => 'critical',
                    'message' => 'Email service configuration error: ' . $testResult['message']
                ];
            }
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'Email service check failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function checkAIServiceHealth() {
        try {
            $aiConfig = new \AIConfig();
            
            // Try a simple API call to check connectivity
            // This is a simplified check - in production you might want a dedicated health endpoint
            $apiKey = $this->getSetting('ai_api_key');
            
            if (empty($apiKey)) {
                return [
                    'status' => 'warning',
                    'message' => 'AI API key not configured'
                ];
            }
            
            return [
                'status' => 'healthy',
                'message' => 'AI service configured'
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'AI service check failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function checkSchedulerHealth() {
        try {
            // Check if scheduler script exists and is executable
            $schedulerPath = __DIR__ . '/../../cron_scheduler.php';
            
            if (!file_exists($schedulerPath)) {
                return [
                    'status' => 'critical',
                    'message' => 'Scheduler script not found'
                ];
            }
            
            // Check last scheduler run (if logged)
            $logFile = __DIR__ . '/../../logs/scheduler.log';
            if (file_exists($logFile)) {
                $lastRun = filemtime($logFile);
                $timeSinceLastRun = time() - $lastRun;
                
                if ($timeSinceLastRun > 3600) { // More than 1 hour
                    return [
                        'status' => 'warning',
                        'message' => 'Scheduler may not be running regularly'
                    ];
                }
            }
            
            return [
                'status' => 'healthy',
                'message' => 'Scheduler script available'
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'Scheduler check failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function getSetting($key) {
        $stmt = $this->db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['setting_value'] ?? '';
    }
    
    public function backupDatabase() {
        try {
            $backupDir = __DIR__ . '/../../backups';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            
            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            $backupPath = $backupDir . '/' . $filename;
            
            // Get database configuration
            $stmt = $this->db->query("SELECT DATABASE() as db_name");
            $dbInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            $dbName = $dbInfo['db_name'];
            
            // Create backup using mysqldump
            $command = "mysqldump --single-transaction --routines --triggers --host=localhost --user=root --password= {$dbName} > {$backupPath}";
            $output = [];
            $returnCode = 0;
            
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0 && file_exists($backupPath)) {
                // Clean old backups (keep last 7)
                $this->cleanOldBackups($backupDir);
                
                return [
                    'success' => true,
                    'message' => 'Database backup created successfully',
                    'filename' => $filename,
                    'size' => round(filesize($backupPath) / 1024 / 1024, 2) . ' MB'
                ];
            } else {
                throw new Exception('Backup command failed');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Database backup failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function cleanOldBackups($backupDir) {
        $files = glob($backupDir . '/backup_*.sql');
        rsort($files); // Sort by date (newest first)
        
        // Keep only the 7 most recent backups
        $filesToDelete = array_slice($files, 7);
        
        foreach ($filesToDelete as $file) {
            unlink($file);
        }
    }
    
    public function getBackupList() {
        try {
            $backupDir = __DIR__ . '/../../backups';
            if (!is_dir($backupDir)) {
                return [
                    'success' => true,
                    'backups' => []
                ];
            }
            
            $files = glob($backupDir . '/backup_*.sql');
            rsort($files);
            
            $backups = [];
            foreach ($files as $file) {
                $backups[] = [
                    'filename' => basename($file),
                    'size' => round(filesize($file) / 1024 / 1024, 2) . ' MB',
                    'created_at' => date('Y-m-d H:i:s', filemtime($file))
                ];
            }
            
            return [
                'success' => true,
                'backups' => $backups
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to list backups: ' . $e->getMessage()
            ];
        }
    }
}
?>
