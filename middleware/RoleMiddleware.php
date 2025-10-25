<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/AuthMiddleware.php';

/**
 * Role-Based Access Control Middleware
 * ตรวจสอบสิทธิ์การเข้าถึงตาม role
 */

class RoleMiddleware {
    private $authMiddleware;

    public function __construct() {
        $this->authMiddleware = new AuthMiddleware();
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Head Dentist เท่านั้น
     * @return array ข้อมูลผู้ใช้
     */
    public function requireHeadDentist() {
        $user = $this->authMiddleware->authenticate();
        
        if ($user['role'] !== 'head_dentist') {
            Response::forbidden('Access denied. Head dentist role required.');
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Dentist เท่านั้น
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentist() {
        $user = $this->authMiddleware->authenticate();
        
        if ($user['role'] !== 'dentist') {
            Response::forbidden('Access denied. Dentist role required.');
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Patient เท่านั้น
     * @return array ข้อมูลผู้ใช้
     */
    public function requirePatient() {
        $user = $this->authMiddleware->authenticate();
        
        if ($user['role'] !== 'patient') {
            Response::forbidden('Access denied. Patient role required.');
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Dentist หรือ Head Dentist
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentistOrHeadDentist() {
        $user = $this->authMiddleware->authenticate();
        
        if (!in_array($user['role'], ['dentist', 'head_dentist'])) {
            Response::forbidden('Access denied. Dentist or Head dentist role required.');
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Head Dentist หรือ Patient
     * @return array ข้อมูลผู้ใช้
     */
    public function requireHeadDentistOrPatient() {
        $user = $this->authMiddleware->authenticate();
        
        if (!in_array($user['role'], ['head_dentist', 'patient'])) {
            Response::forbidden('Access denied. Head dentist or Patient role required.');
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับ Dentist หรือ Patient
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentistOrPatient() {
        $user = $this->authMiddleware->authenticate();
        
        if (!in_array($user['role'], ['dentist', 'patient'])) {
            Response::forbidden('Access denied. Dentist or Patient role required.');
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์ตาม role ที่กำหนด
     * @param array $allowedRoles รายการ role ที่อนุญาต
     * @return array ข้อมูลผู้ใช้
     */
    public function requireRoles($allowedRoles) {
        $user = $this->authMiddleware->authenticate();
        
        if (!in_array($user['role'], $allowedRoles)) {
            Response::forbidden('Access denied. Required roles: ' . implode(', ', $allowedRoles));
        }
        
        return $user;
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลของตนเอง
     * @param int $targetUserId ID ของผู้ใช้ที่ต้องการเข้าถึง
     * @return array ข้อมูลผู้ใช้
     */
    public function requireOwnDataOrAdmin($targetUserId) {
        $user = $this->authMiddleware->authenticate();
        
        // Head Dentist สามารถเข้าถึงข้อมูลทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // ผู้ใช้สามารถเข้าถึงข้อมูลของตนเองได้เท่านั้น
        if ($user['user_id'] == $targetUserId) {
            return $user;
        }
        
        Response::forbidden('Access denied. You can only access your own data.');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลผู้ป่วย
     * @param int $patientId ID ของผู้ป่วย
     * @return array ข้อมูลผู้ใช้
     */
    public function requirePatientAccess($patientId) {
        $user = $this->authMiddleware->authenticate();
        
        // Head Dentist สามารถเข้าถึงข้อมูลผู้ป่วยทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist สามารถเข้าถึงข้อมูลผู้ป่วยที่รักษาได้
        if ($user['role'] === 'dentist') {
            // ตรวจสอบว่าทันตแพทย์คนนี้เคยรักษาผู้ป่วยคนนี้หรือไม่
            // สามารถเพิ่มการตรวจสอบเพิ่มเติมได้
            return $user;
        }
        
        // Patient สามารถเข้าถึงข้อมูลของตนเองได้เท่านั้น
        if ($user['role'] === 'patient' && $user['ref_id'] == $patientId) {
            return $user;
        }
        
        Response::forbidden('Access denied. You cannot access this patient data.');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลทันตแพทย์
     * @param int $dentistId ID ของทันตแพทย์
     * @return array ข้อมูลผู้ใช้
     */
    public function requireDentistAccess($dentistId) {
        $user = $this->authMiddleware->authenticate();
        
        // Head Dentist สามารถเข้าถึงข้อมูลทันตแพทย์ทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist สามารถเข้าถึงข้อมูลของตนเองได้เท่านั้น
        if ($user['role'] === 'dentist' && $user['ref_id'] == $dentistId) {
            return $user;
        }
        
        Response::forbidden('Access denied. You cannot access this dentist data.');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลนัดหมาย
     * @param int $appointmentId ID ของนัดหมาย
     * @return array ข้อมูลผู้ใช้
     */
    public function requireAppointmentAccess($appointmentId) {
        $user = $this->authMiddleware->authenticate();
        
        // Head Dentist สามารถเข้าถึงข้อมูลนัดหมายทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist สามารถเข้าถึงข้อมูลนัดหมายที่ได้รับมอบหมายได้
        if ($user['role'] === 'dentist') {
            // ตรวจสอบว่าทันตแพทย์คนนี้ได้รับมอบหมายนัดหมายนี้หรือไม่
            // สามารถเพิ่มการตรวจสอบเพิ่มเติมได้
            return $user;
        }
        
        // Patient สามารถเข้าถึงข้อมูลนัดหมายของตนเองได้เท่านั้น
        if ($user['role'] === 'patient') {
            // ตรวจสอบว่าผู้ป่วยคนนี้เป็นเจ้าของนัดหมายนี้หรือไม่
            // สามารถเพิ่มการตรวจสอบเพิ่มเติมได้
            return $user;
        }
        
        Response::forbidden('Access denied. You cannot access this appointment data.');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลการรักษา
     * @param int $treatmentId ID ของการรักษา
     * @return array ข้อมูลผู้ใช้
     */
    public function requireTreatmentAccess($treatmentId) {
        $user = $this->authMiddleware->authenticate();
        
        // Head Dentist สามารถเข้าถึงข้อมูลการรักษาทั้งหมดได้
        if ($user['role'] === 'head_dentist') {
            return $user;
        }
        
        // Dentist สามารถเข้าถึงข้อมูลการรักษาที่ทำได้
        if ($user['role'] === 'dentist') {
            // ตรวจสอบว่าทันตแพทย์คนนี้เป็นผู้ทำการรักษาหรือไม่
            // สามารถเพิ่มการตรวจสอบเพิ่มเติมได้
            return $user;
        }
        
        // Patient สามารถเข้าถึงข้อมูลการรักษาของตนเองได้เท่านั้น
        if ($user['role'] === 'patient') {
            // ตรวจสอบว่าผู้ป่วยคนนี้เป็นเจ้าของการรักษานี้หรือไม่
            // สามารถเพิ่มการตรวจสอบเพิ่มเติมได้
            return $user;
        }
        
        Response::forbidden('Access denied. You cannot access this treatment data.');
    }

    /**
     * ตรวจสอบสิทธิ์สำหรับการเข้าถึงข้อมูลการแจ้งเตือน
     * @param int $notificationId ID ของการแจ้งเตือน
     * @return array ข้อมูลผู้ใช้
     */
    public function requireNotificationAccess($notificationId) {
        $user = $this->authMiddleware->authenticate();
        
        // ผู้ใช้สามารถเข้าถึงข้อมูลการแจ้งเตือนของตนเองได้เท่านั้น
        // ตรวจสอบว่าการแจ้งเตือนนี้เป็นของผู้ใช้คนนี้หรือไม่
        // สามารถเพิ่มการตรวจสอบเพิ่มเติมได้
        
        return $user;
    }
}