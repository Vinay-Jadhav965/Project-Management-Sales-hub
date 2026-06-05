<?php
// Password reset API endpoints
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

$auth = new WEMakeStudio\Auth($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'POST':
        switch ($action) {
            case 'request-reset':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->requestPasswordReset($input['email']);
                echo json_encode($result);
                break;
                
            case 'reset-password':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->resetPassword($input['token'], $input['new_password']);
                echo json_encode($result);
                break;
                
            case 'admin-reset':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->adminPasswordReset($input['user_id'], $input['new_password']);
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'GET':
        switch ($action) {
            case 'verify-token':
                $token = $_GET['token'] ?? '';
                $result = $auth->verifyResetToken($token);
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
