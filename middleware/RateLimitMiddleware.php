<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Logger.php';

/**
 * Rate Limiting Middleware
 * จำกัดจำนวนการเรียก API
 */

class RateLimitMiddleware {
    private $redis;
    private $config;

    public function __construct() {
        $this->config = [
            'max_requests' => 1000,
            'window' => 3600, // 1 hour
            'storage' => 'file' // file or redis
        ];
    }

    /**
     * ตรวจสอบ rate limit
     * @param string $identifier
     * @return bool
     */
    public function checkRateLimit($identifier = null) {
        if (!$identifier) {
            $identifier = $this->getClientIdentifier();
        }

        $key = "rate_limit:{$identifier}";
        $current_time = time();
        $window_start = $current_time - $this->config['window'];

        if ($this->config['storage'] === 'redis') {
            return $this->checkRedisRateLimit($key, $current_time, $window_start);
        } else {
            return $this->checkFileRateLimit($key, $current_time, $window_start);
        }
    }

    /**
     * ตรวจสอบ rate limit ด้วย Redis
     * @param string $key
     * @param int $current_time
     * @param int $window_start
     * @return bool
     */
    private function checkRedisRateLimit($key, $current_time, $window_start) {
        // ถ้าไม่มี Redis ให้ใช้ file storage
        return $this->checkFileRateLimit($key, $current_time, $window_start);
    }

    /**
     * ตรวจสอบ rate limit ด้วยไฟล์
     * @param string $key
     * @param int $current_time
     * @param int $window_start
     * @return bool
     */
    private function checkFileRateLimit($key, $current_time, $window_start) {
        $cache_dir = __DIR__ . '/../cache/rate_limit/';
        
        if (!is_dir($cache_dir)) {
            mkdir($cache_dir, 0755, true);
        }

        $file_path = $cache_dir . md5($key) . '.json';
        
        // อ่านข้อมูลจากไฟล์
        $data = [];
        if (file_exists($file_path)) {
            $content = file_get_contents($file_path);
            $data = json_decode($content, true) ?: [];
        }

        // ลบข้อมูลเก่าที่เกิน window
        $data = array_filter($data, function($timestamp) use ($window_start) {
            return $timestamp > $window_start;
        });

        // ตรวจสอบจำนวน requests
        if (count($data) >= $this->config['max_requests']) {
            Logger::warning('Rate limit exceeded', [
                'identifier' => $key,
                'requests' => count($data),
                'limit' => $this->config['max_requests']
            ]);
            return false;
        }

        // เพิ่ม request ใหม่
        $data[] = $current_time;
        
        // บันทึกลงไฟล์
        file_put_contents($file_path, json_encode($data));

        return true;
    }

    /**
     * ดึงตัวระบุผู้ใช้
     * @return string
     */
    private function getClientIdentifier() {
        // ใช้ IP address เป็นตัวระบุ
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // ถ้ามี user agent ให้รวมด้วย
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        return md5($ip . $user_agent);
    }

    /**
     * ตรวจสอบ rate limit และส่ง response
     * @param string $identifier
     */
    public function enforceRateLimit($identifier = null) {
        if (!$this->checkRateLimit($identifier)) {
            Response::error('Rate limit exceeded. Too many requests.', null, 429);
        }
    }

    /**
     * ดึงข้อมูล rate limit
     * @param string $identifier
     * @return array
     */
    public function getRateLimitInfo($identifier = null) {
        if (!$identifier) {
            $identifier = $this->getClientIdentifier();
        }

        $key = "rate_limit:{$identifier}";
        $current_time = time();
        $window_start = $current_time - $this->config['window'];

        $cache_dir = __DIR__ . '/../cache/rate_limit/';
        $file_path = $cache_dir . md5($key) . '.json';
        
        $data = [];
        if (file_exists($file_path)) {
            $content = file_get_contents($file_path);
            $data = json_decode($content, true) ?: [];
        }

        // ลบข้อมูลเก่า
        $data = array_filter($data, function($timestamp) use ($window_start) {
            return $timestamp > $window_start;
        });

        $remaining = $this->config['max_requests'] - count($data);
        $reset_time = $current_time + $this->config['window'];

        return [
            'limit' => $this->config['max_requests'],
            'remaining' => max(0, $remaining),
            'reset' => $reset_time,
            'window' => $this->config['window']
        ];
    }

    /**
     * ล้างข้อมูล rate limit
     * @param string $identifier
     */
    public function clearRateLimit($identifier = null) {
        if (!$identifier) {
            $identifier = $this->getClientIdentifier();
        }

        $key = "rate_limit:{$identifier}";
        $cache_dir = __DIR__ . '/../cache/rate_limit/';
        $file_path = $cache_dir . md5($key) . '.json';
        
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
}

