<?php
namespace WEMakeStudio;

class CampaignManager {
    private $db;
    private $emailConfig;
    
    public function __construct($database) {
        $this->db = $database;
        $this->emailConfig = new \EmailConfig();
    }
    
    public function createCampaign($campaignData) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO email_campaigns (exhibition_id, campaign_name, campaign_type, 
                    subject_template, body_template, ai_prompt_template, send_date, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $campaignData['exhibition_id'],
                $campaignData['campaign_name'],
                $campaignData['campaign_type'],
                $campaignData['subject_template'] ?? '',
                $campaignData['body_template'] ?? '',
                $campaignData['ai_prompt_template'] ?? '',
                $campaignData['send_date'] ?? null,
                $campaignData['created_by']
            ]);
            
            $campaignId = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'message' => 'Campaign created successfully',
                'campaign_id' => $campaignId
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create campaign: ' . $e->getMessage()
            ];
        }
    }
    
    public function getCampaigns($exhibitionId = null, $status = null) {
        try {
            $query = "
                SELECT ec.*, e.name as exhibition_name, u.full_name as created_by_name,
                       COUNT(el.id) as emails_sent,
                       SUM(CASE WHEN el.status = 'delivered' THEN 1 ELSE 0 END) as emails_delivered,
                       SUM(CASE WHEN el.status = 'opened' THEN 1 ELSE 0 END) as emails_opened,
                       SUM(CASE WHEN el.status = 'replied' THEN 1 ELSE 0 END) as emails_replied
                FROM email_campaigns ec
                LEFT JOIN exhibitions e ON ec.exhibition_id = e.id
                LEFT JOIN users u ON ec.created_by = u.id
                LEFT JOIN email_logs el ON ec.id = el.campaign_id
            ";
            
            $params = [];
            $conditions = [];
            
            if ($exhibitionId) {
                $conditions[] = "ec.exhibition_id = ?";
                $params[] = $exhibitionId;
            }
            
            if ($status === 'active') {
                $conditions[] = "ec.is_active = 1";
            } elseif ($status === 'inactive') {
                $conditions[] = "ec.is_active = 0";
            }
            
            if (!empty($conditions)) {
                $query .= " WHERE " . implode(' AND ', $conditions);
            }
            
            $query .= " GROUP BY ec.id ORDER BY ec.created_at DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $campaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'campaigns' => $campaigns
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch campaigns: ' . $e->getMessage()
            ];
        }
    }
    
    public function getCampaign($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT ec.*, e.name as exhibition_name, u.full_name as created_by_name
                FROM email_campaigns ec
                LEFT JOIN exhibitions e ON ec.exhibition_id = e.id
                LEFT JOIN users u ON ec.created_by = u.id
                WHERE ec.id = ?
            ");
            $stmt->execute([$id]);
            $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$campaign) {
                return [
                    'success' => false,
                    'message' => 'Campaign not found'
                ];
            }
            
            // Get campaign statistics
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_emails,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN status = 'opened' THEN 1 ELSE 0 END) as opened,
                    SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied,
                    SUM(CASE WHEN status = 'bounced' THEN 1 ELSE 0 END) as bounced,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                FROM email_logs
                WHERE campaign_id = ?
            ");
            $stmt->execute([$id]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $campaign['statistics'] = $stats;
            
            return [
                'success' => true,
                'campaign' => $campaign
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch campaign: ' . $e->getMessage()
            ];
        }
    }
    
    public function executeCampaign($campaignId, $options = []) {
        try {
            // Get campaign details
            $campaignResult = $this->getCampaign($campaignId);
            if (!$campaignResult['success']) {
                return $campaignResult;
            }
            
            $campaign = $campaignResult['campaign'];
            
            if (!$campaign['is_active']) {
                return [
                    'success' => false,
                    'message' => 'Campaign is not active'
                ];
            }
            
            // Get target stands
            $targetStands = $this->getTargetStands($campaignId, $options);
            
            if (empty($targetStands)) {
                return [
                    'success' => false,
                    'message' => 'No target stands found for this campaign'
                ];
            }
            
            $results = [
                'total' => count($targetStands),
                'sent' => 0,
                'failed' => 0,
                'skipped' => 0,
                'errors' => []
            ];
            
            foreach ($targetStands as $stand) {
                try {
                    // Generate personalized email
                    $emailResult = $this->generatePersonalizedEmail($campaign, $stand);
                    
                    if (!$emailResult['success']) {
                        $results['failed']++;
                        $results['errors'][] = "Failed to generate email for {$stand['company_name']}: " . $emailResult['message'];
                        continue;
                    }
                    
                    // Send email
                    $sendResult = $this->emailConfig->sendEmail(
                        $stand['contact_email'],
                        $emailResult['subject'],
                        $emailResult['body'],
                        $campaignId,
                        $stand['id']
                    );
                    
                    if ($sendResult['success']) {
                        $results['sent']++;
                        $this->updateStandStatus($stand['id'], 'contacted');
                    } else {
                        $results['failed']++;
                        $results['errors'][] = "Failed to send email to {$stand['contact_email']}: " . $sendResult['message'];
                    }
                    
                    // Add delay between emails to avoid rate limiting
                    if ($options['delay_between_emails'] ?? true) {
                        sleep(1);
                    }
                    
                } catch (Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = "Error processing {$stand['company_name']}: " . $e->getMessage();
                }
            }
            
            // Update campaign status
            $this->updateCampaignStatus($campaignId, $results);
            
            return [
                'success' => true,
                'message' => 'Campaign execution completed',
                'results' => $results
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Campaign execution failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function getTargetStands($campaignId, $options) {
        $campaignResult = $this->getCampaign($campaignId);
        $campaign = $campaignResult['campaign'];
        
        $query = "
            SELECT * FROM exhibition_stands
            WHERE exhibition_id = ? AND contact_email IS NOT NULL AND contact_email != ''
        ";
        
        $params = [$campaign['exhibition_id']];
        
        // Filter by stand status if specified
        if (!empty($options['target_statuses'])) {
            $placeholders = str_repeat('?,', count($options['target_statuses']) - 1) . '?';
            $query .= " AND status IN ($placeholders)";
            $params = array_merge($params, $options['target_statuses']);
        } else {
            // Default: exclude already contacted, won, and not interested
            $query .= " AND status NOT IN ('contacted', 'won', 'not_interested')";
        }
        
        // Exclude recently contacted if specified
        if ($options['exclude_recently_contacted'] ?? true) {
            $query .= " AND (last_contacted IS NULL OR last_contacted < DATE_SUB(NOW(), INTERVAL 30 DAY))";
        }
        
        $query .= " ORDER BY company_name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function generatePersonalizedEmail($campaign, $stand) {
        try {
            $ai = new \AIConfig();
            
            $companyInfo = [
                'name' => $stand['company_name'],
                'website' => $stand['website'],
                'industry' => $stand['industry'] ?? 'Unknown'
            ];
            
            $contactPerson = [
                'name' => $stand['contact_name'] ?? 'Contact Person',
                'email' => $stand['contact_email'],
                'position' => $stand['contact_position'] ?? ''
            ];
            
            $exhibitionInfo = [
                'name' => $campaign['exhibition_name'],
                'dates' => $this->getExhibitionDates($campaign['exhibition_id'])
            ];
            
            // Build custom context
            $customContext = $campaign['ai_prompt_template'] ?? '';
            $customContext .= "\n\nCampaign Type: " . $campaign['campaign_type'];
            $customContext .= "\nPrevious Interactions: " . ($stand['notes'] ?? 'None');
            
            $emailContent = $ai->generateEmail($companyInfo, $contactPerson, $exhibitionInfo, $customContext);
            
            return [
                'success' => true,
                'subject' => $emailContent['subject'],
                'body' => $emailContent['body']
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to generate email: ' . $e->getMessage()
            ];
        }
    }
    
    private function getExhibitionDates($exhibitionId) {
        $stmt = $this->db->prepare("SELECT start_date, end_date FROM exhibitions WHERE id = ?");
        $stmt->execute([$exhibitionId]);
        $exhibition = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exhibition) {
            return date('M j, Y', strtotime($exhibition['start_date'])) . 
                   ' - ' . 
                   date('M j, Y', strtotime($exhibition['end_date']));
        }
        
        return 'Dates TBD';
    }
    
    private function updateStandStatus($standId, $status) {
        $stmt = $this->db->prepare("
            UPDATE exhibition_stands 
            SET status = ?, last_contacted = CURDATE(), updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$status, $standId]);
    }
    
    private function updateCampaignStatus($campaignId, $results) {
        // Log campaign execution
        $stmt = $this->db->prepare("
            INSERT INTO campaign_executions (campaign_id, total_targets, sent_count, failed_count, executed_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $campaignId,
            $results['total'],
            $results['sent'],
            $results['failed']
        ]);
    }
    
    public function scheduleCampaign($campaignId, $scheduleData) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO campaign_schedules (campaign_id, scheduled_date, scheduled_time, 
                    recurrence_pattern, is_active, created_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $campaignId,
                $scheduleData['scheduled_date'],
                $scheduleData['scheduled_time'] ?? '09:00:00',
                $scheduleData['recurrence_pattern'] ?? 'once',
                $scheduleData['is_active'] ?? true,
                $scheduleData['created_by']
            ]);
            
            return [
                'success' => true,
                'message' => 'Campaign scheduled successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to schedule campaign: ' . $e->getMessage()
            ];
        }
    }
    
    public function processEmailResponses() {
        try {
            // Get recent email logs that need response processing
            $stmt = $this->db->prepare("
                SELECT el.*, es.company_name, es.ai_conversation_history
                FROM email_logs el
                JOIN exhibition_stands es ON el.stand_id = es.id
                WHERE el.status IN ('replied', 'bounced')
                AND el.processed = 0
                ORDER BY el.replied_at DESC
                LIMIT 50
            ");
            $stmt->execute();
            $responses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $processed = 0;
            $needsHumanReview = 0;
            
            foreach ($responses as $response) {
                try {
                    $ai = new \AIConfig();
                    
                    $originalContext = [
                        'campaign_type' => $this->getCampaignType($response['campaign_id']),
                        'company_name' => $response['company_name'],
                        'conversation_history' => json_decode($response['ai_conversation_history'] ?? '[]', true)
                    ];
                    
                    $analysis = $ai->analyzeResponse($response['body'], $originalContext);
                    
                    if ($analysis['requires_human_review']) {
                        $this->addToHumanReviewQueue($response['stand_id'], $response['body'], $analysis);
                        $needsHumanReview++;
                    } else {
                        // Auto-respond or update status based on analysis
                        $this->handleAutoResponse($response['stand_id'], $analysis);
                    }
                    
                    // Mark as processed
                    $this->markResponseAsProcessed($response['id']);
                    $processed++;
                    
                } catch (Exception $e) {
                    error_log("Failed to process response {$response['id']}: " . $e->getMessage());
                    continue;
                }
            }
            
            return [
                'success' => true,
                'processed' => $processed,
                'needs_human_review' => $needsHumanReview,
                'message' => "Processed {$processed} responses, {$needsHumanReview} need human review"
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to process responses: ' . $e->getMessage()
            ];
        }
    }
    
    private function getCampaignType($campaignId) {
        $stmt = $this->db->prepare("SELECT campaign_type FROM email_campaigns WHERE id = ?");
        $stmt->execute([$campaignId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['campaign_type'] ?? 'unknown';
    }
    
    private function addToHumanReviewQueue($standId, $responseText, $analysis) {
        $stmt = $this->db->prepare("
            INSERT INTO human_review_queue (stand_id, conversation_context, question, ai_response, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        
        $context = [
            'response_text' => $responseText,
            'analysis' => $analysis,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $stmt->execute([
            $standId,
            json_encode($context),
            "Customer responded: " . substr($responseText, 0, 200) . "...",
            json_encode($analysis)
        ]);
    }
    
    private function handleAutoResponse($standId, $analysis) {
        // Update stand status based on AI analysis
        $newStatus = 'contacted'; // default
        
        if ($analysis['category'] === 'positive') {
            $newStatus = 'responded';
        } elseif ($analysis['category'] === 'negative') {
            $newStatus = 'not_interested';
        }
        
        $stmt = $this->db->prepare("
            UPDATE exhibition_stands 
            SET status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$newStatus, $standId]);
    }
    
    private function markResponseAsProcessed($logId) {
        $stmt = $this->db->prepare("
            UPDATE email_logs 
            SET processed = 1, processed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$logId]);
    }
    
    public function getCampaignTemplates() {
        return [
            'pre_show_6mo' => [
                'name' => 'Pre-Show (6 Months)',
                'subject_template' => 'Exhibition Stand Design for {exhibition_name}',
                'ai_prompt_template' => 'Focus on early planning benefits, design consultation, and early booking discounts.'
            ],
            'pre_show_3mo' => [
                'name' => 'Pre-Show (3 Months)',
                'subject_template' => 'Your Exhibition Stand at {exhibition_name}',
                'ai_prompt_template' => 'Emphasize timeline, our expertise, and portfolio of similar projects.'
            ],
            'post_show' => [
                'name' => 'Post-Show Follow-up',
                'subject_template' => 'How was your {exhibition_name} experience?',
                'ai_prompt_template' => 'Ask about their experience, offer improvements for next time, and build relationship.'
            ],
            'custom' => [
                'name' => 'Custom Campaign',
                'subject_template' => '',
                'ai_prompt_template' => ''
            ]
        ];
    }
}
?>
