<?php
// Admin panel API endpoints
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
require_once '../src/AdminManager.php';

$auth = new WEMakeStudio\Auth($db);
$adminManager = new WEMakeStudio\AdminManager($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// All admin endpoints require admin role
$user = $auth->requireRole('admin');

switch ($method) {
    case 'GET':
        switch ($action) {
            case 'settings':
                $result = $adminManager->getSystemSettings();
                echo json_encode($result);
                break;
                
            case 'statistics':
                $result = $adminManager->getSystemStatistics();
                echo json_encode($result);
                break;
                
            case 'activity-log':
                $limit = $_GET['limit'] ?? 50;
                $offset = $_GET['offset'] ?? 0;
                $result = $adminManager->getActivityLog($limit, $offset);
                echo json_encode($result);
                break;
                
            case 'health':
                $result = $adminManager->getSystemHealth();
                echo json_encode($result);
                break;
                
            case 'backups':
                $result = $adminManager->getBackupList();
                echo json_encode($result);
                break;
                
            case 'users':
                $result = $auth->getUsers();
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'POST':
        switch ($action) {
            case 'update-settings':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $adminManager->updateSystemSettings($input['settings'], $user['id']);
                echo json_encode($result);
                break;
                
            case 'backup':
                $result = $adminManager->backupDatabase();
                echo json_encode($result);
                break;
                
            case 'create-user':
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->register($input);
                echo json_encode($result);
                break;
                
            case 'run-scheduler':
                // Manual trigger for scheduler
                $scheduler = new WEMakeStudio\Scheduler($db);
                $result = $scheduler->runScheduledTasks();
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'PUT':
        switch ($action) {
            case 'update-user':
                $id = $_GET['id'] ?? 0;
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $auth->updateUser($id, $input);
                echo json_encode($result);
                break;
                
            case 'toggle-user':
                $id = $_GET['id'] ?? 0;
                $result = $auth->toggleUserStatus($id);
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'DELETE':
        switch ($action) {
            case 'delete-user':
                $id = $_GET['id'] ?? 0;
                $result = $auth->deleteUser($id);
                echo json_encode($result);
                break;
                
            case 'delete-backup':
                $filename = $_GET['filename'] ?? '';
                $backupDir = __DIR__ . '/../../backups';
                $backupPath = $backupDir . '/' . $filename;
                
                if (file_exists($backupPath) && strpos($filename, 'backup_') === 0 && strpos($filename, '.sql') !== false) {
                    if (unlink($backupPath)) {
                        echo json_encode(['success' => true, 'message' => 'Backup deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete backup']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid backup file']);
                }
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
