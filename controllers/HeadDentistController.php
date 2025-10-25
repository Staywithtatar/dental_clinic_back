<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../models/HeadDentist.php';

/**
 * Head Dentist Controller
 * จัดการข้อมูลหัวหน้าทันตแพทย์
 */

class HeadDentistController {
    private $headDentistModel;
    private $sessionAuth;

    public function __construct() {
        $this->headDentistModel = new HeadDentist();
        $this->sessionAuth = new SessionAuth();
    }

    /**
     * ดึงสถิติสำหรับ dashboard
     * GET /api/dashboard/stats
     */
    public function dashboardStats() {
        // ตรวจสอบสิทธิ์การเข้าถึง (optional สำหรับการทดสอบ)
        $user = $this->sessionAuth->getOptionalAuthenticatedUser();
        
        try {
            // ดึงสถิติต่างๆ
            $stats = [
                'totalAppointments' => $this->headDentistModel->getTotalAppointments(),
                'pendingAppointments' => $this->headDentistModel->getPendingAppointments(),
                'completedAppointments' => $this->headDentistModel->getCompletedAppointments(),
                'totalPatients' => $this->headDentistModel->getTotalPatients(),
                'totalDentists' => $this->headDentistModel->getTotalDentists(),
                'totalRevenue' => $this->headDentistModel->getTotalRevenue(),
                'todayAppointments' => $this->headDentistModel->getTodayAppointments(),
            ];
            
            Response::success($stats, 'Dashboard statistics retrieved successfully');
        } catch (Exception $e) {
            Response::error('Failed to retrieve dashboard statistics: ' . $e->getMessage());
        }
    }

    /**
     * ดึงกิจกรรมล่าสุดสำหรับ dashboard
     * GET /api/dashboard/recent-activity
     */
    public function recentActivity() {
        // ตรวจสอบสิทธิ์การเข้าถึง (optional สำหรับการทดสอบ)
        $user = $this->sessionAuth->getOptionalAuthenticatedUser();
        
        try {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $activities = $this->headDentistModel->getRecentActivity($limit);
            
            Response::success($activities, 'Recent activities retrieved successfully');
        } catch (Exception $e) {
            Response::error('Failed to retrieve recent activities: ' . $e->getMessage());
        }
    }

    /**
     * แก้ไขข้อมูลหัวหน้าทันตแพทย์
     * PUT /api/head-dentists/:id
     */
    public function update($id) {
        $headDentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireHeadDentist();
        
        $headDentist = $this->headDentistModel->findById($headDentistId);
        
        if (!$headDentist) {
            Response::notFound('Head dentist not found');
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
            'license_number' => 'min:5|max:50'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ตรวจสอบการซ้ำของ email
        if (isset($data['email']) && $this->headDentistModel->isEmailDuplicate($data['email'], $headDentistId)) {
            Response::validationError(['email' => ['Email already exists']]);
        }

        // ตรวจสอบการซ้ำของ license number
        if (isset($data['license_number']) && $this->headDentistModel->isLicenseDuplicate($data['license_number'], $headDentistId)) {
            Response::validationError(['license_number' => ['License number already exists']]);
        }

        // อัปเดตข้อมูล
        $success = $this->headDentistModel->update($headDentistId, $data);
        
        if (!$success) {
            Response::serverError('Failed to update head dentist information');
        }

        // ดึงข้อมูลที่อัปเดตแล้ว
        $updatedHeadDentist = $this->headDentistModel->findById($headDentistId);
        
        Response::success($updatedHeadDentist, 'Head dentist information updated successfully');
    }

    /**
     * ดูนัดหมายที่รอมอบหมาย
     * GET /api/head-dentists/pending-assignments
     */
    public function pendingAssignments() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $appointments = $this->headDentistModel->findPendingAssignments();
        
        Response::success($appointments, 'Pending assignments retrieved successfully');
    }

