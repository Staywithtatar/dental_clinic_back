<?php

/**
 * JWT Token Handler
 * จัดการ JWT tokens สำหรับ authentication
 */

class JWTHandler {
    private $secret_key;
    private $algorithm = 'HS256';
    private $access_token_expire = 86400; // 24 hours
    private $refresh_token_expire = 604800; // 7 days

    public function __construct($secret_key = null) {
        if ($secret_key === null) {
            // Load config and get JWT secret
            require_once __DIR__ . '/../config/config.php';
            Config::load();
            $secret_key = Config::getJWTSecret();
        }
        $this->secret_key = $secret_key;
    }

    /**
     * สร้าง access token
     * @param array $payload ข้อมูลที่จะเก็บใน token
     * @return string JWT token
     */
    public function generateAccessToken($payload) {
        $payload['exp'] = time() + $this->access_token_expire;
        $payload['iat'] = time();
        $payload['type'] = 'access';
        
        return $this->encode($payload);
    }

    /**
     * สร้าง refresh token
     * @param array $payload ข้อมูลที่จะเก็บใน token
     * @return string JWT token
     */
    public function generateRefreshToken($payload) {
        $payload['exp'] = time() + $this->refresh_token_expire;
        $payload['iat'] = time();
        $payload['type'] = 'refresh';
        
        return $this->encode($payload);
    }

    /**
     * ตรวจสอบและถอดรหัส token
     * @param string $token JWT token
     * @return array|false ข้อมูลใน token หรือ false ถ้าไม่ถูกต้อง
     */
    public function validateToken($token) {
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return false;
            }

            $header = $this->base64UrlDecode($parts[0]);
            $payload = $this->base64UrlDecode($parts[1]);
            $signature = $parts[2];

            $header = json_decode($header, true);
            $payload = json_decode($payload, true);

            if (!$header || !$payload) {
                return false;
            }

            // ตรวจสอบ signature
            $expected_signature = $this->base64UrlEncode(
                hash_hmac('sha256', $parts[0] . '.' . $parts[1], $this->secret_key, true)
            );

            if (!hash_equals($signature, $expected_signature)) {
                return false;
            }

            // ตรวจสอบเวลาหมดอายุ
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                return false;
            }

            return $payload;

        } catch (Exception $e) {
            error_log("JWT validation error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * ถอดรหัส token โดยไม่ตรวจสอบเวลา
     * @param string $token JWT token
     * @return array|false ข้อมูลใน token หรือ false ถ้าไม่ถูกต้อง
     */
    public function decodeToken($token) {
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return false;
            }

            $payload = $this->base64UrlDecode($parts[1]);
            $payload = json_decode($payload, true);

            return $payload ?: false;

        } catch (Exception $e) {
            error_log("JWT decode error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * เข้ารหัส payload เป็น JWT
     * @param array $payload
     * @return string JWT token
     */
    private function encode($payload) {
        $header = [
            'typ' => 'JWT',
            'alg' => $this->algorithm
        ];

        $header_encoded = $this->base64UrlEncode(json_encode($header));
        $payload_encoded = $this->base64UrlEncode(json_encode($payload));

        $signature = hash_hmac('sha256', $header_encoded . '.' . $payload_encoded, $this->secret_key, true);
        $signature_encoded = $this->base64UrlEncode($signature);

        return $header_encoded . '.' . $payload_encoded . '.' . $signature_encoded;
    }

    /**
     * Base64 URL encode
     * @param string $data
     * @return string
     */
    private function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     * @param string $data
     * @return string
     */
    private function base64UrlDecode($data) {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }

    /**
     * สร้าง secret key
     * @return string
     */
    private function generateSecretKey() {
        return bin2hex(random_bytes(32));
    }

    /**
     * ดึง token จาก Authorization header
     * @return string|null
     */
    public static function getBearerToken() {
        // Try to get headers using getallheaders() first
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } else {
            // Fallback for CLI or when getallheaders() is not available
            $headers = [];
            foreach ($_SERVER as $key => $value) {
                if (strpos($key, 'HTTP_') === 0) {
                    $header_name = str_replace('_', '-', substr($key, 5));
                    $headers[$header_name] = $value;
                }
            }
        }
        
        if (isset($headers['Authorization'])) {
            $auth_header = $headers['Authorization'];
            if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }

    /**
     * ดึงข้อมูลผู้ใช้จาก token
     * @param string $token
     * @return array|null
     */
    public function getUserFromToken($token) {
        $payload = $this->validateToken($token);
        
        if ($payload && isset($payload['user_id'], $payload['role'], $payload['ref_id'])) {
            return [
                'user_id' => $payload['user_id'],
                'role' => $payload['role'],
                'ref_id' => $payload['ref_id']
            ];
        }
        
        return null;
    }

    /**
     * ตรวจสอบว่า token เป็น access token หรือไม่
     * @param string $token
     * @return bool
     */
    public function isAccessToken($token) {
        $payload = $this->validateToken($token);
        return $payload && isset($payload['type']) && $payload['type'] === 'access';
    }

    /**
     * ตรวจสอบว่า token เป็น refresh token หรือไม่
     * @param string $token
     * @return bool
     */
    public function isRefreshToken($token) {
        $payload = $this->validateToken($token);
        return $payload && isset($payload['type']) && $payload['type'] === 'refresh';
    }
}











