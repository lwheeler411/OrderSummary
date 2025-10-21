<?php
// /services/ValidationHelper.php
// Form validation helper

class ValidationHelper {
    private $errors = [];
    private $data = [];
    
    /**
     * Validate data against rules
     */
    public function validate($data, $rules) {
        $this->errors = [];
        $this->data = $data;
        
        foreach ($rules as $field => $ruleSet) {
            $value = isset($data[$field]) ? $data[$field] : null;
            $fieldRules = explode('|', $ruleSet);
            
            foreach ($fieldRules as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * Apply a validation rule
     */
    private function applyRule($field, $value, $rule) {
        $params = [];
        
        // Check if rule has parameters
        if (strpos($rule, ':') !== false) {
            list($rule, $paramStr) = explode(':', $rule, 2);
            $params = explode(',', $paramStr);
        }
        
        switch ($rule) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->addError($field, ucfirst($field) . ' is required.');
                }
                break;
                
            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    $this->addError($field, ucfirst($field) . ' must be a number.');
                }
                break;
                
            case 'integer':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, ucfirst($field) . ' must be an integer.');
                }
                break;
                
            case 'min':
                if (!empty($value) && strlen($value) < $params[0]) {
                    $this->addError($field, ucfirst($field) . ' must be at least ' . $params[0] . ' characters.');
                }
                break;
                
            case 'max':
                if (!empty($value) && strlen($value) > $params[0]) {
                    $this->addError($field, ucfirst($field) . ' must not exceed ' . $params[0] . ' characters.');
                }
                break;
                
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, ucfirst($field) . ' must be a valid email address.');
                }
                break;
                
            case 'date':
                if (!empty($value) && !$this->isValidDate($value)) {
                    $this->addError($field, ucfirst($field) . ' must be a valid date.');
                }
                break;
                
            case 'in':
                if (!empty($value) && !in_array($value, $params)) {
                    $this->addError($field, ucfirst($field) . ' must be one of: ' . implode(', ', $params));
                }
                break;
                
            case 'boolean':
                if (!empty($value) && !in_array($value, ['0', '1', 0, 1, true, false], true)) {
                    $this->addError($field, ucfirst($field) . ' must be true or false.');
                }
                break;
                
            case 'alpha':
                if (!empty($value) && !ctype_alpha($value)) {
                    $this->addError($field, ucfirst($field) . ' must contain only letters.');
                }
                break;
                
            case 'alphanumeric':
                if (!empty($value) && !ctype_alnum($value)) {
                    $this->addError($field, ucfirst($field) . ' must contain only letters and numbers.');
                }
                break;
                
            case 'regex':
                if (!empty($value) && !preg_match($params[0], $value)) {
                    $this->addError($field, ucfirst($field) . ' format is invalid.');
                }
                break;
        }
    }
    
    /**
     * Check if date is valid
     */
    private function isValidDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    /**
     * Add error message
     */
    private function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
    
    /**
     * Get all errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get errors for specific field
     */
    public function getFieldErrors($field) {
        return isset($this->errors[$field]) ? $this->errors[$field] : [];
    }
    
    /**
     * Get first error for field
     */
    public function getFirstError($field) {
        return isset($this->errors[$field]) ? $this->errors[$field][0] : null;
    }
    
    /**
     * Check if has errors
     */
    public function hasErrors() {
        return !empty($this->errors);
    }
    
    /**
     * Sanitize input data
     */
    public static function sanitize($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = self::sanitize($value);
            }
            return $data;
        }
        
        // Remove whitespace
        $data = trim($data);
        // Remove backslashes
        $data = stripslashes($data);
        // Convert special characters to HTML entities
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        
        return $data;
    }
    
    /**
     * Validate order number format
     */
    public static function validateOrderNumber($orderNumber) {
        // Customize this based on your order number format
        return !empty($orderNumber) && preg_match('/^[A-Z0-9\-]+$/i', $orderNumber);
    }
    
    /**
     * Validate date range
     */
    public static function validateDateRange($startDate, $endDate) {
        $start = strtotime($startDate);
        $end = strtotime($endDate);
        
        if (!$start || !$end) {
            return false;
        }
        
        return $start <= $end;
    }
    
    /**
     * Clean input for SQL
     */
    public static function cleanForSQL($input) {
        // Remove any SQL keywords that might cause injection
        $dangerous = ['DROP', 'DELETE', 'UPDATE', 'INSERT', 'EXEC', 'EXECUTE', 
                      'CREATE', 'ALTER', 'TRUNCATE', 'UNION', 'SELECT'];
        
        foreach ($dangerous as $keyword) {
            $input = str_ireplace($keyword, '', $input);
        }
        
        return $input;
    }
}