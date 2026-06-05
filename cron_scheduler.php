#!/usr/bin/env php
<?php
/**
 * WEMakeStudio Exhibition Platform - Cron Scheduler
 * 
 * This script should be run via cron job every 5-15 minutes
 * Add to crontab: */5 * * * * /usr/bin/php /path/to/cron_scheduler.php
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/scheduler.log');

// Ensure we're running from command line
if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.\n");
}

// Log function
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    echo "[{$timestamp}] {$message}\n";
    error_log("[{$timestamp}] {$message}");
}

try {
    logMessage("Starting WEMakeStudio scheduler...");
    
    // Change to project directory
    $projectDir = __DIR__;
    chdir($projectDir);
    
    // Check if required files exist
    if (!file_exists('config/database.php')) {
        throw new Exception('Database configuration file not found');
    }
    
    // Include required files
    require_once 'config/database.php';
    require_once 'src/Scheduler.php';
    
    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('Failed to connect to database');
    }
    
    logMessage("Database connection established");
    
    // Initialize scheduler
    $scheduler = new WEMakeStudio\Scheduler($db);
    
    // Run scheduled tasks
    $result = $scheduler->runScheduledTasks();
    
    if ($result['success']) {
        $results = $result['results'];
        logMessage("Scheduler completed successfully:");
        logMessage("  - Campaigns executed: {$results['campaigns_executed']}");
        logMessage("  - Responses processed: {$results['responses_processed']}");
        logMessage("  - Reminders sent: {$results['reminders_sent']}");
        
        if (!empty($results['errors'])) {
            logMessage("Errors encountered:");
            foreach ($results['errors'] as $error) {
                logMessage("  - {$error}");
            }
        }
        
        // Send email notification if there are critical errors
        if (count($results['errors']) > 5) {
            sendErrorNotification($results['errors']);
        }
        
    } else {
        throw new Exception('Scheduler failed: ' . implode(', ', $result['results']['errors']));
    }
    
    logMessage("Scheduler completed successfully");
    
} catch (Exception $e) {
    logMessage("CRITICAL ERROR: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    
    // Send critical error notification
    sendCriticalErrorNotification($e->getMessage());
    
    exit(1);
}

function sendErrorNotification($errors) {
    // Send email notification about errors
    $to = 'admin@wemakestudio.com'; // Configure this
    $subject = 'WEMakeStudio Scheduler - Errors Detected';
    $message = "The scheduler encountered " . count($errors) . " errors during execution:\n\n";
    $message .= implode("\n", $errors);
    $message .= "\n\nPlease check the logs for more details.";
    
    $headers = 'From: scheduler@wemakestudio.com' . "\r\n" .
               'X-Mailer: PHP/' . phpversion();
    
    @mail($to, $subject, $message, $headers);
}

function sendCriticalErrorNotification($error) {
    // Send email notification about critical errors
    $to = 'admin@wemakestudio.com'; // Configure this
    $subject = 'WEMakeStudio Scheduler - CRITICAL ERROR';
    $message = "A critical error occurred in the scheduler:\n\n";
    $message .= $error;
    $message .= "\n\nPlease investigate immediately.";
    
    $headers = 'From: scheduler@wemakestudio.com' . "\r\n" .
               'X-Priority: 1 (Highest)' . "\r\n" .
               'X-Mailer: PHP/' . phpversion();
    
    @mail($to, $subject, $message, $headers);
}

// Performance monitoring
$endTime = microtime(true);
$executionTime = round(($endTime - $_SERVER['REQUEST_TIME_FLOAT']) * 1000, 2);
logMessage("Execution time: {$executionTime}ms");
logMessage("Memory usage: " . round(memory_get_peak_usage(true) / 1024 / 1024, 2) . "MB");

?>
