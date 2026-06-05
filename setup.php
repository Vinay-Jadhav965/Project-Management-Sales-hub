<?php
// Setup script for WEMakeStudio Exhibition Platform
// This script handles initial installation and configuration

error_reporting(E_ALL);
ini_set('display_errors', 1);

class SetupManager {
    private $db;
    private $errors = [];
    private $success = [];

    public function __construct() {
        $this->checkRequirements();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleSetup();
        }
    }

    private function checkRequirements() {
        // Check PHP version
        if (version_compare(PHP_VERSION, '8.0.0', '<')) {
            $this->errors[] = 'PHP 8.0 or higher is required. Current version: ' . PHP_VERSION;
        }

        // Check required extensions
        $requiredExtensions = ['mysqli', 'curl', 'json', 'gd', 'mbstring'];
        foreach ($requiredExtensions as $ext) {
            if (!extension_loaded($ext)) {
                $this->errors[] = "Required PHP extension '{$ext}' is not loaded.";
            }
        }

        // Check if composer dependencies are installed
        if (!file_exists('vendor/autoload.php')) {
            $this->errors[] = 'Composer dependencies are not installed. Please run "composer install".';
        }

        // Check write permissions
        $directories = ['assets/floorplans', 'assets/uploads', 'logs'];
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0755, true)) {
                    $this->errors[] = "Cannot create directory: {$dir}";
                }
            }
            if (!is_writable($dir)) {
                $this->errors[] = "Directory is not writable: {$dir}";
            }
        }
    }

    private function handleSetup() {
        $dbHost = $_POST['db_host'] ?? 'localhost';
        $dbName = $_POST['db_name'] ?? 'wemakestudio_exhibitions';
        $dbUser = $_POST['db_user'] ?? 'root';
        $dbPass = $_POST['db_password'] ?? '';
        $adminEmail = $_POST['admin_email'] ?? 'admin@wemakestudio.com';
        $adminPassword = $_POST['admin_password'] ?? '';

        try {
            // Test database connection
            $this->testDatabaseConnection($dbHost, $dbName, $dbUser, $dbPass);
            
            // Import database schema
            $this->importDatabaseSchema($dbHost, $dbName, $dbUser, $dbPass);
            
            // Update configuration files
            $this->updateDatabaseConfig($dbHost, $dbName, $dbUser, $dbPass);
            
            // Create admin user
            $this->createAdminUser($adminEmail, $adminPassword);
            
            // Create .htaccess for security
            $this->createHtaccessFiles();
            
            $this->success[] = 'Setup completed successfully! You can now login to the platform.';
            
        } catch (Exception $e) {
            $this->errors[] = 'Setup failed: ' . $e->getMessage();
        }
    }

    private function testDatabaseConnection($host, $name, $user, $pass) {
        try {
            $dsn = "mysql:host={$host};dbname={$name}";
            $pdo = new PDO($dsn, $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->db = $pdo;
        } catch (PDOException $e) {
            throw new Exception('Database connection failed: ' . $e->getMessage());
        }
    }

    private function importDatabaseSchema($host, $name, $user, $pass) {
        $schemaFile = 'database/schema.sql';
        if (!file_exists($schemaFile)) {
            throw new Exception('Database schema file not found: ' . $schemaFile);
        }

        $sql = file_get_contents($schemaFile);
        
        // Split SQL statements
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                try {
                    $this->db->exec($statement);
                } catch (PDOException $e) {
                    throw new Exception('SQL Error: ' . $e->getMessage() . ' in statement: ' . $statement);
                }
            }
        }
    }

    private function updateDatabaseConfig($host, $name, $user, $pass) {
        $configFile = 'config/database.php';
        $configContent = file_get_contents($configFile);
        
        // Update database credentials
        $configContent = str_replace(
            "private \$host = 'localhost';",
            "private \$host = '{$host}';",
            $configContent
        );
        $configContent = str_replace(
            "private \$db_name = 'wemakestudio_exhibitions';",
            "private \$db_name = '{$name}';",
            $configContent
        );
        $configContent = str_replace(
            "private \$username = 'root';",
            "private \$username = '{$user}';",
            $configContent
        );
        $configContent = str_replace(
            "private \$password = '';",
            "private \$password = '{$pass}';",
            $configContent
        );
        
        if (file_put_contents($configFile, $configContent) === false) {
            throw new Exception('Failed to update database configuration');
        }
    }

    private function createAdminUser($email, $password) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("
            UPDATE users 
            SET email = ?, password_hash = ?, full_name = 'System Administrator'
            WHERE username = 'admin'
        ");
        
        if (!$stmt->execute([$email, $passwordHash])) {
            throw new Exception('Failed to create admin user');
        }
    }

    private function createHtaccessFiles() {
        // Root .htaccess
        $rootHtaccess = "
# WEMakeStudio Exhibition Platform
# Security headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection '1; mode=block'
    Header always set Referrer-Policy 'strict-origin-when-cross-origin'
</IfModule>

# URL rewriting
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php [QSA,L]
</IfModule>

# Protect sensitive files
<FilesMatch '\.(sql|log|ini|conf)$'>
    Order allow,deny
    Deny from all
</FilesMatch>

# Disable directory listing
Options -Indexes
";

        file_put_contents('.htaccess', $rootHtaccess);

        // Backend .htaccess
        $backendHtaccess = "
# Protect backend API
<IfModule mod_headers.c>
    Header set Access-Control-Allow-Origin '*'
    Header set Access-Control-Allow-Methods 'GET, POST, PUT, DELETE, OPTIONS'
    Header set Access-Control-Allow-Headers 'Content-Type, Authorization'
</IfModule>

# Handle preflight requests
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_METHOD} OPTIONS
    RewriteRule ^(.*)$ $1 [R=200,L]
