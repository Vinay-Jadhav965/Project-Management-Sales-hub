<?php
namespace WEMakeStudio;

class LeadManager {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function getLeads($exhibitionId = null, $status = null, $search = null, $limit = null, $offset = 0) {
        try {
            $query = "
                SELECT es.*, e.name as exhibition_name, e.start_date as exhibition_start_date,
                       u.full_name as assigned_to_name
                FROM exhibition_stands es
                LEFT JOIN exhibitions e ON es.exhibition_id = e.id
                LEFT JOIN users u ON es.assigned_to = u.id
                WHERE 1=1
            ";
            
            $params = [];
            
            if ($exhibitionId) {
                $query .= " AND es.exhibition_id = ?";
                $params[] = $exhibitionId;
            }
            
            if ($status) {
                $query .= " AND es.status = ?";
                $params[] = $status;
            }
            
            if ($search) {
                $query .= " AND (es.company_name LIKE ? OR es.contact_email LIKE ? OR es.stand_number LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $query .= " ORDER BY es.updated_at DESC";
            
            if ($limit) {
                $query .= " LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'leads' => $leads
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch leads: ' . $e->getMessage()
            ];
        }
    }
    
    public function getLead($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT es.*, e.name as exhibition_name, e.start_date as exhibition_start_date,
                       u.full_name as assigned_to_name
                FROM exhibition_stands es
                LEFT JOIN exhibitions e ON es.exhibition_id = e.id
                LEFT JOIN users u ON es.assigned_to = u.id
                WHERE es.id = ?
            ");
            $stmt->execute([$id]);
            $lead = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$lead) {
                return [
                    'success' => false,
                    'message' => 'Lead not found'
                ];
            }
            
            // Get email history
            $stmt = $this->db->prepare("
                SELECT el.*, ec.campaign_name
                FROM email_logs el
                LEFT JOIN email_campaigns ec ON el.campaign_id = ec.id
                WHERE el.stand_id = ?
                ORDER BY el.sent_at DESC
                LIMIT 10
            ");
            $stmt->execute([$id]);
            $emailHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $lead['email_history'] = $emailHistory;
            
            return [
                'success' => true,
                'lead' => $lead
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch lead: ' . $e->getMessage()
            ];
        }
    }
    
