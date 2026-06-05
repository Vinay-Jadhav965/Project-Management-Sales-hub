<?php
// Contact extraction API endpoints
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';
require_once '../src/Auth.php';
require_once '../src/ContactExtractor.php';

$auth = new WEMakeStudio\Auth($db);
$contactExtractor = new WEMakeStudio\ContactExtractor($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'POST':
        switch ($action) {
            case 'extract':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $contactExtractor->extractContactsFromWebsite(
                    $input['website_url'], 
                    $input['company_name'] ?? ''
                );
                echo json_encode($result);
                break;
                
            case 'extract-multiple':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $contactExtractor->extractFromMultipleSources(
                    $input['website_url'], 
                    $input['company_name'] ?? '',
                    $input['additional_sources'] ?? []
                );
                echo json_encode($result);
                break;
                
            case 'update-stand':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $contactExtractor->updateStandContacts(
                    $input['stand_id'],
                    $input['contact_data']
                );
                echo json_encode($result);
                break;
                
            case 'bulk-extract':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $contactExtractor->bulkExtractFromExhibition(
                    $input['exhibition_id']
                );
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'GET':
        switch ($action) {
            case 'stand-contacts':
                $user = $auth->requireAuth();
                $standId = $_GET['stand_id'] ?? 0;
                $result = $contactExtractor->getStandContacts($standId);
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
