<?php
// Email Configuration for WEMakeStudio Exhibition Platform

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class EmailConfig {
    private $mail;
    private $db;
    
    public function __construct() {
        global $db;
        $this->db = $db;
        $this->mail = new PHPMailer(true);
        $this->configureSMTP();
    }
    
    private function configureSMTP() {
        try {
            // Get SMTP settings from database
            $settings = $this->getEmailSettings();
            
            // Server settings
            $this->mail->SMTPDebug = SMTP::DEBUG_OFF; // Disable debug output in production
            $this->mail->isSMTP();
            $this->mail->Host       = $settings['smtp_host'];
            $this->mail->SMTPAuth   = true;
            $this->mail->Username   = $settings['smtp_username'];
            $this->mail->Password   = $settings['smtp_password'];
            $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mail->Port       = $settings['smtp_port'];
            
            // Default from address
            $this->mail->setFrom($settings['from_email'], 'WEMakeStudio');
            
        } catch (Exception $e) {
            throw new Exception("SMTP configuration failed: " . $e->getMessage());
        }
    }
    
    private function getEmailSettings() {
        $settings = [
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_username' => '',
            'smtp_password' => '',
            'from_email' => 'noreply@wemakestudio.com'
        ];
        
        $keys = array_keys($settings);
        foreach ($keys as $key) {
            $stmt = $this->db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($result) {
                $settings[$key] = $result['setting_value'];
            }
        }
        
        return $settings;
    }
    
    public function sendEmail($to, $subject, $body, $campaignId = null, $standId = null) {
        try {
            // Clear previous recipients
            $this->mail->clearAddresses();
            
            // Add recipient
            $this->mail->addAddress($to);
            
            // Content
            $this->mail->isHTML(true);
            $this->mail->Subject = $subject;
            $this->mail->Body    = $this->formatEmailBody($body);
            $this->mail->AltBody = strip_tags($body);
            
            // Send email
            $result = $this->mail->send();
            
            // Log the email
            $this->logEmail($campaignId, $standId, $to, $subject, $body, 'sent');
            
            return [
                'success' => true,
                'message' => 'Email sent successfully',
                'email_id' => $this->logEmailId
            ];
            
        } catch (Exception $e) {
            // Log failed email
            $this->logEmail($campaignId, $standId, $to, $subject, $body, 'failed', $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Email failed to send: ' . $e->getMessage()
            ];
        }
    }
    
    private function formatEmailBody($body) {
        // Convert plain text to HTML email format
        $body = nl2br($body);
        
        // Add basic HTML structure
        $htmlBody = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Email from WEMakeStudio</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-bottom: 20px; }
                .footer { border-top: 1px solid #ddd; padding-top: 10px; margin-top: 20px; font-size: 12px; color: #666; }
                .signature { margin-top: 30px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2 style="color: #007bff; margin: 0;">WEMakeStudio</h2>
                    <p style="margin: 5px 0 0 0; font-size: 14px;">Exhibition Stand Design & Construction</p>
                </div>
                
                <div class="content">
                    ' . $body . '
                </div>
                
                <div class="signature">
                    <p>Best regards,<br>
                    The WEMakeStudio Team<br>
                    <a href="mailto:info@wemakestudio.com">info@wemakestudio.com</a><br>
                    <a href="https://wemakestudio.com">www.wemakestudio.com</a></p>
                </div>
                
                <div class="footer">
                    <p>This email was sent automatically through our exhibition management system. 
                    If you no longer wish to receive these emails, please reply with "UNSUBSCRIBE".</p>
                </div>
            </div>
        </body>
        </html>';
        
        return $htmlBody;
    }
    
    private function logEmail($campaignId, $standId, $to, $subject, $body, $status, $errorMessage = null) {
        $stmt = $this->db->prepare("
            INSERT INTO email_logs (campaign_id, stand_id, recipient_email, subject, body, status, sent_at, error_message)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
        ");
        
        $params = [$campaignId, $standId, $to, $subject, $body, $status];
        if ($errorMessage) {
            $params[] = $errorMessage;
        }
        
        $stmt->execute($params);
        $this->logEmailId = $this->db->lastInsertId();
    }
    
    public function sendCampaignEmails($campaignId) {
        try {
            // Get campaign details
            $campaignStmt = $this->db->prepare("
                SELECT ec.*, e.name as exhibition_name, e.start_date, e.end_date
                FROM email_campaigns ec
                JOIN exhibitions e ON ec.exhibition_id = e.id
                WHERE ec.id = ? AND ec.is_active = 1
            ");
            $campaignStmt->execute([$campaignId]);
            $campaign = $campaignStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$campaign) {
                throw new Exception("Campaign not found or inactive");
            }
            
            // Get stands to email
            $standsStmt = $this->db->prepare("
                SELECT * FROM exhibition_stands
                WHERE exhibition_id = ? AND contact_email IS NOT NULL AND contact_email != ''
                AND status NOT IN ('won', 'lost', 'not_interested')
            ");
            $standsStmt->execute([$campaign['exhibition_id']]);
            $stands = $standsStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $results = [
                'total' => count($stands),
                'sent' => 0,
                'failed' => 0,
                'errors' => []
            ];
            
            foreach ($stands as $stand) {
                // Generate personalized email using AI
                $ai = new AIConfig();
                
                $companyInfo = [
                    'name' => $stand['company_name'],
                    'website' => $stand['website']
                ];
                
                $contactPerson = [
                    'name' => $stand['contact_name'] ?? 'Contact Person',
                    'email' => $stand['contact_email']
                ];
                
                $exhibitionInfo = [
                    'name' => $campaign['exhibition_name'],
                    'dates' => date('M j, Y', strtotime($campaign['start_date'])) . ' - ' . date('M j, Y', strtotime($campaign['end_date']))
                ];
                
                $emailContent = $ai->generateEmail($companyInfo, $contactPerson, $exhibitionInfo, $campaign['ai_prompt_template']);
                
                // Send the email
                $sendResult = $this->sendEmail(
                    $stand['contact_email'],
                    $emailContent['subject'],
                    $emailContent['body'],
                    $campaignId,
                    $stand['id']
                );
                
                if ($sendResult['success']) {
                    $results['sent']++;
                    // Update stand status
                    $this->updateStandStatus($stand['id'], 'contacted');
                } else {
                    $results['failed']++;
                    $results['errors'][] = "Failed to send to {$stand['contact_email']}: " . $sendResult['message'];
                }
                
                // Add delay between emails to avoid rate limiting
                sleep(1);
            }
            
            return $results;
            
        } catch (Exception $e) {
            throw new Exception("Campaign execution failed: " . $e->getMessage());
        }
    }
    
    private function updateStandStatus($standId, $status) {
        $stmt = $this->db->prepare("
            UPDATE exhibition_stands 
            SET status = ?, last_contacted = CURDATE(), updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$status, $standId]);
    }
    
    public function testEmailConfiguration() {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress('test@example.com');
            $this->mail->Subject = 'Test Email Configuration';
            $this->mail->Body = 'This is a test email to verify SMTP configuration.';
            
            // Don't actually send, just test the connection
            $this->mail->getSMTPInstance()->connect();
            $this->mail->getSMTPInstance()->hello();
            $this->mail->getSMTPInstance()->quit();
            $this->mail->getSMTPInstance()->close();
            
            return ['success' => true, 'message' => 'SMTP configuration is valid'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'SMTP configuration error: ' . $e->getMessage()];
        }
    }
}
?>
