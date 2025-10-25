<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../utils/JWTHandler.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Patient.php';

/**
 * Authentication Controller
 * จัดการการยืนยันตัวตนและการลงทะเบียน
 */

class AuthController {
    private $userModel;
    private $patientModel;
    private $sessionAuth;
    private $jwtHandler;

    public function __construct() {
        $this->userModel = new User();
        $this->patientModel = new Patient();
        $this->sessionAuth = new SessionAuth();
        $this->jwtHandler = new JWTHandler();
    }

    /**
     * ลงทะเบียนผู้ป่วยใหม่
     * POST /api/auth/register
     */
    public function register() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'username' => 'required|min:3|max:50',
            'email' => 'required|email',
            'password' => 'required|min:8',
            'name' => 'required|min:2|max:100',
            'phone' => 'required|phone',
            'date_of_birth' => 'date',
            'gender' => 'in:male,female,other',
            'address' => 'max:500',
            'medical_history' => 'max:1000'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ตรวจสอบรหัสผ่าน
        $passwordErrors = Validator::validatePassword($data['password']);
        if (!empty($passwordErrors)) {
            Response::validationError(['password' => $passwordErrors]);
        }

        // ตรวจสอบการซ้ำของ username และ email
        $duplicates = $this->userModel->checkDuplicateCredentials($data['username'], $data['email']);
        if (!empty($duplicates)) {
            $duplicateErrors = [];
            foreach ($duplicates as $duplicate) {
                if ($duplicate['username'] === $data['username']) {
                    $duplicateErrors['username'] = ['Username already exists'];
                }
                if ($duplicate['email'] === $data['email']) {
                    $duplicateErrors['email'] = ['Email already exists'];
                }
            }
            Response::validationError($duplicateErrors);
        }

        // ตรวจสอบการซ้ำของ email ในตาราง patient
        if ($this->patientModel->isEmailDuplicate($data['email'])) {
            Response::validationError(['email' => ['Email already exists']]);
        }

        try {
            // เริ่ม transaction
            $this->userModel->beginTransaction();

            // สร้างผู้ป่วยใหม่
            $patientData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'address' => $data['address'] ?? null,
                'medical_history' => $data['medical_history'] ?? null
            ];

            $patientId = $this->patientModel->create($patientData);

            // สร้างผู้ใช้ใหม่
            $userData = [
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'patient',
                'ref_id' => $patientId,
                'is_active' => 1
            ];

            $userId = $this->userModel->createUser($userData);

            // commit transaction
            $this->userModel->commit();

            Response::success([
                'user' => [
                    'id' => $userId,
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'role' => 'patient',
                    'ref_id' => $patientId
                ]
            ], 'Registration successful', 201);

        } catch (Exception $e) {
            $this->userModel->rollback();
            error_log("Registration error: " . $e->getMessage());
            Response::serverError('Registration failed');
        }
    }

    /**
     * เข้าสู่ระบบ
     * POST /api/auth/login
     */
    public function login() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'username' => 'required',
            'password' => 'required'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ค้นหาผู้ใช้
        $user = $this->userModel->findByUsername($data['username']);
        
        if (!$user) {
            Response::error('Invalid credentials', null, 401);
        }

        // ตรวจสอบรหัสผ่าน
        if (!$this->userModel->verifyPassword($data['password'], $user['password'])) {
            Response::error('Invalid credentials', null, 401);
        }

        // ตรวจสอบสถานะผู้ใช้
        if (!$user['is_active']) {
            Response::error('Account is inactive', null, 401);
        }

        // สร้าง JWT tokens
        $payload = [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'ref_id' => $user['ref_id']
        ];

        $accessToken = $this->jwtHandler->generateAccessToken($payload);
        $refreshToken = $this->jwtHandler->generateRefreshToken($payload);

        // อัปเดตเวลาล็อกอินล่าสุด
        $this->userModel->updateLastLogin($user['id']);

        // ดึงข้อมูลผู้ใช้พร้อมรายละเอียด
        $userDetails = $this->userModel->findUserWithDetails($user['id']);

        Response::success([
            'user' => $userDetails,
            'tokens' => [
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'token_type' => 'Bearer',
                'expires_in' => 86400 // 24 hours
            ]
        ], 'Login successful');
    }

    /**
     * ออกจากระบบ
     * POST /api/auth/logout
     */
    public function logout() {
        $user = $this->sessionAuth->getAuthenticatedUser();
        
        // ในระบบ JWT ไม่จำเป็นต้องทำอะไรเพิ่มเติม
        // แต่สามารถเพิ่ม blacklist token ได้ถ้าต้องการ
        
        Response::success(null, 'Logout successful');
    }

    /**
     * ตรวจสอบสถานะการล็อกอิน
     * GET /api/auth/check
     */
    public function checkAuth() {
        $user = $this->sessionAuth->getAuthenticatedUser();
        
        Response::success([
            'authenticated' => true,
            'user' => $user
        ], 'Authentication status checked');
    }

    /**
     * ดูข้อมูลผู้ใช้ปัจจุบัน
     * GET /api/auth/me
     */
    public function me() {
        $user = $this->sessionAuth->getAuthenticatedUser();
        
        // ดึงข้อมูลเพิ่มเติมตาม role
        $userDetails = $this->userModel->findUserWithDetails($user['user_id']);
        
        Response::success([
            'user' => $userDetails
        ], 'User information retrieved successfully');
    }

    /**
     * เปลี่ยนรหัสผ่าน
     * PUT /api/auth/change-password
     */
    public function changePassword() {
        $user = $this->sessionAuth->getAuthenticatedUser();
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'current_password' => 'required',
            'new_password' => 'required|min:8'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ตรวจสอบรหัสผ่านใหม่
        $passwordErrors = Validator::validatePassword($data['new_password']);
        if (!empty($passwordErrors)) {
            Response::validationError(['new_password' => $passwordErrors]);
        }

        // ดึงข้อมูลผู้ใช้ปัจจุบัน
        $currentUser = $this->userModel->findById($user['user_id']);
        
        // ตรวจสอบรหัสผ่านปัจจุบัน
        if (!$this->userModel->verifyPassword($data['current_password'], $currentUser['password'])) {
            Response::error('Current password is incorrect', null, 401);
        }

        // อัปเดตรหัสผ่านใหม่
        $success = $this->userModel->updatePassword($user['user_id'], $data['new_password']);
        
        if (!$success) {
            Response::serverError('Failed to update password');
        }

        Response::success(null, 'Password updated successfully');
    }

    /**
     * รีเฟรช token
     * POST /api/auth/refresh
     */
    public function refreshToken() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['refresh_token'])) {
            Response::error('Refresh token is required');
        }

        $refreshToken = $input['refresh_token'];
        
        // ตรวจสอบ refresh token
        $payload = $this->jwtHandler->validateToken($refreshToken);
        
        if (!$payload || !$this->jwtHandler->isRefreshToken($refreshToken)) {
            Response::error('Invalid or expired refresh token', null, 401);
        }

        // ตรวจสอบข้อมูลผู้ใช้ในฐานข้อมูล
        $user = $this->userModel->findById($payload['user_id']);
        
        if (!$user || !$user['is_active']) {
            Response::error('User not found or inactive', null, 401);
        }

        // สร้าง access token ใหม่
        $newPayload = [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'ref_id' => $user['ref_id']
        ];

        $accessToken = $this->jwtHandler->generateAccessToken($newPayload);

        Response::success([
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => 86400 // 24 hours
        ], 'Token refreshed successfully');
    }
}