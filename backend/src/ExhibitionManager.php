<?php
namespace WEMakeStudio;

class ExhibitionManager {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function createExhibition($exhibitionData) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO exhibitions (name, description, venue, city, country, start_date, end_date, 
                    floorplan_url, website_url, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $exhibitionData['name'],
                $exhibitionData['description'] ?? '',
                $exhibitionData['venue'] ?? '',
                $exhibitionData['city'] ?? '',
                $exhibitionData['country'] ?? '',
                $exhibitionData['start_date'],
                $exhibitionData['end_date'],
                $exhibitionData['floorplan_url'] ?? '',
                $exhibitionData['website_url'] ?? '',
                $exhibitionData['created_by']
            ]);
            
            $exhibitionId = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'message' => 'Exhibition created successfully',
                'exhibition_id' => $exhibitionId
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create exhibition: ' . $e->getMessage()
            ];
        }
    }
    
    public function getExhibitions($status = null, $limit = null, $offset = 0) {
        try {
            $query = "
                SELECT e.*, u.full_name as created_by_name,
                       COUNT(es.id) as total_stands,
                       SUM(CASE WHEN es.status = 'won' THEN 1 ELSE 0 END) as won_stands,
                       SUM(CASE WHEN es.status = 'lost' THEN 1 ELSE 0 END) as lost_stands
                FROM exhibitions e
                LEFT JOIN users u ON e.created_by = u.id
                LEFT JOIN exhibition_stands es ON e.id = es.exhibition_id
            ";
            
            $params = [];
            
            if ($status) {
                $query .= " WHERE e.status = ?";
                $params[] = $status;
            }
            
            $query .= " GROUP BY e.id ORDER BY e.start_date DESC";
            
            if ($limit) {
                $query .= " LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $exhibitions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'exhibitions' => $exhibitions
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch exhibitions: ' . $e->getMessage()
            ];
        }
    }
    
    public function getExhibition($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT e.*, u.full_name as created_by_name
                FROM exhibitions e
                LEFT JOIN users u ON e.created_by = u.id
                WHERE e.id = ?
            ");
            $stmt->execute([$id]);
            $exhibition = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$exhibition) {
                return [
                    'success' => false,
                    'message' => 'Exhibition not found'
                ];
            }
            
            // Get stands statistics
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_stands,
                    SUM(CASE WHEN status = 'uncontacted' THEN 1 ELSE 0 END) as uncontacted,
                    SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted,
                    SUM(CASE WHEN status = 'responded' THEN 1 ELSE 0 END) as responded,
                    SUM(CASE WHEN status = 'brief_sent' THEN 1 ELSE 0 END) as brief_sent,
                    SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won,
                    SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
                    SUM(CASE WHEN status = 'not_interested' THEN 1 ELSE 0 END) as not_interested
                FROM exhibition_stands
                WHERE exhibition_id = ?
            ");
            $stmt->execute([$id]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $exhibition['statistics'] = $stats;
            
            return [
                'success' => true,
                'exhibition' => $exhibition
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch exhibition: ' . $e->getMessage()
            ];
        }
    }
    
    public function updateExhibition($id, $exhibitionData) {
        try {
            $stmt = $this->db->prepare("
                UPDATE exhibitions 
                SET name = ?, description = ?, venue = ?, city = ?, country = ?, 
                    start_date = ?, end_date = ?, floorplan_url = ?, website_url = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([
                $exhibitionData['name'],
                $exhibitionData['description'] ?? '',
                $exhibitionData['venue'] ?? '',
                $exhibitionData['city'] ?? '',
                $exhibitionData['country'] ?? '',
                $exhibitionData['start_date'],
                $exhibitionData['end_date'],
                $exhibitionData['floorplan_url'] ?? '',
                $exhibitionData['website_url'] ?? '',
                $id
            ]);
            
            return [
                'success' => true,
                'message' => 'Exhibition updated successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update exhibition: ' . $e->getMessage()
            ];
        }
    }
    
    public function deleteExhibition($id) {
        try {
            // Check if exhibition has stands
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM exhibition_stands WHERE exhibition_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                return [
                    'success' => false,
                    'message' => 'Cannot delete exhibition with existing stands. Remove stands first.'
                ];
            }
            
            $stmt = $this->db->prepare("DELETE FROM exhibitions WHERE id = ?");
            $stmt->execute([$id]);
            
            return [
                'success' => true,
                'message' => 'Exhibition deleted successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to delete exhibition: ' . $e->getMessage()
            ];
        }
    }
    
    public function uploadFloorplan($exhibitionId, $fileData) {
        try {
            // Validate file
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 10 * 1024 * 1024; // 10MB
            
            if (!in_array($fileData['type'], $allowedTypes)) {
                return [
                    'success' => false,
                    'message' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.'
                ];
            }
            
            if ($fileData['size'] > $maxSize) {
                return [
                    'success' => false,
                    'message' => 'File too large. Maximum size is 10MB.'
                ];
            }
            
            // Create upload directory if it doesn't exist
            $uploadDir = '../assets/floorplans/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $filename = 'exhibition_' . $exhibitionId . '_' . time() . '.' . pathinfo($fileData['name'], PATHINFO_EXTENSION);
            $filepath = $uploadDir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($fileData['tmp_name'], $filepath)) {
                // Update exhibition record
                $stmt = $this->db->prepare("
                    UPDATE exhibitions 
                    SET floorplan_image_path = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$filename, $exhibitionId]);
                
                return [
                    'success' => true,
                    'message' => 'Floorplan uploaded successfully',
                    'filename' => $filename
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to upload file'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function processFloorplan($exhibitionId) {
        try {
            // Get exhibition details
            $stmt = $this->db->prepare("SELECT * FROM exhibitions WHERE id = ?");
            $stmt->execute([$exhibitionId]);
            $exhibition = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$exhibition || !$exhibition['floorplan_image_path']) {
                return [
                    'success' => false,
                    'message' => 'No floorplan image found for this exhibition'
                ];
            }
            
            $imagePath = '../assets/floorplans/' . $exhibition['floorplan_image_path'];
            
            // Use OCR to extract text from floorplan
            $ocr = new TesseractOCR();
            $ocr->image($imagePath);
            $extractedText = $ocr->run();
            
            // Parse extracted text to find stand numbers and company names
            $stands = $this->parseFloorplanText($extractedText);
            
            // Create stands in database
            $createdStands = [];
            foreach ($stands as $stand) {
                $result = $this->createStand($exhibitionId, $stand);
                if ($result['success']) {
                    $createdStands[] = $stand;
                }
            }
            
            return [
                'success' => true,
                'message' => 'Floorplan processed successfully',
                'extracted_stands' => count($createdStands),
                'stands' => $createdStands
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Floorplan processing failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function parseFloorplanText($text) {
        $stands = [];
        
        // Pattern to match stand numbers and company names
        // This is a simplified example - you'd need to adjust based on actual floorplan formats
        $patterns = [
            '/Stand\s+(\w+)\s*[:\-]\s*([A-Za-z0-9\s&]+)/i',
            '/(\w+)\s*[:\-]\s*([A-Za-z0-9\s&]+)/i',
            '/Booth\s+(\w+)\s*[:\-]\s*([A-Za-z0-9\s&]+)/i'
        ];
        
        $lines = explode("\n", $text);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line, $matches)) {
                    $stands[] = [
                        'stand_number' => trim($matches[1]),
                        'company_name' => trim($matches[2])
                    ];
                    break;
                }
            }
        }
        
        return array_unique($stands, SORT_REGULAR);
    }
    
    public function createStand($exhibitionId, $standData) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO exhibition_stands (exhibition_id, stand_number, company_name, 
                    contact_email, contact_phone, website)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $exhibitionId,
                $standData['stand_number'],
                $standData['company_name'],
                $standData['contact_email'] ?? '',
                $standData['contact_phone'] ?? '',
                $standData['website'] ?? ''
            ]);
            
            $standId = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'message' => 'Stand created successfully',
                'stand_id' => $standId
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create stand: ' . $e->getMessage()
            ];
        }
    }
}
?>
