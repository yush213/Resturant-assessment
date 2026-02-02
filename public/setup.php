<?php
/**
 * Setup Verification Script
 * Checks if the system is properly configured
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'System Setup Check';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .check { padding: 10px; margin: 10px 0; border-radius: 4px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        h1 { color: #333; }
        h2 { color: #666; margin-top: 30px; }
    </style>
</head>
<body>
    <h1>Restaurant System - Setup Verification</h1>
    
    <?php
    $all_ok = true;
    
    // Check PHP version
    echo "<h2>PHP Version</h2>";
    if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
        echo "<div class='check success'>✓ PHP Version: " . PHP_VERSION . " (OK)</div>";
    } else {
        echo "<div class='check error'>✗ PHP Version: " . PHP_VERSION . " (Requires 7.4+)</div>";
        $all_ok = false;
    }
    
    // Check database connection
    echo "<h2>Database Connection</h2>";
    try {
        $pdo = getDBConnection();
        echo "<div class='check success'>✓ Database connection successful</div>";
        
        // Check tables
        echo "<h2>Database Tables</h2>";
        $required_tables = ['users', 'menu_items', 'orders', 'order_items'];
        foreach ($required_tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                echo "<div class='check success'>✓ Table '$table' exists</div>";
            } else {
                echo "<div class='check error'>✗ Table '$table' is missing</div>";
                $all_ok = false;
            }
        }
        
        // Check sample data
        echo "<h2>Sample Data</h2>";
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $user_count = $stmt->fetch()['count'];
        if ($user_count > 0) {
            echo "<div class='check success'>✓ Users table has $user_count record(s)</div>";
        } else {
            echo "<div class='check warning'>⚠ Users table is empty - you may need to import database.sql</div>";
        }
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM menu_items");
        $menu_count = $stmt->fetch()['count'];
        if ($menu_count > 0) {
            echo "<div class='check success'>✓ Menu items table has $menu_count record(s)</div>";
        } else {
            echo "<div class='check warning'>⚠ Menu items table is empty - you may need to import database.sql</div>";
        }
        
    } catch (PDOException $e) {
        echo "<div class='check error'>✗ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</div>";
        echo "<div class='check warning'>Please check your database configuration in config/db.php</div>";
        $all_ok = false;
    }
    
    // Check file permissions
    echo "<h2>File Permissions</h2>";
    $writable_dirs = [];
    foreach ($writable_dirs as $dir) {
        if (is_writable($dir)) {
            echo "<div class='check success'>✓ Directory '$dir' is writable</div>";
        } else {
            echo "<div class='check warning'>⚠ Directory '$dir' is not writable</div>";
        }
    }
    
    // Final status
    echo "<h2>Setup Status</h2>";
    if ($all_ok) {
        echo "<div class='check success'><strong>✓ System is ready to use!</strong></div>";
        echo "<p><a href='index.php'>Go to Home Page</a> | <a href='login.php'>Login</a></p>";
    } else {
        echo "<div class='check error'><strong>✗ Please fix the errors above before using the system.</strong></div>";
        echo "<p>Make sure you have:</p>";
        echo "<ul>";
        echo "<li>Imported the database.sql file into your MySQL database</li>";
        echo "<li>Updated config/db.php with correct database credentials</li>";
        echo "<li>PHP 7.4 or higher installed</li>";
        echo "</ul>";
    }
    ?>
    
    <hr>
    <p><small>You can delete this file (setup.php) after verification for security.</small></p>
</body>
</html>