</IfModule>
";

        if (!file_exists('backend/.htaccess')) {
            file_put_contents('backend/.htaccess', $backendHtaccess);
        }

        // Config directory .htaccess
        $configHtaccess = "
# Deny access to configuration files
Order allow,deny
Deny from all
";

        if (!file_exists('config/.htaccess')) {
            file_put_contents('config/.htaccess', $configHtaccess);
        }
    }

    public function render() {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>WEMakeStudio - Setup</title>
            <script src="https://cdn.tailwindcss.com"></script>
            <script src="https://unpkg.com/lucide@latest"></script>
            <style>
                .glass-effect {
                    background: rgba(255, 255, 255, 0.95);
                    backdrop-filter: blur(10px);
                    border: 1px solid rgba(255, 255, 255, 0.18);
                }
            </style>
        </head>
        <body class="bg-gradient-to-br from-blue-50 via-white to-purple-50 min-h-screen">
            <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl w-full space-y-8">
                    <div class="text-center">
                        <div class="mx-auto flex items-center justify-center">
                            <i data-lucide="building" class="w-12 h-12 text-blue-600"></i>
                        </div>
                        <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                            WEMakeStudio Setup
                        </h2>
                        <p class="mt-2 text-gray-600">
                            Configure your exhibition management platform
                        </p>
                    </div>

                    <?php if (!empty($this->errors)): ?>
                        <div class="glass-effect p-6 rounded-xl shadow-lg border-l-4 border-red-500">
                            <h3 class="text-lg font-semibold text-red-800 mb-3">Setup Errors</h3>
                            <ul class="space-y-2">
                                <?php foreach ($this->errors as $error): ?>
                                    <li class="flex items-start text-red-700">
                                        <i data-lucide="alert-circle" class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0"></i>
                                        <span><?php echo htmlspecialchars($error); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($this->success)): ?>
                        <div class="glass-effect p-6 rounded-xl shadow-lg border-l-4 border-green-500">
                            <h3 class="text-lg font-semibold text-green-800 mb-3">Setup Complete!</h3>
                            <div class="space-y-2 text-green-700">
                                <?php foreach ($this->success as $message): ?>
                                    <p class="flex items-start">
                                        <i data-lucide="check-circle" class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0"></i>
                                        <span><?php echo htmlspecialchars($message); ?></span>
                                    </p>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-6">
                                <a href="frontend/index.html" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                                    <i data-lucide="log-in" class="w-4 h-4 mr-2"></i>
                                    Go to Login
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($this->success) && empty($this->errors)): ?>
                        <div class="glass-effect p-8 rounded-xl shadow-lg">
                            <form method="POST" class="space-y-6">
                                <div class="grid grid-cols-2 gap-6">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Database Configuration</h3>
                                        <div class="space-y-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Host</label>
                                                <input type="text" name="db_host" value="localhost" required
                                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Database Name</label>
                                                <input type="text" name="db_name" value="wemakestudio_exhibitions" required
                                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Username</label>
                                                <input type="text" name="db_user" value="root" required
                                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Password</label>
                                                <input type="password" name="db_password"
                                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Admin Account</h3>
                                        <div class="space-y-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Email</label>
                                                <input type="email" name="admin_email" value="admin@wemakestudio.com" required
                                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700">Password</label>
                                                <input type="password" name="admin_password" required minlength="8"
                                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            </div>
                                            <div class="text-sm text-gray-600">
                                                <p class="font-medium">Default credentials:</p>
                                                <p>Username: admin</p>
                                                <p>Password: (as set above)</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-6">
                                    <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                                        <i data-lucide="settings" class="w-5 h-5 mr-2"></i>
                                        Complete Setup
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <script>
                lucide.createIcons();
            </script>
        </body>
        </html>
        <?php
    }
}

// Run setup
$setup = new SetupManager();
$setup->render();
?>
