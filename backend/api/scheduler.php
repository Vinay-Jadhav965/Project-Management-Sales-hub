<?php
// Scheduler API endpoints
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
require_once '../src/Scheduler.php';

$auth = new WEMakeStudio\Auth($db);
$scheduler = new WEMakeStudio\Scheduler($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'POST':
        switch ($action) {
            case 'run-tasks':
                // This endpoint should be secured for cron jobs or admin access
                $user = $auth->requireRole('admin');
                $result = $scheduler->runScheduledTasks();
                echo json_encode($result);
                break;
                
            case 'schedule-campaign':
                $user = $auth->requireRole('staff');
                $input = json_decode(file_get_contents('php://input'), true);
                $input['created_by'] = $user['id'];
                $result = $scheduler->scheduleCampaign($input['campaign_id'], $input);
                echo json_encode($result);
                break;
                
            case 'create-automatic':
                $user = $auth->requireRole('admin');
                $result = $scheduler->createAutomaticCampaigns();
                echo json_encode($result);
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Action not found']);
        }
        break;
        
    case 'GET':
        switch ($action) {
            case 'scheduled-campaigns':
                $user = $auth->requireRole('staff');
                $result = $scheduler->getScheduledCampaigns();
                echo json_encode($result);
                break;
                
            case 'upcoming-reminders':
                $user = $auth->requireAuth();
                $result = $scheduler->getUpcomingReminders();
                echo json_encode($result);
                break;
                
            case 'status':
                // Simple health check endpoint
                echo json_encode([
                    'success' => true,
                    'message' => 'Scheduler is running',
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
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
