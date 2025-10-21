<?php
// /public/viewOrderSummary.php
// Updated main entry point with create functionality

// Prevent caching of authenticated pages
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies

// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session for flash messages
session_start();

// Include authentication service and require login
require_once __DIR__ . '/../services/AuthService.php';
AuthService::requireAuth();

// Include required services
require_once __DIR__ . '/../services/ErrorHandler.php';
require_once __DIR__ . '/../services/SessionManager.php';

// Initialize error handler
ErrorHandler::init();

// Include controller
require_once __DIR__ . '/../controllers/OrderController.php';

try {
    // Create controller instance and handle request
    $controller = new OrderController();
    $controller->handleRequest();
} catch (Exception $e) {
    // Log error
    ErrorHandler::logError("Fatal error in viewOrderSummary.php: " . $e->getMessage(), [
        'trace' => $e->getTraceAsString()
    ]);
    
    // Show appropriate error page
    if ($_SERVER['SERVER_NAME'] !== 'localhost') {
        include __DIR__ . '/500.php';
    } else {
        // Show detailed error in development
        echo "<pre>";
        echo "Error: " . htmlspecialchars($e->getMessage()) . "\n\n";
        echo "Stack trace:\n" . htmlspecialchars($e->getTraceAsString());
        echo "</pre>";
    }
}