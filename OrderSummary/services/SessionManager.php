<?php
// /services/SessionManager.php
// Session management service

class SessionManager {
    private static $started = false;
    
    /**
     * Start session if not already started
     */
    public static function start() {
        if (!self::$started && session_status() == PHP_SESSION_NONE) {
            session_start();
            self::$started = true;
        }
    }
    
    /**
     * Set a session value
     */
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get a session value
     */
    public static function get($key, $default = null) {
        self::start();
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }
    
    /**
     * Check if session key exists
     */
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove a session value
     */
    public static function remove($key) {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    /**
     * Clear all session data
     */
    public static function clear() {
        self::start();
        session_unset();
    }
    
    /**
     * Destroy the session
     */
    public static function destroy() {
        self::start();
        session_destroy();
        self::$started = false;
    }
    
    /**
     * Set flash message
     */
    public static function setFlash($type, $message) {
        self::set('flash_messages', [
            'type' => $type,
            'message' => $message
        ]);
    }
    
    /**
     * Get and clear flash message
     */
    public static function getFlash() {
        $flash = self::get('flash_messages');
        self::remove('flash_messages');
        return $flash;
    }
    
    /**
     * Store form data temporarily (useful for validation errors)
     */
    public static function setFormData($data) {
        self::set('form_data', $data);
    }
    
    /**
     * Get and clear form data
     */
    public static function getFormData() {
        $data = self::get('form_data');
        self::remove('form_data');
        return $data;
    }
    
    /**
     * Regenerate session ID for security
     */
    public static function regenerate() {
        self::start();
        session_regenerate_id(true);
    }
}