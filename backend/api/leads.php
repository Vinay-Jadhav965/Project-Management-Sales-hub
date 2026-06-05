<?php
// Lead management API endpoints
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';
require_once '../src/Auth.php';
require_once '../src/LeadManager.php';

$auth = new WEMakeStudio\Auth($db);
$leadManager = new WEMakeStudio\LeadManager($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        switch ($action) {
            case 'list':
                $user = $auth->requireAuth();
                $exhibitionId = $_GET['exhibition_id'] ?? null;
                $status = $_GET['status'] ?? null;
                $search = $_GET['search'] ?? null;
                $limit = $_GET['limit'] ?? null;
                $offset = $_GET['offset'] ?? 0;
                $result = $leadManager->getLeads($exhibitionId, $status, $search, $limit, $offset);
                echo json_encode($result);
                break;
                
            case 'view':
                $user = $auth->requireAuth();
                $id = $_GET['id'] ?? 0;
                $result = $leadManager->getLead($id);
                echo json_encode($result);
                break;
                
            case 'review-queue':
                $user = $auth->requireAuth();
                $limit = $_GET['limit'] ?? 10;
                $result = $leadManager->getReviewQueue($limit);
                echo json_encode($result);
                break;
                
            case 'statistics':
                $user = $auth->requireAuth();
                $exhibitionId = $_GET['exhibition_id'] ?? null;
                $result = $leadManager->getLeadStatistics($exhibitionId);
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'POST':
        switch ($action) {
            case 'create':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $leadManager->createLead($input);
                echo json_encode($result);
                break;
                
            case 'bulk-create':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $leadManager->bulkCreateLeads($input['leads']);
                echo json_encode($result);
                break;
                
            case 'import-csv':
                $user = $auth->requireRole('staff');
                $result = $leadManager->importFromCSV($_FILES);
                echo json_encode($result);
                break;
                
            case 'update-status':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $leadManager->updateLeadStatus($input['lead_id'], $input['status'], $input['notes'] ?? '');
                echo json_encode($result);
                break;
                
            case 'add-note':
                $user = $auth->requireAuth();
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $leadManager->addLeadNote($input['lead_id'], $input['note']);
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'PUT':
        switch ($action) {
            case 'update':
                $user = $auth->requireRole('staff');
                $id = $_GET['id'] ?? 0;
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $leadManager->updateLead($id, $input);
                echo json_encode($result);
                break;
                
            case 'assign':
                $user = $auth->requireRole('manager');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $leadManager->assignLead($input['lead_id'], $input['assigned_to']);
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'DELETE':
        switch ($action) {
            case 'delete':
                $user = $auth->requireRole('manager');
                $id = $_GET['id'] ?? 0;
                $result = $leadManager->deleteLead($id);
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
