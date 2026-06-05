<?php
namespace WEMakeStudio;

class Scheduler {
    private $db;
    private $campaignManager;
    private $emailConfig;
    
    public function __construct($database) {
        $this->db = $database;
        $this->campaignManager = new CampaignManager($database);
        $this->emailConfig = new EmailConfig($database);
    }
    
    public function runScheduledTasks() {
        $results = [
            'campaigns_executed' => 0,
            'responses_processed' => 0,
            'reminders_sent' => 0,
            'errors' => []
        ];
        
        try {
            // Execute scheduled campaigns
            $campaignResults = $this->executeScheduledCampaigns();
            $results['campaigns_executed'] = $campaignResults['executed'];
            $results['errors'] = array_merge($results['errors'], $campaignResults['errors']);
            
            // Process email responses
            $responseResults = $this->campaignManager->processEmailResponses();
            if ($responseResults['success']) {
                $results['responses_processed'] = $responseResults['processed'];
            }
            
            // Send reminders and follow-ups
            $reminderResults = $this->sendScheduledReminders();
            $results['reminders_sent'] = $reminderResults['sent'];
            $results['errors'] = array_merge($results['errors'], $reminderResults['errors']);
            
            // Clean up old data
            $this->cleanupOldData();
            
            return [
                'success' => true,
                'results' => $results
            ];
            
        } catch (Exception $e) {
            $results['errors'][] = 'Scheduler error: ' . $e->getMessage();
            return [
                'success' => false,
                'results' => $results
            ];
        }
    }
    
