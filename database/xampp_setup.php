<?php
/**
 * Quick XAMPP Database Setup Script
 * Run this script to automatically set up the database for XAMPP
 */

echo "<h2>WEMakeStudio XAMPP Database Setup</h2>";

// XAMPP MySQL default settings
$host = 'localhost';
$username = 'root';
$password = ''; // XAMPP default is empty
$database = 'wemakestudio_exhibitions';

try {
    // Connect to MySQL without database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Connected to MySQL server</p>";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p style='color: green;'>✓ Database '$database' created/verified</p>";
    
    // Connect to the database
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Import schema
    $schemaFile = __DIR__ . '/schema.sql';
    if (file_exists($schemaFile)) {
        $schemaSQL = file_get_contents($schemaFile);
        $pdo->exec($schemaSQL);
        echo "<p style='color: green;'>✓ Database schema imported successfully</p>";
    } else {
        throw new Exception("Schema file not found: $schemaFile");
    }
    
    // Import updates
    $updatesFile = __DIR__ . '/updates.sql';
    if (file_exists($updatesFile)) {
        $updatesSQL = file_get_contents($updatesFile);
        $pdo->exec($updatesSQL);
        echo "<p style='color: green;'>✓ Database updates imported successfully</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Updates file not found (optional)</p>";
    }
    
    // Verify tables were created
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Created Tables:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li style='color: green;'>✓ $table</li>";
    }
    echo "</ul>";
    
    // Verify admin user exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin'");
    $stmt->execute();
    $adminUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($adminUser) {
        echo "<h3>Default Admin User:</h3>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><strong>Email:</strong> " . htmlspecialchars($adminUser['email']) . "</p>";
        echo "<p style='color: red; font-weight: bold;'>⚠ IMPORTANT: Change default password after first login!</p>";
    }
    
    echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 5px; margin-top: 20px;'>";
    echo "<h3 style='color: green;'>✅ Setup Complete!</h3>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li><a href='../frontend/index.html' style='color: blue; text-decoration: underline;'>Go to Application</a></li>";
    echo "<li>Login with: admin / admin123</li>";
    echo "<li>Change your default password</li>";
    echo "<li>Configure your AI and email settings</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='background: #ffe8e8; padding: 20px; border-radius: 5px;'>";
    echo "<h3 style='color: red;'>❌ Database Setup Failed</h3>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<h4>Troubleshooting:</h4>";
    echo "<ul>";
    echo "<li>Make sure XAMPP MySQL service is running</li>";
    echo "<li>Check that MySQL port 3306 is not blocked</li>";
    echo "<li>Verify XAMPP installation is working</li>";
    echo "<li>Try accessing phpMyAdmin: <a href='http://localhost/phpmyadmin'>http://localhost/phpmyadmin</a></li>";
    echo "</ul>";
    echo "</div>";
} catch (Exception $e) {
    echo "<div style='background: #ffe8e8; padding: 20px; border-radius: 5px;'>";
    echo "<h3 style='color: red;'>❌ Setup Error</h3>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>
