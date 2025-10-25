<?php

require_once __DIR__ . '/../utils/JWTHandler.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../models/User.php';

/**
 * Authentication Middleware
 * ตรวจสอบการยืนยันตัวตน
 */

class AuthMiddleware {
    private $jwtHandler;
    private $userModel;

    public function __construct() {
        $this->jwtHandler = new JWTHandler();
        $this->userModel = new User();
    }

    /**
     * ตรวจสอบ JWT token
     * @return array|null ข้อมูลผู้ใช้หรือ null ถ้าไม่ผ่านการตรวจสอบ
     */
    public function authenticate() {
        $token = JWTHandler::getBearerToken();
        
        if (!$token) {
            Response::unauthorized('Token is required');
        }

        $payload = $this->jwtHandler->validateToken($token);
        
        if (!$payload) {
            Response::unauthorized('Invalid or expired token');
        }

        // ตรวจสอบว่าเป็น access token
        if (!$this->jwtHandler->isAccessToken($token)) {
            Response::unauthorized('Invalid token type');
        }

        // ตรวจสอบข้อมูลผู้ใช้ในฐานข้อมูล
        $user = $this->userModel->findById($payload['user_id']);
        
        if (!$user) {
            Response::unauthorized('User not found');
        }

        if (!$user['is_active']) {
            Response::unauthorized('User account is inactive');
        }

        return [
            'user_id' => $user['id'],
            'role' => $user['role'],
            'ref_id' => $user['ref_id'],
            'username' => $user['username'],
            'email' => $user['email']
        ];
    }

    /**
     * ตรวจสอบการยืนยันตัวตนและส่งข้อมูลผู้ใช้กลับ
     * @return array ข้อมูลผู้ใช้
     */
    public function getAuthenticatedUser() {
        return $this->authenticate();
    }

    /**
     * ตรวจสอบการยืนยันตัวตนแบบ optional (ไม่บังคับ)
     * @return array|null ข้อมูลผู้ใช้หรือ null
     */
    public function getOptionalAuthenticatedUser() {
        $token = JWTHandler::getBearerToken();
        
        if (!$token) {
            return null;
        }

        $payload = $this->jwtHandler->validateToken($token);
        
        if (!$payload || !$this->jwtHandler->isAccessToken($token)) {
            return null;
        }

        $user = $this->userModel->findById($payload['user_id']);
        
        if (!$user || !$user['is_active']) {
            return null;
        }

        return [
            'user_id' => $user['id'],
            'role' => $user['role'],
            'ref_id' => $user['ref_id'],
            'username' => $user['username'],
            'email' => $user['email']
        ];
    }

    /**
     * ตรวจสอบ refresh token
     * @return array|null ข้อมูลผู้ใช้หรือ null
     */
    public function authenticateRefreshToken() {
        $token = JWTHandler::getBearerToken();
        
        if (!$token) {
            Response::unauthorized('Refresh token is required');
        }

        $payload = $this->jwtHandler->validateToken($token);
        
        if (!$payload) {
            Response::unauthorized('Invalid or expired refresh token');
        }

        // ตรวจสอบว่าเป็น refresh token
        if (!$this->jwtHandler->isRefreshToken($token)) {
            Response::unauthorized('Invalid token type');
        }

        // ตรวจสอบข้อมูลผู้ใช้ในฐานข้อมูล
        $user = $this->userModel->findById($payload['user_id']);
        
        if (!$user || !$user['is_active']) {
            Response::unauthorized('User not found or inactive');
        }

        return [
            'user_id' => $user['id'],
            'role' => $user['role'],
            'ref_id' => $user['ref_id']
        ];
    }

    /**
     * ตรวจสอบการยืนยันตัวตนและอัปเดตเวลาล็อกอิน
     * @return array ข้อมูลผู้ใช้
     */
    public function authenticateAndUpdateLogin() {
        $user = $this->authenticate();
        
        // อัปเดตเวลาล็อกอินล่าสุด
        $this->userModel->updateLastLogin($user['user_id']);
        
        return $user;
    }

    /**
     * ตรวจสอบการยืนยันตัวตนสำหรับ API ที่ต้องการเฉพาะผู้ใช้ที่ล็อกอิน
     * @return array ข้อมูลผู้ใช้
     */
    public function requireAuth() {
        return $this->authenticate();
    }

    /**
     * ตรวจสอบการยืนยันตัวตนสำหรับ API ที่ต้องการเฉพาะผู้ใช้ที่ล็อกอินและอัปเดตเวลาล็อกอิน
     * @return array ข้อมูลผู้ใช้
     */
    public function requireAuthAndUpdateLogin() {
        return $this->authenticateAndUpdateLogin();
    }
}