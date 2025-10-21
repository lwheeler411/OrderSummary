<?php
// /services/AuthService.php
// Authentication service using LDAP

class AuthService {
    private $adServer = "ldap://dc1.williams-pyro.com";
    private $domain = "williams-pyro.com";
    private $baseDN = "dc=williams-pyro,dc=COM";
    private $authorizedGroup = "CN=OrderSummary,OU=IT,OU=Security Groups,OU=WMSRDM,DC=williams-pyro,DC=COM";
    
    /**
     * Authenticate user against Active Directory
     */
    public function authenticate($username, $password) {
        if (empty($username) || empty($password)) {
            return [
                'success' => false,
                'message' => 'Username and password are required'
            ];
        }
        
        $ldap = ldap_connect($this->adServer);
        
        if (!$ldap) {
            return [
                'success' => false,
                'message' => 'Could not connect to LDAP server'
            ];
        }
        
        // Set LDAP options
        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
        
        // Format username for AD
        $ldaprdn = $username . '@' . $this->domain;
        
        // Attempt to bind with credentials
        $bind = @ldap_bind($ldap, $ldaprdn, $password);
        
        if (!$bind) {
            @ldap_close($ldap);
            return [
                'success' => false,
                'message' => 'Invalid username or password'
            ];
        }
        
        // Search for user information
        $filter = "(sAMAccountName=$username)";
        $result = ldap_search($ldap, $this->baseDN, $filter);
        
        if (!$result) {
            @ldap_close($ldap);
            return [
                'success' => false,
                'message' => 'User not found'
            ];
        }
        
        $info = ldap_get_entries($ldap, $result);
        
        if ($info['count'] == 0) {
            @ldap_close($ldap);
            return [
                'success' => false,
                'message' => 'User not found'
            ];
        }
        
        // Get user details
        $userInfo = [
            'username' => $username,
            'displayName' => $info[0]['displayname'][0] ?? $username,
            'email' => $info[0]['mail'][0] ?? '',
            'distinguishedName' => $info[0]['distinguishedname'][0] ?? ''
        ];
        
        // Optional: Check group membership
        // Uncomment if you want to restrict access to specific AD group
        /*
        if (!$this->isMemberOfGroup($ldap, $userInfo['distinguishedName'])) {
            @ldap_close($ldap);
            return [
                'success' => false,
                'message' => 'Access denied. You do not have permission to access this application.'
            ];
        }
        */
        
        @ldap_close($ldap);
        
        return [
            'success' => true,
            'user' => $userInfo
        ];
    }
    
    /**
     * Check if user is member of authorized group
     */
    private function isMemberOfGroup($ldap, $userDN) {
        $filter = "(&(objectClass=group)(member=$userDN))";
        $result = ldap_search($ldap, $this->baseDN, $filter);
        
        if (!$result) {
            return false;
        }
        
        $groups = ldap_get_entries($ldap, $result);
        
        // Check if user is in the authorized group
        for ($i = 0; $i < $groups['count']; $i++) {
            if ($groups[$i]['distinguishedname'][0] == $this->authorizedGroup) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Start session if not already started
     */
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['user']) && isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
    }
    
    /**
     * Get current logged in user
     */
    public static function getCurrentUser() {
        self::startSession();
        return $_SESSION['user'] ?? null;
    }
    
    /**
     * Set user session after successful login
     */
    public static function login($userInfo) {
        self::startSession();
        $_SESSION['authenticated'] = true;
        $_SESSION['user'] = $userInfo;
        $_SESSION['login_time'] = time();
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        self::startSession();
        session_unset();
        session_destroy();
    }
    
    /**
     * Require authentication - redirect to login if not authenticated
     */
    public static function requireAuth() {
        if (!self::isLoggedIn()) {
            // Store the requested URL to redirect back after login
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            header('Location: /public/login.php');
            exit();
        }
    }
}
