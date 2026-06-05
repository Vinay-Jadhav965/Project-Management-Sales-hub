<?php
// AI Configuration for WEMakeStudio Exhibition Platform

class AIConfig {
    private $apiKey;
    private $baseUrl = 'https://api.openai.com/v1';
    private $model = 'gpt-3.5-turbo';
    private $maxTokens = 1000;
    private $temperature = 0.7;
    
    public function __construct() {
        global $db;
        
        // Get API key from database settings
        $stmt = $db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'ai_api_key'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $this->apiKey = $result['setting_value'] ?? '';
        
        if (empty($this->apiKey)) {
            throw new Exception("AI API key not configured. Please set it in system settings.");
        }
    }
    
    public function generateEmail($companyInfo, $contactPerson, $exhibitionInfo, $customContext = '') {
        $prompt = $this->buildEmailPrompt($companyInfo, $contactPerson, $exhibitionInfo, $customContext);
        
        $data = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a professional business development assistant for WEMakeStudio, an exhibition stand design and construction company. Write personalized, human-like emails that are compelling but not overly aggressive. Focus on building relationships and showcasing our expertise.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'max_tokens' => $this->maxTokens,
            'temperature' => $this->temperature
        ];
        
        $response = $this->makeAPICall('chat/completions', $data);
        
        if (isset($response['choices'][0]['message']['content'])) {
            return [
                'subject' => $this->extractSubject($response['choices'][0]['message']['content']),
                'body' => $response['choices'][0]['message']['content']
            ];
        }
        
        throw new Exception("Failed to generate email content");
    }
    
    private function buildEmailPrompt($companyInfo, $contactPerson, $exhibitionInfo, $customContext) {
        return "Write a personalized email to {$contactPerson['name']} from {$companyInfo['name']} 
        regarding their participation in {$exhibitionInfo['name']} exhibition ({$exhibitionInfo['dates']}).
        
        Company details: " . json_encode($companyInfo) . "
        Contact person: " . json_encode($contactPerson) . "
        Exhibition details: " . json_encode($exhibitionInfo) . "
        
        Custom context: {$customContext}
        
        The email should:
        1. Be personalized and show we've researched their company
        2. Highlight our expertise in exhibition stand design
        3. Mention the specific exhibition they're attending
        4. Include a clear call to action
        5. Be professional but friendly and conversational
        6. Include a subject line
        
        Format the response as a complete email with subject line at the top.";
    }
    
    private function extractSubject($emailContent) {
        $lines = explode("\n", $emailContent);
        foreach ($lines as $line) {
            if (stripos($line, 'subject:') === 0) {
                return trim(str_replace('subject:', '', $line));
            }
        }
        
        // Fallback subject if none found
        return "Exhibition Stand Design for " . $this->exhibitionInfo['name'];
    }
    
    public function analyzeResponse($emailContent, $originalContext) {
        $prompt = "Analyze this email response and determine if it requires human attention:
        
        Original context: " . json_encode($originalContext) . "
        Response received: {$emailContent}
        
        Categorize the response as:
        1. Positive (interested, wants more info)
        2. Negative (not interested, already has contractor)
        3. Question (requires specific answer or technical details)
        4. Neutral (acknowledgment, needs follow-up)
        
        If it's a question, identify what specific information is needed.
        Provide a brief summary and recommended action.";
        
        $data = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are analyzing email responses for a business development team. Provide clear categorization and actionable insights.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'max_tokens' => 500,
            'temperature' => 0.3
        ];
        
        $response = $this->makeAPICall('chat/completions', $data);
        
        if (isset($response['choices'][0]['message']['content'])) {
            return $this->parseAnalysis($response['choices'][0]['message']['content']);
        }
        
        throw new Exception("Failed to analyze email response");
    }
    
    private function parseAnalysis($analysisText) {
        // Parse the AI analysis into structured data
        $lines = explode("\n", $analysisText);
        $result = [
            'category' => 'neutral',
            'requires_human_review' => false,
            'summary' => '',
            'recommended_action' => '',
            'raw_analysis' => $analysisText
        ];
        
        foreach ($lines as $line) {
            $line = strtolower(trim($line));
            if (strpos($line, 'positive') !== false) $result['category'] = 'positive';
            elseif (strpos($line, 'negative') !== false) $result['category'] = 'negative';
            elseif (strpos($line, 'question') !== false) {
                $result['category'] = 'question';
                $result['requires_human_review'] = true;
            }
        }
        
        return $result;
    }
    
    private function makeAPICall($endpoint, $data) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->baseUrl . '/' . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey
            ],
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("AI API request failed with status {$httpCode}: {$response}");
        }
        
        return json_decode($response, true);
    }
}
?>
