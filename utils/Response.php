<?php

/**
 * Standard API Response Format
 * รูปแบบการตอบกลับ API แบบมาตรฐาน
 */

class Response {
    
    /**
     * ส่ง response สำเร็จ
     * @param mixed $data ข้อมูลที่จะส่งกลับ
     * @param string $message ข้อความ
     * @param int $httpCode HTTP status code
     */
    public static function success($data = null, $message = 'Success', $httpCode = 200) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        
        // Add CORS headers
        self::addCORSHeaders();
        
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    /**
     * ส่ง response พร้อม pagination
     * @param array $data ข้อมูลที่จะส่งกลับ
     * @param array $pagination ข้อมูล pagination
     * @param string $message ข้อความ
     * @param int $httpCode HTTP status code
     */
    public static function successWithPagination($data, $pagination, $message = 'Success', $httpCode = 200) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        
        // Add CORS headers
        self::addCORSHeaders();
        
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'pagination' => $pagination
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    /**
     * ส่ง response ข้อผิดพลาด
     * @param string $message ข้อความข้อผิดพลาด
     * @param mixed $errors รายละเอียดข้อผิดพลาด
     * @param int $httpCode HTTP status code
     */
    public static function error($message = 'Error occurred', $errors = null, $httpCode = 400) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        
        // Add CORS headers
        self::addCORSHeaders();
        
        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    /**
     * ส่ง response ข้อผิดพลาดการยืนยันตัวตน
     * @param string $message ข้อความข้อผิดพลาด
     */
    public static function unauthorized($message = 'Unauthorized access') {
        self::error($message, null, 401);
    }

    /**
     * ส่ง response ข้อผิดพลาดการอนุญาต
     * @param string $message ข้อความข้อผิดพลาด
     */
    public static function forbidden($message = 'Access forbidden') {
        self::error($message, null, 403);
    }

    /**
     * ส่ง response ไม่พบข้อมูล
     * @param string $message ข้อความข้อผิดพลาด
     */
    public static function notFound($message = 'Resource not found') {
        self::error($message, null, 404);
    }

    /**
     * ส่ง response ข้อผิดพลาดเซิร์ฟเวอร์
     * @param string $message ข้อความข้อผิดพลาด
     */
    public static function serverError($message = 'Internal server error') {
        self::error($message, null, 500);
    }

    /**
     * ส่ง response ข้อมูลไม่ถูกต้อง
     * @param array $errors รายละเอียดข้อผิดพลาดการตรวจสอบ
     * @param string $message ข้อความข้อผิดพลาด
     */
    public static function validationError($errors, $message = 'Validation failed') {
        self::error($message, $errors, 422);
    }

    /**
     * เพิ่ม CORS headers
     */
    private static function addCORSHeaders() {
        // ตรวจสอบ origin
        $origin = self::getOrigin();
        
        if (self::isOriginAllowed($origin)) {
            header("Access-Control-Allow-Origin: $origin");
        } else if ($origin === null) {
            // ถ้าไม่มี origin (เช่น direct API call) ให้อนุญาต
            header('Access-Control-Allow-Origin: *');
        }

        // ตั้งค่า CORS headers อื่นๆ
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin, Access-Control-Request-Method, Access-Control-Request-Headers');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400'); // 24 hours
    }

    /**
     * ดึง origin จาก request
     */
    private static function getOrigin() {
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            return $_SERVER['HTTP_ORIGIN'];
        }
        
        if (isset($_SERVER['HTTP_REFERER'])) {
            $referer = $_SERVER['HTTP_REFERER'];
            $parsed = parse_url($referer);
            if (isset($parsed['scheme']) && isset($parsed['host'])) {
                $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
                return $parsed['scheme'] . '://' . $parsed['host'] . $port;
            }
        }
        
        return null;
    }

    /**
     * ตรวจสอบว่า origin ถูกอนุญาตหรือไม่
     */
    private static function isOriginAllowed($origin) {
        if (!$origin) {
            return false;
        }

        // อนุญาต localhost ใน development
        if (strpos($origin, 'localhost') !== false || strpos($origin, '127.0.0.1') !== false) {
            return true;
        }

        // ตรวจสอบกับ allowed origins
        $allowedOrigins = [
            'http://localhost:3000',
            'http://127.0.0.1:3000',
            'http://localhost:3001',
            'http://127.0.0.1:3001',
            'http://localhost:8080',
            'http://127.0.0.1:8080',
        ];

        return in_array($origin, $allowedOrigins);
    }
}

