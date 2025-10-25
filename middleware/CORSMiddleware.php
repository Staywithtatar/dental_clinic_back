<?php

/**
 * CORS Middleware
 * จัดการ Cross-Origin Resource Sharing
 */

class CORSMiddleware
{
    private $allowedOrigins;
    private $allowedMethods;
    private $allowedHeaders;

    public function __construct()
    {
        // กำหนด origins ที่อนุญาต
        $this->allowedOrigins = [
            'http://localhost:3000',
            'http://127.0.0.1:3000',
            'http://localhost:3001',
            'http://127.0.0.1:3001',
            'http://localhost:8080',
            'http://127.0.0.1:8080',
            // เพิ่ม origins อื่นๆ ตามต้องการ
        ];

        // กำหนด HTTP methods ที่อนุญาต
        $this->allowedMethods = [
            'GET',
            'POST',
            'PUT',
            'DELETE',
            'OPTIONS',
            'PATCH'
        ];

        // กำหนด headers ที่อนุญาต
        $this->allowedHeaders = [
            'Content-Type',
            'Authorization',
            'X-Requested-With',
            'Accept',
            'Origin',
            'Access-Control-Request-Method',
            'Access-Control-Request-Headers'
        ];
    }

    /**
     * จัดการ CORS headers
     */
    public function handle()
    {
        // ตรวจสอบ origin
        $origin = $this->getOrigin();
        
        if ($this->isOriginAllowed($origin)) {
            header("Access-Control-Allow-Origin: $origin");
        } else if ($origin === null) {
            // ถ้าไม่มี origin (เช่น direct API call) ให้อนุญาต
            header('Access-Control-Allow-Origin: *');
        }

        // ตั้งค่า CORS headers อื่นๆ
        header('Access-Control-Allow-Methods: ' . implode(', ', $this->allowedMethods));
        header('Access-Control-Allow-Headers: ' . implode(', ', $this->allowedHeaders));
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400'); // 24 hours

        // จัดการ preflight request
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }

    /**
     * ดึง origin จาก request
     */
    private function getOrigin()
    {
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
    private function isOriginAllowed($origin)
    {
        if (!$origin) {
            return false;
        }

        // อนุญาต localhost ใน development
        if (strpos($origin, 'localhost') !== false || strpos($origin, '127.0.0.1') !== false) {
            return true;
        }

        // ตรวจสอบกับ allowed origins
        return in_array($origin, $this->allowedOrigins);
    }

    /**
     * เพิ่ม origin ใหม่
     */
    public function addAllowedOrigin($origin)
    {
        if (!in_array($origin, $this->allowedOrigins)) {
            $this->allowedOrigins[] = $origin;
        }
    }

    /**
     * เพิ่ม method ใหม่
     */
    public function addAllowedMethod($method)
    {
        if (!in_array($method, $this->allowedMethods)) {
            $this->allowedMethods[] = $method;
        }
    }

    /**
     * เพิ่ม header ใหม่
     */
    public function addAllowedHeader($header)
    {
        if (!in_array($header, $this->allowedHeaders)) {
            $this->allowedHeaders[] = $header;
        }
    }
}