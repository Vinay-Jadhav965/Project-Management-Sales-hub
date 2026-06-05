<?php
// Exhibition management API endpoints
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
require_once '../src/ExhibitionManager.php';

$auth = new WEMakeStudio\Auth($db);
$exhibitionManager = new WEMakeStudio\ExhibitionManager($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        switch ($action) {
            case 'list':
                $user = $auth->requireAuth();
                $status = $_GET['status'] ?? null;
                $limit = $_GET['limit'] ?? null;
                $offset = $_GET['offset'] ?? 0;
                $result = $exhibitionManager->getExhibitions($status, $limit, $offset);
                echo json_encode($result);
                break;
                
            case 'view':
                $user = $auth->requireAuth();
                $id = $_GET['id'] ?? 0;
                $result = $exhibitionManager->getExhibition($id);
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
                $input['created_by'] = $user['id'];
                $result = $exhibitionManager->createExhibition($input);
                echo json_encode($result);
                break;
                
            case 'upload-floorplan':
                $user = $auth->requireRole('staff');
                $exhibitionId = $_POST['exhibition_id'] ?? 0;
                
                if (!isset($_FILES['floorplan'])) {
                    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
                    break;
                }
                
                $fileData = [
                    'name' => $_FILES['floorplan']['name'],
                    'type' => $_FILES['floorplan']['type'],
                    'size' => $_FILES['floorplan']['size'],
                    'tmp_name' => $_FILES['floorplan']['tmp_name']
                ];
                
                $result = $exhibitionManager->uploadFloorplan($exhibitionId, $fileData);
                echo json_encode($result);
                break;
                
            case 'process-floorplan':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $exhibitionManager->processFloorplan($input['exhibition_id']);
                echo json_encode($result);
                break;
                
            case 'create-stand':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $exhibitionManager->createStand($input['exhibition_id'], $input);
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
                $result = $exhibitionManager->updateExhibition($id, $input);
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
                $result = $exhibitionManager->deleteExhibition($id);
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
