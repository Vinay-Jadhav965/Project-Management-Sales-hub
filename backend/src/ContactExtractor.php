<?php
namespace WEMakeStudio;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class ContactExtractor {
    private $httpClient;
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
        $this->httpClient = new Client([
            'timeout' => 30,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
            ]
        ]);
    }
    
    public function extractContactsFromWebsite($websiteUrl, $companyName = '') {
        try {
            // Normalize URL
            $websiteUrl = $this->normalizeUrl($websiteUrl);
            
            // Fetch website content
            $html = $this->fetchWebsiteContent($websiteUrl);
            
            // Extract emails
            $emails = $this->extractEmails($html);
            
            // Extract phone numbers
            $phones = $this->extractPhones($html);
            
            // Extract social media links
            $socialMedia = $this->extractSocialMedia($html);
            
            // Extract contact page URLs
            $contactPages = $this->findContactPages($html, $websiteUrl);
            
            // If limited emails found, try contact pages
            if (count($emails) < 3 && !empty($contactPages)) {
                foreach ($contactPages as $contactPage) {
                    try {
                        $contactHtml = $this->fetchWebsiteContent($contactPage);
                        $contactEmails = $this->extractEmails($contactHtml);
                        $emails = array_merge($emails, $contactEmails);
                        
                        if (count($emails) >= 5) break; // Limit results
                    } catch (Exception $e) {
                        continue; // Skip failed contact pages
                    }
                }
            }
            
            // Remove duplicates and filter
            $emails = array_unique($emails);
            $emails = $this->filterEmails($emails, $companyName);
            
            return [
                'success' => true,
                'website' => $websiteUrl,
                'emails' => $emails,
                'phones' => array_unique($phones),
                'social_media' => $socialMedia,
                'contact_pages' => $contactPages
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to extract contacts: ' . $e->getMessage()
            ];
        }
    }
    
    private function normalizeUrl($url) {
        // Add protocol if missing
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        
        // Remove trailing slash
        $url = rtrim($url, '/');
        
        return $url;
    }
    
    private function fetchWebsiteContent($url) {
        try {
            $response = $this->httpClient->get($url);
            return $response->getBody()->getContents();
        } catch (RequestException $e) {
            throw new Exception("Failed to fetch website: " . $e->getMessage());
        }
    }
    
    private function extractEmails($html) {
        $emails = [];
        
        // Pattern 1: Standard email regex
        $pattern1 = '/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/';
        preg_match_all($pattern1, $html, $matches1);
        $emails = array_merge($emails, $matches1[0]);
        
        // Pattern 2: Emails in mailto links
        $pattern2 = '/mailto:([A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,})/';
        preg_match_all($pattern2, $html, $matches2);
        $emails = array_merge($emails, $matches2[1]);
        
        // Pattern 3: Emails in data attributes (common in modern sites)
        $pattern3 = '/data-(?:email|contact)="([A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,})"/';
        preg_match_all($pattern3, $html, $matches3);
        $emails = array_merge($emails, $matches3[1]);
        
        return $emails;
    }
    
    private function extractPhones($html) {
        $phones = [];
        
        // Pattern 1: International format
        $pattern1 = '/\+?\d{1,3}[-.\s]?\(?\d{1,3}\)?[-.\s]?\d{1,4}[-.\s]?\d{1,4}[-.\s]?\d{1,9}/';
        preg_match_all($pattern1, $html, $matches1);
        $phones = array_merge($phones, $matches1[0]);
        
        // Pattern 2: Phone in tel links
        $pattern2 = '/tel:([+?\d]+)/';
        preg_match_all($pattern2, $html, $matches2);
        $phones = array_merge($phones, $matches2[1]);
        
        // Filter out sequences that are too short to be phone numbers
        $phones = array_filter($phones, function($phone) {
            return strlen(preg_replace('/\D/', '', $phone)) >= 7;
        });
        
        return $phones;
    }
    
    private function extractSocialMedia($html) {
        $socialMedia = [];
        
        $platforms = [
            'linkedin' => '/linkedin\.com\/company\/([a-zA-Z0-9-]+)/',
            'facebook' => '/facebook\.com\/([a-zA-Z0-9.-]+)/',
            'twitter' => '/twitter\.com\/([a-zA-Z0-9_]+)/',
            'instagram' => '/instagram\.com\/([a-zA-Z0-9_.-]+)/',
            'youtube' => '/youtube\.com\/(channel|user)\/([a-zA-Z0-9_-]+)/'
        ];
        
        foreach ($platforms as $platform => $pattern) {
            preg_match_all($pattern, $html, $matches);
            if (!empty($matches[0])) {
                $socialMedia[$platform] = array_unique($matches[0]);
            }
        }
        
        return $socialMedia;
    }
    
    private function findContactPages($html, $baseUrl) {
        $contactPages = [];
        
        // Create DOMDocument to parse HTML
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        
        // Find links that might lead to contact pages
        $xpath = new DOMXPath($dom);
        $contactKeywords = ['contact', 'about', 'team', 'staff', 'reach', 'connect', 'get-in-touch'];
        
        $links = $xpath->query('//a[@href]');
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            $text = strtolower(trim($link->textContent));
            
            // Check if link text or href contains contact keywords
            foreach ($contactKeywords as $keyword) {
                if (strpos($text, $keyword) !== false || strpos($href, $keyword) !== false) {
                    // Convert relative URLs to absolute
                    $absoluteUrl = $this->makeAbsoluteUrl($href, $baseUrl);
                    if ($absoluteUrl && !in_array($absoluteUrl, $contactPages)) {
                        $contactPages[] = $absoluteUrl;
                    }
                    break;
                }
            }
        }
        
        return $contactPages;
    }
    
    private function makeAbsoluteUrl($url, $baseUrl) {
        // If already absolute, return as is
        if (preg_match('/^https?:\/\//', $url)) {
            return $url;
        }
        
        // Handle root-relative URLs
        if (strpos($url, '/') === 0) {
            $parsedBase = parse_url($baseUrl);
            return $parsedBase['scheme'] . '://' . $parsedBase['host'] . $url;
        }
        
        // Handle relative URLs
        return rtrim($baseUrl, '/') . '/' . ltrim($url, '/');
    }
    
    private function filterEmails($emails, $companyName) {
        $filteredEmails = [];
        $companyDomain = $this->extractCompanyDomain($companyName);
        
        // Common email patterns to prioritize
        $priorityPatterns = [
            '/info@/',
            '/contact@/',
            '/sales@/',
            '/business@/',
            '/enquiries@/',
            '/hello@/',
            '/team@/',
            '/admin@/',
            '/support@/'
        ];
        
        // Categorize emails
        $priorityEmails = [];
        $companyEmails = [];
        $generalEmails = [];
        $otherEmails = [];
        
        foreach ($emails as $email) {
            $email = strtolower(trim($email));
            
            // Skip invalid emails
            if (!$this->isValidEmail($email)) {
                continue;
            }
            
            // Skip common no-reply emails
            if (preg_match('/^(no-?reply|donotreply|noreply)/', $email)) {
                continue;
            }
            
            // Check priority patterns
            $isPriority = false;
            foreach ($priorityPatterns as $pattern) {
                if (preg_match($pattern, $email)) {
                    $priorityEmails[] = $email;
                    $isPriority = true;
                    break;
                }
            }
            
            if ($isPriority) continue;
            
            // Check if it's a company domain email
            if ($companyDomain && strpos($email, '@' . $companyDomain) !== false) {
                $companyEmails[] = $email;
            }
            // Check for common business email providers
            elseif (preg_match('/@(gmail|outlook|yahoo|hotmail)\.com/', $email)) {
                $generalEmails[] = $email;
            } else {
                $otherEmails[] = $email;
            }
        }
        
        // Combine in priority order
        $filteredEmails = array_merge(
            $priorityEmails,
            array_slice($companyEmails, 0, 3),
            array_slice($generalEmails, 0, 2),
            array_slice($otherEmails, 0, 2)
        );
        
        return array_unique($filteredEmails);
    }
    
    private function extractCompanyDomain($companyName) {
        if (empty($companyName)) return '';
        
        // Simple domain extraction from company name
        $name = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $companyName));
        return $name . '.com'; // This is a simplified approach
    }
    
    private function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public function extractFromMultipleSources($websiteUrl, $companyName = '', $additionalSources = []) {
        $allContacts = [
            'emails' => [],
            'phones' => [],
            'social_media' => []
        ];
        
        // Extract from main website
        $mainResult = $this->extractContactsFromWebsite($websiteUrl, $companyName);
        if ($mainResult['success']) {
            $allContacts['emails'] = array_merge($allContacts['emails'], $mainResult['emails']);
            $allContacts['phones'] = array_merge($allContacts['phones'], $mainResult['phones']);
            $allContacts['social_media'] = array_merge($allContacts['social_media'], $mainResult['social_media']);
        }
        
        // Extract from additional sources
        foreach ($additionalSources as $source) {
            try {
                $sourceResult = $this->extractContactsFromWebsite($source, $companyName);
                if ($sourceResult['success']) {
                    $allContacts['emails'] = array_merge($allContacts['emails'], $sourceResult['emails']);
                    $allContacts['phones'] = array_merge($allContacts['phones'], $sourceResult['phones']);
                    $allContacts['social_media'] = array_merge($allContacts['social_media'], $sourceResult['social_media']);
                }
            } catch (Exception $e) {
                continue; // Skip failed sources
            }
        }
        
        // Remove duplicates and return
        return [
            'success' => true,
            'emails' => array_unique($allContacts['emails']),
            'phones' => array_unique($allContacts['phones']),
            'social_media' => $allContacts['social_media']
        ];
    }
    
    public function updateStandContacts($standId, $contactData) {
        try {
            $stmt = $this->db->prepare("
                UPDATE exhibition_stands 
                SET contact_email = ?, contact_phone = ?, website = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $contactData['primary_email'] ?? '',
                $contactData['primary_phone'] ?? '',
                $contactData['website'] ?? '',
                $standId
            ]);
            
            if ($result) {
                // Store additional contact details
                if (!empty($contactData['additional_emails'])) {
                    $this->storeAdditionalContacts($standId, 'email', $contactData['additional_emails']);
                }
                
                if (!empty($contactData['additional_phones'])) {
                    $this->storeAdditionalContacts($standId, 'phone', $contactData['additional_phones']);
                }
                
                return [
                    'success' => true,
                    'message' => 'Contact information updated successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Failed to update stand contacts'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    private function storeAdditionalContacts($standId, $type, $contacts) {
        // This would store additional contacts in a separate table
        // For now, we'll just log them or store them in JSON format
        $stmt = $this->db->prepare("
            UPDATE exhibition_stands 
            SET notes = CONCAT(IFNULL(notes, ''), '\nAdditional $type: ', ?)
            WHERE id = ?
        ");
        
        $contactList = implode(', ', $contacts);
        $stmt->execute([$contactList, $standId]);
    }
}
?>
