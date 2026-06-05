<?php
// Authentication API endpoints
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
            case 'login':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->login($input['username'], $input['password']);
                echo json_encode($result);
                break;
                
            case 'register':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->register($input);
                echo json_encode($result);
                break;
                
            case 'verify':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->verifyToken($input['token']);
                echo json_encode($result);
                break;
                
            case 'update-password':
                $user = $auth->requireAuth();
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->updatePassword($user['id'], $input['current_password'], $input['new_password']);
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'GET':
        switch ($action) {
            case 'users':
                $user = $auth->requireRole('manager');
                $role = $_GET['role'] ?? null;
                $result = $auth->getUsers($role);
                echo json_encode($result);
                break;
                
            case 'me':
                $user = $auth->requireAuth();
                echo json_encode(['success' => true, 'user' => $user]);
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