    /**
     * ดูนัดหมายที่มอบหมายแล้วแต่ยังไม่ยืนยัน
     * GET /api/head-dentists/unconfirmed-assignments
     */
    public function unconfirmedAssignments() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $appointments = $this->headDentistModel->findUnconfirmedAssignments();
        
        Response::success($appointments, 'Unconfirmed assignments retrieved successfully');
    }

    /**
     * ดูสถิติการมอบหมายงานรายเดือน
     * GET /api/head-dentists/monthly-stats
     */
    public function monthlyStats() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        $monthlyStats = $this->headDentistModel->findMonthlyAssignmentStats($user['ref_id'], $year, $month);
        
        Response::success($monthlyStats, 'Monthly assignment statistics retrieved successfully');
    }

    /**
     * ดูสถิติการทำงานของทันตแพทย์ทั้งหมด
     * GET /api/head-dentists/dentist-performance
     */
    public function dentistPerformance() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $performance = $this->headDentistModel->findAllDentistPerformance();
        
        Response::success($performance, 'Dentist performance statistics retrieved successfully');
    }

    /**
     * ดูสถิติรายได้รายเดือน
     * GET /api/head-dentists/monthly-revenue
     */
    public function monthlyRevenue() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        $revenue = $this->headDentistModel->findMonthlyRevenue($year, $month);
        
        Response::success($revenue, 'Monthly revenue statistics retrieved successfully');
    }

    /**
     * ดูสถิติผู้ป่วยรายเดือน
     * GET /api/head-dentists/monthly-patient-stats
     */
    public function monthlyPatientStats() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        $patientStats = $this->headDentistModel->findMonthlyPatientStats($year, $month);
        
        Response::success($patientStats, 'Monthly patient statistics retrieved successfully');
    }

    /**
     * ดูนัดหมายที่ใกล้หมดอายุ
     * GET /api/head-dentists/expiring-assignments
     */
    public function expiringAssignments() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $days = (int)($_GET['days'] ?? 3);
        $appointments = $this->headDentistModel->findExpiringAssignments($days);
        
        Response::success($appointments, 'Expiring assignments retrieved successfully');
    }

    /**
     * ดูสถิติการใช้งานบริการ
     * GET /api/head-dentists/service-usage-stats
     */
    public function serviceUsageStats() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        $serviceStats = $this->headDentistModel->findServiceUsageStats($year, $month);
        
        Response::success($serviceStats, 'Service usage statistics retrieved successfully');
    }

    /**
     * ดู Dashboard หัวหน้าทันตแพทย์
     * GET /api/head-dentists/dashboard
     */
    public function dashboard() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $currentYear = date('Y');
        $currentMonth = date('n');
        
        // ดึงข้อมูลสถิติต่างๆ
        $monthlyStats = $this->headDentistModel->findMonthlyAssignmentStats($user['ref_id'], $currentYear, $currentMonth);
        $monthlyRevenue = $this->headDentistModel->findMonthlyRevenue($currentYear, $currentMonth);
        $monthlyPatientStats = $this->headDentistModel->findMonthlyPatientStats($currentYear, $currentMonth);
        $pendingAssignments = $this->headDentistModel->findPendingAssignments();
        $unconfirmedAssignments = $this->headDentistModel->findUnconfirmedAssignments();
        $expiringAssignments = $this->headDentistModel->findExpiringAssignments(3);
        
        $dashboard = [
            'monthly_stats' => $monthlyStats,
            'monthly_revenue' => $monthlyRevenue,
            'monthly_patient_stats' => $monthlyPatientStats,
            'pending_assignments_count' => count($pendingAssignments),
            'unconfirmed_assignments_count' => count($unconfirmedAssignments),
            'expiring_assignments_count' => count($expiringAssignments),
            'pending_assignments' => array_slice($pendingAssignments, 0, 5),
            'unconfirmed_assignments' => array_slice($unconfirmedAssignments, 0, 5),
            'expiring_assignments' => array_slice($expiringAssignments, 0, 5)
        ];
        
        Response::success($dashboard, 'Head dentist dashboard retrieved successfully');
    }
}
