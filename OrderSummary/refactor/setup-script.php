<?php
// /setup.php
// Setup and installation verification script
// Run this from command line: php setup.php

echo "====================================\n";
echo "Order System Setup Verification\n";
echo "====================================\n\n";

$errors = [];
$warnings = [];
$success = [];

// Check PHP version
echo "Checking PHP version... ";
if (version_compare(PHP_VERSION, '7.0.0', '>=')) {
    echo "✓ (PHP " . PHP_VERSION . ")\n";
    $success[] = "PHP version is compatible";
} else {
    echo "✗\n";
    $errors[] = "PHP version 7.0 or higher is required. You have: " . PHP_VERSION;
}

// Check required extensions
$requiredExtensions = [
    'sqlsrv' => 'SQL Server Driver',
    'curl' => 'CURL',
    'json' => 'JSON',
    'session' => 'Session',
];

echo "\nChecking required extensions:\n";
foreach ($requiredExtensions as $ext => $name) {
    echo "  - $name ($ext)... ";
    if (extension_loaded($ext)) {
        echo "✓\n";
        $success[] = "$name extension is installed";
    } else {
        echo "✗\n";
        $errors[] = "$name extension ($ext) is not installed";
    }
}

// Check directory structure
echo "\nChecking directory structure:\n";
$directories = [
    'config',
    'models', 
    'services',
    'controllers',
    'views',
    'views/components',
    'views/orders',
    'views/orders/partials',
    'public',
    'logs'
];

foreach ($directories as $dir) {
    echo "  - /$dir... ";
    if (is_dir($dir)) {
        echo "✓\n";
        $success[] = "Directory $dir exists";
    } else {
        echo "✗\n";
        // Try to create the directory
        if (mkdir($dir, 0755, true)) {
            echo "    Created directory: $dir\n";
            $success[] = "Created directory $dir";
        } else {
            $errors[] = "Directory $dir does not exist and could not be created";
        }
    }
}

// Check write permissions
echo "\nChecking write permissions:\n";
$writableDirectories = ['logs', 'public'];

foreach ($writableDirectories as $dir) {
    echo "  - /$dir... ";
    if (is_writable($dir)) {
        echo "✓\n";
        $success[] = "Directory $dir is writable";
    } else {
        echo "✗\n";
        $warnings[] = "Directory $dir is not writable. Run: chmod 777 $dir";
    }
}

// Check required files
echo "\nChecking required files:\n";
$requiredFiles = [
    'config/database.php' => 'Database configuration',
    'models/OrderModel.php' => 'Order Model',
    'models/JobModel.php' => 'Job Model',
    'services/M1ApiService.php' => 'API Service',
    'services/OrderService.php' => 'Order Service',
    'controllers/OrderController.php' => 'Order Controller',
    'views/orders/list.php' => 'List View',
    'views/orders/single.php' => 'Single View',
    'public/viewOrderSummary.php' => 'Entry Point',
];

foreach ($requiredFiles as $file => $description) {
    echo "  - $description ($file)... ";
    if (file_exists($file)) {
        echo "✓\n";
        $success[] = "$description file exists";
    } else {
        echo "✗\n";
        $errors[] = "$description file ($file) is missing";
    }
}

// Check database connectivity
echo "\nChecking database connectivity:\n";
if (file_exists('config/database.php')) {
    require_once 'config/database.php';
    
    try {
        echo "  - Primary database... ";
        $conn = Database::getConnection('primary');
        if ($conn) {
            echo "✓\n";
            $success[] = "Primary database connection successful";
        }
    } catch (Exception $e) {
        echo "✗\n";
        $errors[] = "Primary database connection failed: " . $e->getMessage();
    }
    
    try {
        echo "  - Secondary database... ";
        $conn = Database::getConnection('secondary');
        if ($conn) {
            echo "✓\n";
            $success[] = "Secondary database connection successful";
        }
    } catch (Exception $e) {
        echo "✗\n";
        $errors[] = "Secondary database connection failed: " . $e->getMessage();
    }
}

// Check API connectivity
echo "\nChecking API connectivity:\n";
if (file_exists('services/M1ApiService.php')) {
    require_once 'services/M1ApiService.php';
    
    try {
        echo "  - M1 API... ";
        $api = new M1ApiService();
        // Test with a simple call
        $ch = curl_init('http://m1.williams-pyro.com:8808/api/');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode > 0) {
            echo "✓ (HTTP $httpCode)\n";
            $success[] = "M1 API is reachable";
        } else {
            echo "✗\n";
            $warnings[] = "M1 API is not reachable";
        }
    } catch (Exception $e) {
        echo "✗\n";
        $warnings[] = "API check failed: " . $e->getMessage();
    }
}

// Check CSS files
echo "\nChecking CSS files:\n";
$cssFiles = ['public/style.css', 'public/listviewstyle.css'];
foreach ($cssFiles as $css) {
    echo "  - $css... ";
    if (file_exists($css)) {
        echo "✓\n";
        $success[] = "CSS file $css exists";
    } else {
        echo "✗\n";
        $warnings[] = "CSS file $css is missing - copy from original installation";
    }
}

// Check logo
echo "\nChecking logo:\n";
echo "  - public/Logo.png... ";
if (file_exists('public/Logo.png')) {
    echo "✓\n";
    $success[] = "Logo file exists";
} else {
    echo "✗\n";
    $warnings[] = "Logo file is missing - copy from original installation";
}

// Summary
echo "\n====================================\n";
echo "Setup Verification Complete\n";
echo "====================================\n\n";

if (!empty($errors)) {
    echo "ERRORS (" . count($errors) . "):\n";
    foreach ($errors as $error) {
        echo "  ✗ $error\n";
    }
    echo "\n";
}

if (!empty($warnings)) {
    echo "WARNINGS (" . count($warnings) . "):\n";
    foreach ($warnings as $warning) {
        echo "  ⚠ $warning\n";
    }
    echo "\n";
}

if (!empty($success)) {
    echo "SUCCESS (" . count($success) . "):\n";
    foreach ($success as $item) {
        echo "  ✓ $item\n";
    }
    echo "\n";
}

// Final status
if (empty($errors)) {
    echo "✅ System is ready to use!\n";
    echo "Navigate to: http://your-domain/public/viewOrderSummary.php\n";
} else {
    echo "❌ System has errors that must be fixed before use.\n";
    echo "Please resolve the errors listed above and run this script again.\n";
}

// Create test log entry
if (is_writable('logs')) {
    $testLog = 'logs/setup_' . date('Y-m-d') . '.log';
    $logEntry = date('Y-m-d H:i:s') . " - Setup verification completed\n";
    $logEntry .= "Errors: " . count($errors) . ", Warnings: " . count($warnings) . ", Success: " . count($success) . "\n";
    $logEntry .= str_repeat('-', 50) . "\n";
    
    if (file_put_contents($testLog, $logEntry, FILE_APPEND)) {
        echo "\nLog file created successfully at: $testLog\n";
    }
}

echo "\nSetup verification completed at " . date('Y-m-d H:i:s') . "\n";