<?php
// /config/app.php
// Application configuration

return [
    // Application settings
    'app' => [
        'name' => 'Order Summary System',
        'version' => '2.0.0',
        'environment' => 'production', // 'development' or 'production'
        'debug' => false,
        'timezone' => 'America/Chicago',
        'url' => 'https://ordersummary.wmsrdm.com',
    ],
    
    // Pagination settings
    'pagination' => [
        'records_per_page' => 10,
        'page_range' => 2,
    ],
    
    // API settings
    'api' => [
        'base_url' => 'http://m1.williams-pyro.com:8808/api/ERP/',
        'timeout' => 30,
        'retry_attempts' => 3,
    ],
    
    // Session settings
    'session' => [
        'lifetime' => 120, // minutes
        'secure' => true,  // HTTPS only
        'httponly' => true,
    ],
    
    // Logging settings
    'logging' => [
        'enabled' => true,
        'path' => '../logs/',
        'level' => 'error', // 'debug', 'info', 'warning', 'error'
        'max_file_size' => 10485760, // 10MB
        'max_files' => 30,
    ],
    
    // Cache settings (for future implementation)
    'cache' => [
        'enabled' => false,
        'driver' => 'file', // 'file', 'redis', 'memcached'
        'path' => '../cache/',
        'ttl' => 3600, // seconds
    ],
    
    // File upload settings
    'upload' => [
        'max_size' => 5242880, // 5MB
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'],
    ],
    
    // Security settings
    'security' => [
        'csrf_enabled' => false, // Enable in production
        'rate_limiting' => false,
        'max_requests_per_minute' => 60,
    ],
    
    // Features toggles
    'features' => [
        'allow_order_edit' => true,
        'show_debug_info' => false,
        'enable_api_calls' => true,
        'enable_email_notifications' => false,
    ],
    
    // External systems
    'external_systems' => [
        'order_summary_table' => 'orderSummaryTable.php',
        'order_tracker' => 'ordertrack.php',
        'order_entry' => 'orderSummaryEntry.php',
        'intuitive_actuals' => 'intuitive.php',
        'view_order' => 'viewOrder.php',
    ],
];

// Helper function to get config value
function config($key, $default = null) {
    static $config = null;
    
    if ($config === null) {
        $config = include __DIR__ . '/app.php';
    }
    
    $keys = explode('.', $key);
    $value = $config;
    
    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }
    
    return $value;
}