    private function executeScheduledCampaigns() {
        $results = [
            'executed' => 0,
            'errors' => []
        ];
        
        try {
            // Get campaigns scheduled for now
            $stmt = $this->db->prepare("
                SELECT cs.*, ec.*, e.name as exhibition_name
                FROM campaign_schedules cs
                JOIN email_campaigns ec ON cs.campaign_id = ec.id
                JOIN exhibitions e ON ec.exhibition_id = e.id
                WHERE cs.is_active = 1 
                AND (
                    (cs.recurrence_pattern = 'once' AND DATE(cs.scheduled_date) = CURDATE() AND TIME(cs.scheduled_time) <= TIME(NOW()))
                    OR (cs.recurrence_pattern = 'daily' AND TIME(cs.scheduled_time) <= TIME(NOW()))
                    OR (cs.recurrence_pattern = 'weekly' AND DAYOFWEEK(NOW()) = DAYOFWEEK(cs.scheduled_date) AND TIME(cs.scheduled_time) <= TIME(NOW()))
                )
                AND (cs.last_executed IS NULL OR cs.last_executed < DATE_SUB(NOW(), INTERVAL 23 HOUR))
            ");
            
            $stmt->execute();
            $scheduledCampaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($scheduledCampaigns as $scheduledCampaign) {
                try {
                    // Execute the campaign
                    $executionResult = $this->campaignManager->executeCampaign(
                        $scheduledCampaign['campaign_id'],
                        ['delay_between_emails' => true]
                    );
                    
                    if ($executionResult['success']) {
                        $results['executed']++;
                        
                        // Update schedule execution time
                        $this->updateScheduleExecution($scheduledCampaign['id']);
                        
                        // Handle recurrence
                        $this->handleRecurrence($scheduledCampaign);
                        
                    } else {
                        $results['errors'][] = "Campaign {$scheduledCampaign['campaign_name']} execution failed: " . $executionResult['message'];
                    }
                    
                } catch (Exception $e) {
                    $results['errors'][] = "Error executing campaign {$scheduledCampaign['campaign_name']}: " . $e->getMessage();
                }
            }
            
        } catch (Exception $e) {
            $results['errors'][] = 'Database error in scheduled campaigns: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    private function updateScheduleExecution($scheduleId) {
        $stmt = $this->db->prepare("
            UPDATE campaign_schedules 
            SET last_executed = NOW(), execution_count = execution_count + 1
            WHERE id = ?
        ");
        $stmt->execute([$scheduleId]);
    }
    
    private function handleRecurrence($scheduledCampaign) {
        if ($scheduledCampaign['recurrence_pattern'] === 'once') {
            // Deactivate one-time schedules after execution
            $stmt = $this->db->prepare("
                UPDATE campaign_schedules 
                SET is_active = 0 
                WHERE id = ?
            ");
            $stmt->execute([$scheduledCampaign['id']]);
        }
        // For recurring patterns, the schedule remains active for next execution
    }
    
    private function sendScheduledReminders() {
        $results = [
            'sent' => 0,
            'errors' => []
        ];
        
        try {
            // Get exhibitions that need reminders (6 months before)
            $stmt = $this->db->prepare("
                SELECT * FROM exhibitions
                WHERE start_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 6 MONTH) AND DATE_ADD(CURDATE(), INTERVAL 6 MONTH 7 DAY)
                AND status = 'upcoming'
                AND id NOT IN (
                    SELECT exhibition_id FROM campaign_reminders 
                    WHERE reminder_type = '6_month' 
                    AND DATE(created_at) = CURDATE()
                )
            ");
            $stmt->execute();
            $upcomingExhibitions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($upcomingExhibitions as $exhibition) {
                try {
                    // Create and send reminder campaign
                    $this->createReminderCampaign($exhibition, '6_month');
                    $results['sent']++;
                    
                    // Log the reminder
                    $this->logReminder($exhibition['id'], '6_month');
                    
                } catch (Exception $e) {
                    $results['errors'][] = "Failed to create 6-month reminder for {$exhibition['name']}: " . $e->getMessage();
                }
            }
            
            // Get exhibitions that need 3-month reminders
            $stmt = $this->db->prepare("
                SELECT * FROM exhibitions
                WHERE start_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 3 MONTH) AND DATE_ADD(CURDATE(), INTERVAL 3 MONTH 7 DAY)
                AND status = 'upcoming'
                AND id NOT IN (
                    SELECT exhibition_id FROM campaign_reminders 
                    WHERE reminder_type = '3_month' 
                    AND DATE(created_at) = CURDATE()
                )
            ");
            $stmt->execute();
            $threeMonthExhibitions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($threeMonthExhibitions as $exhibition) {
                try {
                    $this->createReminderCampaign($exhibition, '3_month');
                    $results['sent']++;
                    $this->logReminder($exhibition['id'], '3_month');
                    
                } catch (Exception $e) {
                    $results['errors'][] = "Failed to create 3-month reminder for {$exhibition['name']}: " . $e->getMessage();
                }
            }
            
            // Get exhibitions that need post-show follow-ups (1-2 weeks after)
            $stmt = $this->db->prepare("
                SELECT * FROM exhibitions
                WHERE end_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 2 WEEK) AND DATE_SUB(CURDATE(), INTERVAL 1 WEEK)
                AND status = 'completed'
                AND id NOT IN (
                    SELECT exhibition_id FROM campaign_reminders 
                    WHERE reminder_type = 'post_show' 
                    AND DATE(created_at) = CURDATE()
                )
            ");
            $stmt->execute();
            $completedExhibitions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($completedExhibitions as $exhibition) {
                try {
                    $this->createReminderCampaign($exhibition, 'post_show');
                    $results['sent']++;
                    $this->logReminder($exhibition['id'], 'post_show');
                    
                } catch (Exception $e) {
                    $results['errors'][] = "Failed to create post-show reminder for {$exhibition['name']}: " . $e->getMessage();
                }
            }
            
        } catch (Exception $e) {
            $results['errors'][] = 'Database error in reminders: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    private function createReminderCampaign($exhibition, $reminderType) {
        $campaignName = $this->getReminderCampaignName($exhibition, $reminderType);
        $campaignType = $this->getReminderCampaignType($reminderType);
        
        // Check if campaign already exists
        $stmt = $this->db->prepare("
            SELECT id FROM email_campaigns 
            WHERE exhibition_id = ? AND campaign_name = ?
        ");
        $stmt->execute([$exhibition['id'], $campaignName]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            return $existing['id']; // Campaign already exists
        }
        
        // Create new reminder campaign
        $campaignData = [
            'exhibition_id' => $exhibition['id'],
            'campaign_name' => $campaignName,
            'campaign_type' => $campaignType,
            'subject_template' => $this->getReminderSubjectTemplate($reminderType),
            'body_template' => $this->getReminderBodyTemplate($reminderType),
            'ai_prompt_template' => $this->getReminderAIPrompt($reminderType),
            'created_by' => 1 // System user
        ];
        
        $result = $this->campaignManager->createCampaign($campaignData);
        
        if ($result['success']) {
            // Execute the campaign immediately
            $this->campaignManager->executeCampaign($result['campaign_id'], [
                'delay_between_emails' => true
            ]);
            
            return $result['campaign_id'];
        }
        
        throw new Exception('Failed to create reminder campaign: ' . $result['message']);
    }
    
    private function getReminderCampaignName($exhibition, $reminderType) {
        $typeNames = [
            '6_month' => '6-Month Pre-Show Reminder',
            '3_month' => '3-Month Pre-Show Reminder',
            'post_show' => 'Post-Show Follow-up'
        ];
        
        return "{$exhibition['name']} - {$typeNames[$reminderType]}";
    }
    
    private function getReminderCampaignType($reminderType) {
        $typeMapping = [
            '6_month' => 'pre_show_6mo',
            '3_month' => 'pre_show_3mo',
            'post_show' => 'post_show'
        ];
        
        return $typeMapping[$reminderType];
    }
    
    private function getReminderSubjectTemplate($reminderType) {
        $templates = [
            '6_month' => 'Planning Your Exhibition Stand for {exhibition_name}',
            '3_month' => 'Exhibition Stand Design for {exhibition_name}',
            'post_show' => 'How was your {exhibition_name} experience?'
        ];
        
        return $templates[$reminderType];
    }
    
    private function getReminderBodyTemplate($reminderType) {
        // These will be enhanced by AI personalization
        return '';
    }
    
    private function getReminderAIPrompt($reminderType) {
        $prompts = [
            '6_month' => 'Focus on early planning benefits, design consultation, and early booking discounts for the exhibition.',
            '3_month' => 'Emphasize timeline, our expertise, and portfolio of similar projects for the upcoming exhibition.',
            'post_show' => 'Ask about their experience, offer improvements for next time, and build relationship for future exhibitions.'
        ];
        
        return $prompts[$reminderType];
    }
    
    private function logReminder($exhibitionId, $reminderType) {
        $stmt = $this->db->prepare("
            INSERT INTO campaign_reminders (exhibition_id, reminder_type, created_at)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$exhibitionId, $reminderType]);
    }
    
    private function cleanupOldData() {
        try {
            // Clean up old email logs (keep last 6 months)
            $stmt = $this->db->prepare("
                DELETE FROM email_logs 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)
            ");
            $stmt->execute();
            
            // Clean up old human review queue items (keep last 3 months)
            $stmt = $this->db->prepare("
                DELETE FROM human_review_queue 
                WHERE status = 'resolved' 
                AND reviewed_at < DATE_SUB(NOW(), INTERVAL 3 MONTH)
            ");
            $stmt->execute();
            
            // Clean up old campaign executions (keep last 3 months)
            $stmt = $this->db->prepare("
                DELETE FROM campaign_executions 
                WHERE executed_at < DATE_SUB(NOW(), INTERVAL 3 MONTH)
            ");
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log('Cleanup error: ' . $e->getMessage());
        }
    }
    
    public function scheduleCampaign($campaignId, $scheduleData) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO campaign_schedules (campaign_id, scheduled_date, scheduled_time, 
                    recurrence_pattern, is_active, created_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $campaignId,
                $scheduleData['scheduled_date'],
                $scheduleData['scheduled_time'] ?? '09:00:00',
                $scheduleData['recurrence_pattern'] ?? 'once',
                $scheduleData['is_active'] ?? true,
                $scheduleData['created_by']
            ]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Campaign scheduled successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Failed to schedule campaign'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Scheduling failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function getScheduledCampaigns() {
        try {
            $stmt = $this->db->prepare("
                SELECT cs.*, ec.campaign_name, ec.campaign_type, e.name as exhibition_name
                FROM campaign_schedules cs
                JOIN email_campaigns ec ON cs.campaign_id = ec.id
                JOIN exhibitions e ON ec.exhibition_id = e.id
                WHERE cs.is_active = 1
                ORDER BY cs.scheduled_date, cs.scheduled_time
            ");
            
            $stmt->execute();
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'schedules' => $schedules
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch scheduled campaigns: ' . $e->getMessage()
            ];
        }
    }
    
    public function getUpcomingReminders() {
        try {
            $stmt = $this->db->prepare("
                SELECT e.*, 
                    CASE 
                        WHEN e.start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'this_week'
                        WHEN e.start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'this_month'
                        WHEN e.start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) THEN 'next_quarter'
                        ELSE 'future'
                    END as urgency
                FROM exhibitions e
                WHERE e.status IN ('upcoming', 'active')
                ORDER BY e.start_date
            ");
            
            $stmt->execute();
            $upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'upcoming' => $upcoming
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch upcoming reminders: ' . $e->getMessage()
            ];
        }
    }
    
    public function createAutomaticCampaigns() {
        $results = [
            'created' => 0,
            'errors' => []
        ];
        
        try {
            // Get exhibitions that need automatic campaigns created
            $stmt = $this->db->prepare("
                SELECT * FROM exhibitions
                WHERE start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 MONTH)
                AND status = 'upcoming'
                AND id NOT IN (
                    SELECT DISTINCT exhibition_id FROM email_campaigns 
                    WHERE campaign_type IN ('pre_show_6mo', 'pre_show_3mo')
                )
            ");
            
            $stmt->execute();
            $exhibitions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($exhibitions as $exhibition) {
                try {
                    // Create 6-month campaign if applicable
                    if (strtotime($exhibition['start_date']) <= strtotime('+6 months')) {
                        $this->createReminderCampaign($exhibition, '6_month');
                        $results['created']++;
                    }
                    
                    // Create 3-month campaign if applicable
                    if (strtotime($exhibition['start_date']) <= strtotime('+3 months')) {
                        $this->createReminderCampaign($exhibition, '3_month');
                        $results['created']++;
                    }
                    
                } catch (Exception $e) {
                    $results['errors'][] = "Failed to create automatic campaigns for {$exhibition['name']}: " . $e->getMessage();
                }
            }
            
        } catch (Exception $e) {
            $results['errors'][] = 'Database error in automatic campaigns: ' . $e->getMessage();
        }
        
        return $results;
    }
}
?>
