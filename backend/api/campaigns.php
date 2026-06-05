<?php
// Campaign management API endpoints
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
require_once '../src/CampaignManager.php';

$auth = new WEMakeStudio\Auth($db);
$campaignManager = new WEMakeStudio\CampaignManager($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        switch ($action) {
            case 'list':
                $user = $auth->requireAuth();
                $exhibitionId = $_GET['exhibition_id'] ?? null;
                $status = $_GET['status'] ?? null;
                $result = $campaignManager->getCampaigns($exhibitionId, $status);
                echo json_encode($result);
                break;
                
            case 'view':
                $user = $auth->requireAuth();
                $id = $_GET['id'] ?? 0;
                $result = $campaignManager->getCampaign($id);
                echo json_encode($result);
                break;
                
            case 'templates':
                $user = $auth->requireAuth();
                echo json_encode([
                    'success' => true,
                    'templates' => $campaignManager->getCampaignTemplates()
                ]);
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
                $input['created_by'] = $user['id'];
                $result = $campaignManager->createCampaign($input);
                echo json_encode($result);
                break;
                
            case 'execute':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $campaignManager->executeCampaign($input['campaign_id'], $input['options'] ?? []);
                echo json_encode($result);
                break;
                
            case 'schedule':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $input['created_by'] = $user['id'];
                $result = $campaignManager->scheduleCampaign($input['campaign_id'], $input);
                echo json_encode($result);
                break;
                
            case 'process-responses':
                $user = $auth->requireRole('staff');
                $result = $campaignManager->processEmailResponses();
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
                $result = $campaignManager->updateCampaign($id, $input);
                echo json_encode($result);
                break;
                
            case 'toggle-status':
                $user = $auth->requireRole('staff');
                $id = $_GET['id'] ?? 0;
                $result = $campaignManager->toggleCampaignStatus($id);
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
                $result = $campaignManager->deleteCampaign($id);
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
