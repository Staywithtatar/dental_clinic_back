<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../models/Dentist.php';

/**
 * Dentist Controller
 * จัดการข้อมูลทันตแพทย์
 */

class DentistController {
    private $dentistModel;
    private $sessionAuth;

    public function __construct() {
        $this->dentistModel = new Dentist();
        $this->sessionAuth = new SessionAuth();
    }

    /**
     * ดูทันตแพทย์ทั้งหมด
     * GET /api/dentists
     */
    public function index() {
        $user = $this->sessionAuth->requireDentistOrHeadDentistOrPatient();
        
        $dentists = $this->dentistModel->findActive();
        
        Response::success($dentists, 'Dentists retrieved successfully');
    }

    /**
     * ดูข้อมูลทันตแพทย์
     * GET /api/dentists/:id
     */
    public function show($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireDentistAccess($dentistId);
        
        $dentist = $this->dentistModel->findById($dentistId);
        
        if (!$dentist) {
            Response::notFound('Dentist not found');
        }

        // ดึงข้อมูลเพิ่มเติม
        $dentistWithPerformance = $this->dentistModel->findWithPerformance($dentistId);
        
        Response::success($dentistWithPerformance, 'Dentist information retrieved successfully');
    }

    /**
     * แก้ไขข้อมูลทันตแพทย์
     * PUT /api/dentists/:id
     */
    public function update($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireDentistAccess($dentistId);
        
        $dentist = $this->dentistModel->findById($dentistId);
        
        if (!$dentist) {
            Response::notFound('Dentist not found');
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'name' => 'min:2|max:100',
            'email' => 'email',
            'phone' => 'phone',
            'license_number' => 'min:5|max:50',
            'specialization' => 'max:100',
            'status' => 'in:active,inactive,on_leave'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ตรวจสอบการซ้ำของ email
        if (isset($data['email']) && $this->dentistModel->isEmailDuplicate($data['email'], $dentistId)) {
            Response::validationError(['email' => ['Email already exists']]);
        }

        // ตรวจสอบการซ้ำของ license number
        if (isset($data['license_number']) && $this->dentistModel->isLicenseDuplicate($data['license_number'], $dentistId)) {
            Response::validationError(['license_number' => ['License number already exists']]);
        }

        // อัปเดตข้อมูล
        $success = $this->dentistModel->update($dentistId, $data);
        
        if (!$success) {
            Response::serverError('Failed to update dentist information');
        }

        // ดึงข้อมูลที่อัปเดตแล้ว
        $updatedDentist = $this->dentistModel->findById($dentistId);
        
        Response::success($updatedDentist, 'Dentist information updated successfully');
    }

    /**
     * ดูนัดหมายของทันตแพทย์
     * GET /api/dentists/:id/appointments
     */
    public function appointments($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireDentistAccess($dentistId);
        
        $dentist = $this->dentistModel->findById($dentistId);
        
        if (!$dentist) {
            Response::notFound('Dentist not found');
        }

        $date = $_GET['date'] ?? null;
        
        if ($date) {
            $appointments = $this->dentistModel->findDailySchedule($dentistId, $date);
        } else {
            $appointments = $this->dentistModel->findUpcomingAppointments($dentistId, 30);
        }
        
        Response::success($appointments, 'Dentist appointments retrieved successfully');
    }

    /**
     * ดูสถิติการทำงานของทันตแพทย์
     * GET /api/dentists/:id/performance
     */
    public function performance($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireDentistAccess($dentistId);
        
        $dentist = $this->dentistModel->findById($dentistId);
        
        if (!$dentist) {
            Response::notFound('Dentist not found');
        }

        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        $monthlyStats = $this->dentistModel->findMonthlyStats($dentistId, $year, $month);
        $recentTreatments = $this->dentistModel->findRecentTreatments($dentistId, 10);
        
        $performance = [
            'monthly_stats' => $monthlyStats,
            'recent_treatments' => $recentTreatments
        ];
        
        Response::success($performance, 'Dentist performance retrieved successfully');
    }

    /**
     * ดูนัดหมายวันนี้ของทันตแพทย์
     * GET /api/dentists/:id/today
     */
    public function todayAppointments($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireDentistAccess($dentistId);
        
        $dentist = $this->dentistModel->findById($dentistId);
        
        if (!$dentist) {
            Response::notFound('Dentist not found');
        }

        $appointments = $this->dentistModel->findTodayAppointments($dentistId);
        
        Response::success($appointments, 'Today appointments retrieved successfully');
    }

    /**
     * ดูนัดหมายที่รอการยืนยัน
     * GET /api/dentists/:id/pending
     */
    public function pendingAppointments($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireDentistAccess($dentistId);
        
        $dentist = $this->dentistModel->findById($dentistId);
        
        if (!$dentist) {
            Response::notFound('Dentist not found');
        }

        $appointments = $this->dentistModel->findPendingAppointments($dentistId);
        
        Response::success($appointments, 'Pending appointments retrieved successfully');
    }

    /**
     * ค้นหาทันตแพทย์ที่ว่างในช่วงเวลาที่กำหนด
     * GET /api/dentists/available
     */
    public function available() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $date = $_GET['date'] ?? '';
        $time = $_GET['time'] ?? '';
        $duration = (int)($_GET['duration'] ?? 60);

        if (empty($date) || empty($time)) {
            Response::error('Date and time are required');
        }

        $availableDentists = $this->dentistModel->findAvailableDentists($date, $time, $duration);
        
        Response::success($availableDentists, 'Available dentists retrieved successfully');
    }

    /**
     * ดูทันตแพทย์ตาม specialization
     * GET /api/dentists/specialization/:specialization
     */
    public function bySpecialization($specialization) {
        $user = $this->sessionAuth->requireDentistOrHeadDentist();
        
        $dentists = $this->dentistModel->findBySpecialization($specialization);
        
        Response::success($dentists, 'Dentists by specialization retrieved successfully');
    }

    /**
     * ดูสถิติทันตแพทย์ทั้งหมด
     * GET /api/dentists/stats
     */
    public function stats() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $totalDentists = $this->dentistModel->count();
        $activeDentists = $this->dentistModel->count(['status' => 'active']);
        $inactiveDentists = $this->dentistModel->count(['status' => 'inactive']);
        $onLeaveDentists = $this->dentistModel->count(['status' => 'on_leave']);
        
        $stats = [
            'total_dentists' => $totalDentists,
            'active_dentists' => $activeDentists,
            'inactive_dentists' => $inactiveDentists,
            'on_leave_dentists' => $onLeaveDentists
        ];
        
        Response::success($stats, 'Dentist statistics retrieved successfully');
    }
}
