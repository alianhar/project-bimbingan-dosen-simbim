<?php
/**
 * Validator Class
 * Handle input validation
 */

class Validator {
    private $errors = [];
    private $data = [];
    
    /**
     * Constructor
     * @param array $data Data to validate
     */
    public function __construct($data = []) {
        $this->data = $data;
    }
    
    /**
     * Validate required field
     * @param string $field Field name
     * @param string $label Field label for error message
     * @return self
     */
    public function required($field, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field] = "{$label} wajib diisi";
        }
        
        return $this;
    }
    
    /**
     * Validate email format
     * @param string $field Field name
     * @param string $label Field label
     * @return self
     */
    public function email($field, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = "{$label} tidak valid";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate minimum length
     * @param string $field Field name
     * @param int $min Minimum length
     * @param string $label Field label
     * @return self
     */
    public function min($field, $min, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field] = "{$label} minimal {$min} karakter";
        }
        
        return $this;
    }
    
    /**
     * Validate maximum length
     * @param string $field Field name
     * @param int $max Maximum length
     * @param string $label Field label
     * @return self
     */
    public function max($field, $max, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field] = "{$label} maksimal {$max} karakter";
        }
        
        return $this;
    }
    
    /**
     * Validate field matches another field
     * @param string $field Field name
     * @param string $matchField Field to match
     * @param string $label Field label
     * @return self
     */
    public function match($field, $matchField, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && isset($this->data[$matchField])) {
            if ($this->data[$field] !== $this->data[$matchField]) {
                $this->errors[$field] = "{$label} tidak cocok";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate numeric value
     * @param string $field Field name
     * @param string $label Field label
     * @return self
     */
    public function numeric($field, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = "{$label} harus berupa angka";
        }
        
        return $this;
    }
    
    /**
     * Validate field is in array of values
     * @param string $field Field name
     * @param array $values Allowed values
     * @param string $label Field label
     * @return self
     */
    public function in($field, $values, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && !in_array($this->data[$field], $values)) {
            $this->errors[$field] = "{$label} tidak valid";
        }
        
        return $this;
    }
    
    /**
     * Validate date format
     * @param string $field Field name
     * @param string $format Date format (default: Y-m-d)
     * @param string $label Field label
     * @return self
     */
    public function date($field, $format = 'Y-m-d', $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            $d = DateTime::createFromFormat($format, $this->data[$field]);
            if (!$d || $d->format($format) !== $this->data[$field]) {
                $this->errors[$field] = "{$label} format tanggal tidak valid";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate time format
     * @param string $field Field name
     * @param string $label Field label
     * @return self
     */
    public function time($field, $label = null) {
        $label = $label ?: ucfirst($field);
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $this->data[$field])) {
                $this->errors[$field] = "{$label} format waktu tidak valid";
            }
        }
        
        return $this;
    }
    
    /**
     * Custom validation
     * @param string $field Field name
     * @param callable $callback Validation callback
     * @param string $message Error message
     * @return self
     */
    public function custom($field, $callback, $message) {
        if (isset($this->data[$field])) {
            if (!$callback($this->data[$field])) {
                $this->errors[$field] = $message;
            }
        }
        
        return $this;
    }
    
    /**
     * Check if validation passed
     * @return bool
     */
    public function passes() {
        return empty($this->errors);
    }
    
    /**
     * Check if validation failed
     * @return bool
     */
    public function fails() {
        return !$this->passes();
    }
    
    /**
     * Get all errors
     * @return array
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get first error
     * @return string|null
     */
    public function getFirstError() {
        return !empty($this->errors) ? reset($this->errors) : null;
    }
    
    /**
     * Get error for specific field
     * @param string $field Field name
     * @return string|null
     */
    public function getError($field) {
        return $this->errors[$field] ?? null;
    }
    
    /**
     * Add custom error
     * @param string $field Field name
     * @param string $message Error message
     * @return self
     */
    public function addError($field, $message) {
        $this->errors[$field] = $message;
        return $this;
    }
}