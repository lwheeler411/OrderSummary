<?php
// /services/ErrorHandler.php
// Error handling service

class ErrorHandler {
    private static $logPath = '../logs/';
    
    /**
     * Initialize error handling
     */
    public static function init() {
        // Set error handler
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
        
        // Create log directory if it doesn't exist
        if (!is_dir(self::$logPath)) {
            mkdir(self::$logPath, 0777, true);
        }
    }
    
    /**
     * Handle PHP errors
     */
    public static function handleError($errno, $errstr, $errfile, $errline) {
        if (!(error_reporting() & $errno)) {
            return false;
        }
        
        $errorTypes = [
            E_ERROR => 'Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Strict Notice',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated'
        ];
        
        $type = isset($errorTypes[$errno]) ? $errorTypes[$errno] : 'Unknown Error';
        
        $message = sprintf(
            "[%s] %s: %s in %s on line %d",
            date('Y-m-d H:i:s'),
            $type,
            $errstr,
            $errfile,
            $errline
        );
        
        self::logError($message);
        
        // In production, don't expose errors to users
        if ($_SERVER['SERVER_NAME'] !== 'localhost' && ($errno == E_ERROR || $errno == E_RECOVERABLE_ERROR || $errno == E_USER_ERROR)) {
            self::showErrorPage();
            exit(1);
        }
        
        return false;
    }
    
    /**
     * Handle uncaught exceptions
     */
    public static function handleException($exception) {
        $message = sprintf(
            "[%s] Uncaught Exception: %s in %s on line %d\nStack trace:\n%s",
            date('Y-m-d H:i:s'),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
        
        self::logError($message);
        
        // In production, show user-friendly error page
        if ($_SERVER['SERVER_NAME'] !== 'localhost') {
            self::showErrorPage();
        } else {
            // In development, show detailed error
            echo "<pre>";
            echo htmlspecialchars($message);
            echo "</pre>";
        }
    }
    
    /**
     * Handle fatal errors
     */
    public static function handleShutdown() {
        $error = error_get_last();
        
        if ($error !== null && ($error['type'] == E_ERROR || $error['type'] == E_PARSE || $error['type'] == E_CORE_ERROR || $error['type'] == E_COMPILE_ERROR)) {
            self::handleError($error['type'], $error['message'], $error['file'], $error['line']);
        }
    }
    
    /**
     * Log error to file
     */
    public static function logError($message, $context = []) {
        $logFile = self::$logPath . 'error_' . date('Y-m-d') . '.log';
        
        if (!empty($context)) {
            $message .= "\nContext: " . json_encode($context);
        }
        
        $message .= "\n" . str_repeat('-', 80) . "\n";
        
        error_log($message, 3, $logFile);
    }
    
    /**
     * Log information
     */
    public static function logInfo($message, $context = []) {
        $logFile = self::$logPath . 'info_' . date('Y-m-d') . '.log';
        
        $logMessage = sprintf("[%s] INFO: %s", date('Y-m-d H:i:s'), $message);
        
        if (!empty($context)) {
            $logMessage .= "\nContext: " . json_encode($context);
        }
        
        $logMessage .= "\n";
        
        error_log($logMessage, 3, $logFile);
    }
    
    /**
     * Show user-friendly error page
     */
    private static function showErrorPage() {
        if (!headers_sent()) {
            http_response_code(500);
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error - Order System</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body>
            <div class="container">
                <div class="row justify-content-center mt-5">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <h1 class="display-1 text-danger">500</h1>
                                <h2>Internal Server Error</h2>
                                <p class="text-muted">
                                    We're sorry, but something went wrong on our end. 
                                    The error has been logged and we'll fix it as soon as possible.
                                </p>
                                <a href="/viewOrderSummary.php" class="btn btn-primary">Go to Home</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    /**
     * Show 404 error page
     */
    public static function show404Page() {
        if (!headers_sent()) {
            http_response_code(404);
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Page Not Found - Order System</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body>
            <div class="container">
                <div class="row justify-content-center mt-5">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <h1 class="display-1 text-warning">404</h1>
                                <h2>Page Not Found</h2>
                                <p class="text-muted">
                                    The page you are looking for might have been removed, 
                                    had its name changed, or is temporarily unavailable.
                                </p>
                                <a href="/viewOrderSummary.php" class="btn btn-primary">Go to Home</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}