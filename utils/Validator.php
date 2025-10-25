<?php

/**
 * Input Validation Utility
 * เครื่องมือตรวจสอบข้อมูลนำเข้า
 */

class Validator {
    
    /**
     * ตรวจสอบข้อมูลที่จำเป็น
     * @param array $data ข้อมูลที่จะตรวจสอบ
     * @param array $rules กฎการตรวจสอบ
     * @return array รายการข้อผิดพลาด
     */
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            $fieldErrors = self::validateField($field, $value, $rule);
            
            if (!empty($fieldErrors)) {
                $errors[$field] = $fieldErrors;
            }
        }
        
        return $errors;
    }

    /**
     * ตรวจสอบฟิลด์เดียว
     * @param string $field ชื่อฟิลด์
     * @param mixed $value ค่าของฟิลด์
     * @param string $rules กฎการตรวจสอบ
     * @return array รายการข้อผิดพลาด
     */
    private static function validateField($field, $value, $rules) {
        $errors = [];
        $ruleArray = explode('|', $rules);
        
        foreach ($ruleArray as $rule) {
            $rule = trim($rule);
            
            if (strpos($rule, ':') !== false) {
                list($ruleName, $ruleValue) = explode(':', $rule, 2);
            } else {
                $ruleName = $rule;
                $ruleValue = null;
            }
            
            switch ($ruleName) {
                case 'required':
                    if (empty($value) && $value !== '0') {
                        $errors[] = "{$field} is required";
                    }
                    break;
                    
                case 'email':
                    if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "{$field} must be a valid email address";
                    }
                    break;
                    
                case 'min':
                    if (!empty($value) && strlen($value) < $ruleValue) {
                        $errors[] = "{$field} must be at least {$ruleValue} characters";
                    }
                    break;
                    
                case 'max':
                    if (!empty($value) && strlen($value) > $ruleValue) {
                        $errors[] = "{$field} must not exceed {$ruleValue} characters";
                    }
                    break;
                    
                case 'numeric':
                    if (!empty($value) && !is_numeric($value)) {
                        $errors[] = "{$field} must be numeric";
                    }
                    break;
                    
                case 'date':
                    if (!empty($value) && !self::isValidDate($value)) {
                        $errors[] = "{$field} must be a valid date";
                    }
                    break;
                    
                case 'time':
                    if (!empty($value) && !self::isValidTime($value)) {
                        $errors[] = "{$field} must be a valid time";
                    }
                    break;
                    
                case 'phone':
                    if (!empty($value) && !self::isValidPhone($value)) {
                        $errors[] = "{$field} must be a valid phone number";
                    }
                    break;
                    
                case 'in':
                    if (!empty($value) && !in_array($value, explode(',', $ruleValue))) {
                        $errors[] = "{$field} must be one of: {$ruleValue}";
                    }
                    break;
                    
                case 'unique':
                    // ต้องส่งข้อมูลเพิ่มเติมสำหรับการตรวจสอบ unique
                    break;
            }
        }
        
        return $errors;
    }

    /**
     * ตรวจสอบวันที่
     * @param string $date
     * @return bool
     */
    private static function isValidDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * ตรวจสอบเวลา
     * @param string $time
     * @return bool
     */
    private static function isValidTime($time) {
        $t = DateTime::createFromFormat('H:i:s', $time);
        return $t && $t->format('H:i:s') === $time;
    }

    /**
     * ตรวจสอบเบอร์โทรศัพท์
     * @param string $phone
     * @return bool
     */
    private static function isValidPhone($phone) {
        // รองรับเบอร์ไทย (08x-xxx-xxxx หรือ 08xxxxxxxx)
        return preg_match('/^0[0-9]{8,9}$/', preg_replace('/[^0-9]/', '', $phone));
    }

    /**
     * ทำความสะอาดข้อมูลนำเข้า
     * @param mixed $data
     * @return mixed
     */
    public static function sanitize($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitize'], $data);
        }
        
        if (is_string($data)) {
            return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
        }
        
        return $data;
    }

    /**
     * ตรวจสอบและทำความสะอาดข้อมูล
     * @param array $data
     * @param array $rules
     * @return array [errors, sanitized_data]
     */
    public static function validateAndSanitize($data, $rules) {
        $sanitizedData = self::sanitize($data);
        $errors = self::validate($sanitizedData, $rules);
        
        return [$errors, $sanitizedData];
    }

    /**
     * ตรวจสอบรหัสผ่าน
     * @param string $password
     * @return array รายการข้อผิดพลาด
     */
    public static function validatePassword($password) {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters";
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        }
        
        return $errors;
    }
}

