<?php

require_once __DIR__ . '/JWTHandler.php';
require_once __DIR__ . '/Response.php';
require_once __DIR__ . '/../models/User.php';

/**
 * Session-based Authentication Handler
 * จัดการการยืนยันตัวตนด้วย JWT Token
 */

class SessionAuth {
    private $jwtHandler;
    private $userModel;

    public function __construct() {
        $this->jwtHandler = new JWTHandler();
        $this->userModel = new User();
        
        // เริ่ม session ถ้ายังไม่ได้เริ่ม และไม่ใช่ CLI mode
        if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
            session_start();
        }
    }

    /**
     * เข้าสู่ระบบ
     * @param string $username
     * @param string $password
     * @return array|false ข้อมูลผู้ใช้หรือ false ถ้าไม่สำเร็จ
     */
    public function login($username, $password) {
        // ค้นหาผู้ใช้
        $user = $this->userModel->findByUsername($username);
        
        if (!$user) {
            return false;
        }

        // ตรวจสอบรหัสผ่าน
        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            return false;
        }

        // ตรวจสอบสถานะผู้ใช้
        if (!$user['is_active']) {
            return false;
        }

        // อัปเดตเวลาล็อกอินล่าสุด
        $this->userModel->updateLastLogin($user['id']);

        // สร้าง JWT token
        $payload = [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'ref_id' => $user['ref_id']
        ];

        $accessToken = $this->jwtHandler->generateAccessToken($payload);
        $refreshToken = $this->jwtHandler->generateRefreshToken($payload);

        // เก็บข้อมูลใน session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['ref_id'] = $user['ref_id'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['access_token'] = $accessToken;
        $_SESSION['refresh_token'] = $refreshToken;

        return [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'ref_id' => $user['ref_id'],
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken
        ];
    }

    /**
     * ออกจากระบบ
     */
    public function logout() {
        // ลบข้อมูล session
        $_SESSION = array();
        
        // ลบ session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // ทำลาย session
        session_destroy();
        
        return true;
    }

    /**
     * ตรวจสอบการล็อกอิน
     * @return array|false ข้อมูลผู้ใช้หรือ false ถ้าไม่ได้ล็อกอิน
     */
    public function checkAuth() {
        if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
            return false;
        }

        // ตรวจสอบว่า session ยังไม่หมดอายุ (24 ชั่วโมง)
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 86400) {
            $this->logout();
            return false;
        }

        return [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role'],
            'ref_id' => $_SESSION['ref_id']
        ];
    }

    /**
     * ตรวจสอบการล็อกอินและส่งข้อมูลผู้ใช้กลับ
     * @return array ข้อมูลผู้ใช้
     */
    public function getAuthenticatedUser() {
        // ตรวจสอบ JWT token ก่อน
        $token = JWTHandler::getBearerToken();
        
        if ($token) {
            $payload = $this->jwtHandler->validateToken($token);
            
            if ($payload && $this->jwtHandler->isAccessToken($token)) {
                $user = $this->userModel->findById($payload['user_id']);
                
                if ($user && $user['is_active']) {
                    return [
                        'user_id' => $user['id'],
                        'username' => $user['username'],
                        'email' => $user['email'],
                        'role' => $user['role'],
                        'ref_id' => $user['ref_id']
                    ];
                }
            }
        }

        // ถ้าไม่มี JWT token ให้ใช้ session
        $user = $this->checkAuth();
        
        if ($user) {
            return $user;
        }

        Response::unauthorized('Authentication required');
    }

    /**
     * ตรวจสอบการล็อกอินแบบ optional
     * @return array|null ข้อมูลผู้ใช้หรือ null
     */
    public function getOptionalAuthenticatedUser() {
        $user = $this->checkAuth();
        return $user ? $user : null;
    }

    /**
     * ตรวจสอบสิทธิ์ตาม role
     * @param array $allowedRoles
     * @return array ข้อมูลผู้ใช้
     */
    public function requireRoles($allowedRoles) {
        $user = $this->getAuthenticatedUser();
        
        if (!in_array($user['role'], $allowedRoles)) {
            Response::forbidden('Access denied. Required roles: ' . implode(', ', $allowedRoles));
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Head Dentist เท่านั้น
     * @return array ข้อมูลผู้ใช้
     */
    public function requireHeadDentist() {
        return $this->requireRoles(['head_dentist']);
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Dentist เท่านั้น
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentist() {
        return $this->requireRoles(['dentist']);
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Patient เท่านั้น
     * @return array ข้อมูลผู้ใช้
     */
    public function requirePatient() {
        return $this->requireRoles(['patient']);
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Dentist หรือ Head Dentist
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentistOrHeadDentist() {
        return $this->requireRoles(['dentist', 'head_dentist']);
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Dentist, Head Dentist หรือ Patient (สำหรับการจองนัดหมาย)
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentistOrHeadDentistOrPatient() {
        return $this->requireRoles(['dentist', 'head_dentist', 'patient']);
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลของตนเอง
     * @param int $targetUserId ID ของผู้ใช้ที่ต้องการเข้าถึง
     * @return array ข้อมูลผู้ใช้
     */
    public function requireOwnDataOrAdmin($targetUserId) {
        $user = $this->getAuthenticatedUser();
        
        // Head Dentist สามารถเข้าถึงข้อมูลทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // ผู้ใช้สามารถเข้าถึงข้อมูลของตนเองได้เท่านั้น
        if ($user['user_id'] == $targetUserId) {
            return $user;
        }
        
        Response::forbidden('คุณสามารถเข้าถึงข้อมูลของตนเองได้เท่านั้น');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลผู้ป่วย
     * @param int $patientId ID ของผู้ป่วย
     * @return array ข้อมูลผู้ใช้
     */
    public function requirePatientAccess($patientId) {
        $user = $this->getAuthenticatedUser();
        
        // Head Dentist สามารถเข้าถึงข้อมูลผู้ป่วยทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist สามารถเข้าถึงข้อมูลผู้ป่วยที่รักษาได้
        if ($user['role'] === 'dentist') {
            return $user;
        }
        
        // Patient สามารถเข้าถึงข้อมูลของตนเองได้เท่านั้น
        if ($user['role'] === 'patient' && $user['ref_id'] == $patientId) {
            return $user;
        }
        
        Response::forbidden('คุณไม่มีสิทธิ์เข้าถึงข้อมูลผู้ป่วยนี้');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลทันตแพทย์
     * @param int $dentistId ID ของทันตแพทย์
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentistAccess($dentistId) {
        $user = $this->getAuthenticatedUser();
        
        // Head Dentist สามารถเข้าถึงข้อมูลทันตแพทย์ทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist สามารถเข้าถึงข้อมูลของตนเองได้เท่านั้น
        if ($user['role'] === 'dentist' && $user['ref_id'] == $dentistId) {
            return $user;
        }
        
        Response::forbidden('คุณไม่มีสิทธิ์เข้าถึงข้อมูลทันตแพทย์นี้');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลนัดหมาย
     * @param int $appointmentId ID ของนัดหมาย
     * @return array ข้อมูลผู้ใช้
     */
    public function requireAppointmentAccess($appointmentId) {
        $user = $this->getAuthenticatedUser();
        
        // Head Dentist สามารถเข้าถึงข้อมูลนัดหมายทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist และ Patient สามารถเข้าถึงได้
        if (in_array($user['role'], ['dentist', 'patient'])) {
            return $user;
        }
        
        Response::forbidden('คุณไม่มีสิทธิ์เข้าถึงข้อมูลนัดหมายนี้');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลการรักษา
     * @param int $treatmentId ID ของการรักษา
     * @return array ข้อมูลผู้ใช้
     */
    public function requireTreatmentAccess($treatmentId) {
        $user = $this->getAuthenticatedUser();
        
        // Head Dentist สามารถเข้าถึงข้อมูลการรักษาทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist และ Patient สามารถเข้าถึงได้
        if (in_array($user['role'], ['dentist', 'patient'])) {
            return $user;
        }
        
        Response::forbidden('คุณไม่มีสิทธิ์เข้าถึงข้อมูลการรักษานี้');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลการแจ้งเตือน
     * @param int $notificationId ID ของการแจ้งเตือน
     * @return array ข้อมูลผู้ใช้
     */
    public function requireNotificationAccess($notificationId) {
        $user = $this->getAuthenticatedUser();
        
        // ผู้ใช้สามารถเข้าถึงข้อมูลการแจ้งเตือนของตนเองได้เท่านั้น
        return $user;
    }

    /**
     * ตรวจสอบสถานะการล็อกอิน
     * @return array
     */
    public function getAuthStatus() {
        $user = $this->checkAuth();
        
        if ($user) {
            return [
                'authenticated' => true,
                'user' => $user
            ];
        } else {
            return [
                'authenticated' => false
            ];
        }
    }
}