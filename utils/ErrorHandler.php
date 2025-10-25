<?php

/**
 * Error Handler
 * จัดการ error อย่างครอบคลุม
 */

class ErrorHandler {
    
    /**
     * จัดการ database errors
     * @param Exception $e
     * @param string $operation
     * @return void
     */
    public static function handleDatabaseError($e, $operation = 'database operation') {
        error_log("Database Error in {$operation}: " . $e->getMessage());
        
        // ตรวจสอบประเภทของ error
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            Response::validationError(['general' => ['ข้อมูลซ้ำกัน กรุณาตรวจสอบอีกครั้ง']]);
        } elseif (strpos($e->getMessage(), 'Foreign key constraint') !== false) {
            Response::validationError(['general' => ['ข้อมูลที่อ้างอิงไม่ถูกต้อง']]);
        } elseif (strpos($e->getMessage(), 'Connection') !== false) {
            Response::serverError('ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาลองใหม่อีกครั้ง');
        } else {
            Response::serverError('เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง');
        }
    }
    
    /**
     * จัดการ validation errors
     * @param array $errors
     * @return void
     */
    public static function handleValidationError($errors) {
        $formattedErrors = [];
        
        foreach ($errors as $field => $messages) {
            if (is_array($messages)) {
                $formattedErrors[$field] = $messages;
            } else {
                $formattedErrors[$field] = [$messages];
            }
        }
        
        Response::validationError($formattedErrors);
    }
    
    /**
     * จัดการ authentication errors
     * @param string $message
     * @return void
     */
    public static function handleAuthError($message = 'Authentication required') {
        Response::unauthorized($message);
    }
    
    /**
     * จัดการ authorization errors
     * @param string $message
     * @return void
     */
    public static function handleAuthorizationError($message = 'Access denied') {
        Response::forbidden($message);
    }
    
    /**
     * จัดการ not found errors
     * @param string $resource
     * @return void
     */
    public static function handleNotFoundError($resource = 'Resource') {
        Response::notFound("{$resource} not found");
    }
    
    /**
     * จัดการ business logic errors
     * @param string $message
     * @return void
     */
    public static function handleBusinessError($message) {
        Response::error($message);
    }
    
    /**
     * จัดการ system errors
     * @param Exception $e
     * @param string $operation
     * @return void
     */
    public static function handleSystemError($e, $operation = 'system operation') {
        error_log("System Error in {$operation}: " . $e->getMessage());
        Response::serverError('เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง');
    }
    
    /**
     * จัดการ timeout errors
     * @param string $operation
     * @return void
     */
    public static function handleTimeoutError($operation = 'operation') {
        Response::serverError("การดำเนินการ{$operation}ใช้เวลานานเกินไป กรุณาลองใหม่อีกครั้ง");
    }
    
    /**
     * จัดการ rate limit errors
     * @return void
     */
    public static function handleRateLimitError() {
        Response::tooManyRequests('การร้องขอมากเกินไป กรุณารอสักครู่แล้วลองใหม่');
    }
    
    /**
     * จัดการ file upload errors
     * @param int $errorCode
     * @return void
     */
    public static function handleFileUploadError($errorCode) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'ไฟล์มีขนาดใหญ่เกินไป',
            UPLOAD_ERR_FORM_SIZE => 'ไฟล์มีขนาดใหญ่เกินไป',
            UPLOAD_ERR_PARTIAL => 'ไฟล์อัปโหลดไม่สมบูรณ์',
            UPLOAD_ERR_NO_FILE => 'ไม่พบไฟล์ที่อัปโหลด',
            UPLOAD_ERR_NO_TMP_DIR => 'ไม่พบ temporary directory',
            UPLOAD_ERR_CANT_WRITE => 'ไม่สามารถเขียนไฟล์ได้',
            UPLOAD_ERR_EXTENSION => 'ไฟล์ถูกบล็อกโดย extension',
        ];
        
        $message = $messages[$errorCode] ?? 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์';
        Response::error($message);
    }
    
    /**
     * จัดการ network errors
     * @param string $operation
     * @return void
     */
    public static function handleNetworkError($operation = 'network operation') {
        Response::serverError("ไม่สามารถเชื่อมต่อเครือข่ายได้ กรุณาตรวจสอบการเชื่อมต่ออินเทอร์เน็ต");
    }
    
    /**
     * จัดการ external API errors
     * @param string $apiName
     * @param string $error
     * @return void
     */
    public static function handleExternalAPIError($apiName, $error) {
        error_log("External API Error ({$apiName}): " . $error);
        Response::serverError("ไม่สามารถเชื่อมต่อกับบริการภายนอกได้ กรุณาลองใหม่อีกครั้ง");
    }
    
    /**
     * จัดการ memory errors
     * @return void
     */
    public static function handleMemoryError() {
        Response::serverError('หน่วยความจำไม่เพียงพอ กรุณาลองใหม่อีกครั้ง');
    }
    
    /**
     * จัดการ disk space errors
     * @return void
     */
    public static function handleDiskSpaceError() {
        Response::serverError('พื้นที่เก็บข้อมูลไม่เพียงพอ กรุณาติดต่อผู้ดูแลระบบ');
    }
    
    /**
     * จัดการ permission errors
     * @param string $resource
     * @return void
     */
    public static function handlePermissionError($resource = 'resource') {
        Response::forbidden("ไม่มีสิทธิ์เข้าถึง{$resource}");
    }
    
    /**
     * จัดการ configuration errors
     * @param string $config
     * @return void
     */
    public static function handleConfigError($config) {
        error_log("Configuration Error: {$config} is not properly configured");
        Response::serverError('การตั้งค่าระบบไม่ถูกต้อง กรุณาติดต่อผู้ดูแลระบบ');
    }
    
    /**
     * จัดการ dependency errors
     * @param string $dependency
     * @return void
     */
    public static function handleDependencyError($dependency) {
        error_log("Dependency Error: {$dependency} is not available");
        Response::serverError('บริการที่จำเป็นไม่พร้อมใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
    }
}