    public function createLead($leadData) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO exhibition_stands (exhibition_id, stand_number, company_name, 
                    contact_email, contact_phone, website, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $leadData['exhibition_id'],
                $leadData['stand_number'] ?? '',
                $leadData['company_name'],
                $leadData['contact_email'] ?? '',
                $leadData['contact_phone'] ?? '',
                $leadData['website'] ?? '',
                $leadData['notes'] ?? ''
            ]);
            
            $leadId = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'message' => 'Lead created successfully',
                'lead_id' => $leadId
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create lead: ' . $e->getMessage()
            ];
        }
    }
    
    public function bulkCreateLeads($leads) {
        try {
            $created = 0;
            $errors = [];
            
            $this->db->beginTransaction();
            
            foreach ($leads as $leadData) {
                $result = $this->createLead($leadData);
                if ($result['success']) {
                    $created++;
                } else {
                    $errors[] = "Failed to create lead for {$leadData['company_name']}: " . $result['message'];
                }
            }
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => "Bulk creation completed. {$created} leads created.",
                'created' => $created,
                'errors' => $errors
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return [
                'success' => false,
                'message' => 'Bulk creation failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function importFromCSV($file) {
        try {
            if (!isset($file['csv_file'])) {
                return [
                    'success' => false,
                    'message' => 'No CSV file uploaded'
                ];
            }
            
            $csvFile = $file['csv_file']['tmp_name'];
            $handle = fopen($csvFile, 'r');
            
            if (!$handle) {
                return [
                    'success' => false,
                    'message' => 'Failed to open CSV file'
                ];
            }
            
            // Get header row
            $headers = fgetcsv($handle);
            $expectedHeaders = ['company_name', 'contact_email', 'contact_phone', 'website', 'exhibition_id'];
            
            // Validate headers
            $missingHeaders = array_diff($expectedHeaders, $headers);
            if (!empty($missingHeaders)) {
                return [
                    'success' => false,
                    'message' => 'CSV missing required columns: ' . implode(', ', $missingHeaders)
                ];
            }
            
            $leads = [];
            $rowNumber = 2; // Start after header
            
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) >= 5) {
                    $leadData = [
                        'exhibition_id' => $data[4],
                        'company_name' => $data[0],
                        'contact_email' => $data[1],
                        'contact_phone' => $data[2],
                        'website' => $data[3],
                        'stand_number' => $data[5] ?? ''
                    ];
                    $leads[] = $leadData;
                }
            }
            
            fclose($handle);
            
            if (empty($leads)) {
                return [
                    'success' => false,
                    'message' => 'No valid data found in CSV file'
                ];
            }
            
            // Bulk create leads
            $result = $this->bulkCreateLeads($leads);
            $result['rows_processed'] = $rowNumber - 2;
            
            return $result;
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'CSV import failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function updateLead($id, $leadData) {
        try {
            $stmt = $this->db->prepare("
                UPDATE exhibition_stands 
                SET company_name = ?, contact_email = ?, contact_phone = ?, 
                    website = ?, notes = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $leadData['company_name'],
                $leadData['contact_email'] ?? '',
                $leadData['contact_phone'] ?? '',
                $leadData['website'] ?? '',
                $leadData['notes'] ?? '',
                $id
            ]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Lead updated successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'No changes made to lead'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update lead: ' . $e->getMessage()
            ];
        }
    }
    
    public function updateLeadStatus($id, $status, $notes = '') {
        try {
            $validStatuses = ['uncontacted', 'contacted', 'responded', 'brief_sent', 'won', 'lost', 'not_interested'];
            
            if (!in_array($status, $validStatuses)) {
                return [
                    'success' => false,
                    'message' => 'Invalid status provided'
                ];
            }
            
            $stmt = $this->db->prepare("
                UPDATE exhibition_stands 
                SET status = ?, notes = CONCAT(IFNULL(notes, ''), '\n', ?), updated_at = NOW()
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $status,
                "Status updated to " . str_replace('_', ' ', $status) . " on " . date('Y-m-d H:i:s') . "\n" . $notes,
                $id
            ]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Lead status updated successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Failed to update lead status'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update lead status: ' . $e->getMessage()
            ];
        }
    }
    
    public function addLeadNote($id, $note) {
        try {
            $stmt = $this->db->prepare("
                UPDATE exhibition_stands 
                SET notes = CONCAT(IFNULL(notes, ''), '\n', ?), updated_at = NOW()
                WHERE id = ?
            ");
            
            $formattedNote = date('Y-m-d H:i:s') . " - " . $note;
            $result = $stmt->execute([$formattedNote, $id]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Note added successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Failed to add note'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to add note: ' . $e->getMessage()
            ];
        }
    }
    
    public function assignLead($id, $assignedTo) {
        try {
            $stmt = $this->db->prepare("
                UPDATE exhibition_stands 
                SET assigned_to = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $result = $stmt->execute([$assignedTo, $id]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Lead assigned successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Failed to assign lead'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to assign lead: ' . $e->getMessage()
            ];
        }
    }
    
    public function deleteLead($id) {
        try {
            // Check if lead has associated emails
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM email_logs WHERE stand_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                return [
                    'success' => false,
                    'message' => 'Cannot delete lead with associated email history'
                ];
            }
            
            $stmt = $this->db->prepare("DELETE FROM exhibition_stands WHERE id = ?");
            $stmt->execute([$id]);
            
            return [
                'success' => true,
                'message' => 'Lead deleted successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to delete lead: ' . $e->getMessage()
            ];
        }
    }
    
    public function getReviewQueue($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT hrq.*, es.company_name, es.stand_number, e.name as exhibition_name
                FROM human_review_queue hrq
                LEFT JOIN exhibition_stands es ON hrq.stand_id = es.id
                LEFT JOIN exhibitions e ON es.exhibition_id = e.id
                WHERE hrq.status = 'pending'
                ORDER BY hrq.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'items' => $items
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch review queue: ' . $e->getMessage()
            ];
        }
    }
    
    public function getLeadStatistics($exhibitionId = null) {
        try {
            $query = "
                SELECT 
                    COUNT(*) as total_leads,
                    SUM(CASE WHEN status = 'uncontacted' THEN 1 ELSE 0 END) as uncontacted,
                    SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted,
                    SUM(CASE WHEN status = 'responded' THEN 1 ELSE 0 END) as responded,
                    SUM(CASE WHEN status = 'brief_sent' THEN 1 ELSE 0 END) as brief_sent,
                    SUM(CASE WHEN status = 'won' THEN 1 ELSE 0 END) as won,
                    SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
                    SUM(CASE WHEN status = 'not_interested' THEN 1 ELSE 0 END) as not_interested,
                    SUM(CASE WHEN contact_email IS NOT NULL AND contact_email != '' THEN 1 ELSE 0 END) as with_email,
                    SUM(CASE WHEN contact_phone IS NOT NULL AND contact_phone != '' THEN 1 ELSE 0 END) as with_phone
                FROM exhibition_stands
            ";
            
            $params = [];
            
            if ($exhibitionId) {
                $query .= " WHERE exhibition_id = ?";
                $params[] = $exhibitionId;
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Calculate conversion rates
            $totalContacted = $stats['contacted'] + $stats['responded'] + $stats['brief_sent'] + $stats['won'] + $stats['lost'];
            $stats['contact_rate'] = $stats['total_leads'] > 0 ? round(($totalContacted / $stats['total_leads']) * 100, 2) : 0;
            $stats['win_rate'] = $totalContacted > 0 ? round(($stats['won'] / $totalContacted) * 100, 2) : 0;
            
            return [
                'success' => true,
                'statistics' => $stats
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch lead statistics: ' . $e->getMessage()
            ];
        }
    }
    
    public function getRecentActivity($limit = 20) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    es.company_name,
                    es.status,
                    es.updated_at,
                    e.name as exhibition_name,
                    'status_update' as activity_type
                FROM exhibition_stands es
                LEFT JOIN exhibitions e ON es.exhibition_id = e.id
                ORDER BY es.updated_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'activities' => $activities
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch recent activity: ' . $e->getMessage()
            ];
        }
    }
}
?>
