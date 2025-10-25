<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../models/TreatmentHistory.php';

/**
 * Treatment Controller
 * จัดการข้อมูลประวัติการรักษา
 */

class TreatmentController {
    private $treatmentModel;
    private $sessionAuth;
    private $roleMiddleware;

    public function __construct() {
        $this->treatmentModel = new TreatmentHistory();
        $this->sessionAuth = new SessionAuth();
        $this->roleMiddleware = new RoleMiddleware();
    }

    /**
     * ดูประวัติการรักษาทั้งหมด
     * GET /api/treatments
     */
    public function index() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $offset = ($page - 1) * $limit;

        // ตรวจสอบการกรองตาม role
        $filters = [];
        
        if ($user['role'] === 'patient') {
            $filters['patient_id'] = $user['ref_id'];
        } elseif ($user['role'] === 'dentist') {
            $filters['dentist_id'] = $user['ref_id'];
        }
        
        // เพิ่มการกรองอื่นๆ
        if (!empty($_GET['patient_id'])) {
            $filters['patient_id'] = $_GET['patient_id'];
        }
        if (!empty($_GET['dentist_id'])) {
            $filters['dentist_id'] = $_GET['dentist_id'];
        }
        if (!empty($_GET['service_id'])) {
            $filters['service_id'] = $_GET['service_id'];
        }
        if (!empty($_GET['date_from'])) {
            $filters['date_from'] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $filters['date_to'] = $_GET['date_to'];
        }
        if (!empty($_GET['patient_name'])) {
            $filters['patient_name'] = $_GET['patient_name'];
        }
        if (!empty($_GET['dentist_name'])) {
            $filters['dentist_name'] = $_GET['dentist_name'];
        }

        $treatments = $this->treatmentModel->search($filters, $limit, $offset);
        
        Response::success($treatments, 'Treatment history retrieved successfully');
    }

    /**
     * ดูรายละเอียดการรักษา
     * GET /api/treatments/:id
     */
    public function show($id) {
        $treatmentId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireTreatmentAccess($treatmentId);
        
        $treatment = $this->treatmentModel->findWithDetails($treatmentId);
        
        if (!$treatment) {
            Response::notFound('Treatment not found');
        }
        
        Response::success($treatment, 'Treatment details retrieved successfully');
    }

    /**
     * บันทึกการรักษา
     * POST /api/treatments
     */
    public function create() {
        $user = $this->roleMiddleware->requireDentist();
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'appointment_id' => 'required|numeric',
            'patient_id' => 'required|numeric',
            'service_id' => 'required|numeric',
            'treatment_date' => 'required|date',
            'diagnosis' => 'required|min:10|max:1000',
            'treatment_provided' => 'required|min:10|max:1000',
            'medications' => 'max:500',
            'next_appointment_notes' => 'max:500',
            'cost' => 'numeric|min:0',
            'notes' => 'max:500'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ตรวจสอบวันที่การรักษาไม่เป็นอนาคต
        if ($data['treatment_date'] > date('Y-m-d')) {
            Response::validationError(['treatment_date' => ['Treatment date cannot be in the future']]);
        }

        // สร้างการรักษาใหม่
        $treatmentData = [
            'appointment_id' => $data['appointment_id'],
            'dentist_id' => $user['ref_id'],
            'patient_id' => $data['patient_id'],
            'service_id' => $data['service_id'],
            'treatment_date' => $data['treatment_date'],
            'diagnosis' => $data['diagnosis'],
            'treatment_provided' => $data['treatment_provided'],
            'medications' => $data['medications'] ?? null,
            'next_appointment_notes' => $data['next_appointment_notes'] ?? null,
            'cost' => $data['cost'] ?? null,
            'notes' => $data['notes'] ?? null
        ];

        $treatmentId = $this->treatmentModel->create($treatmentData);
        
        // ดึงข้อมูลการรักษาที่สร้างใหม่
        $newTreatment = $this->treatmentModel->findWithDetails($treatmentId);
        
        Response::success($newTreatment, 'Treatment recorded successfully', 201);
    }

    /**
     * แก้ไขการรักษา
     * PUT /api/treatments/:id
     */
    public function update($id) {
        $treatmentId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireTreatmentAccess($treatmentId);
        
        $treatment = $this->treatmentModel->findById($treatmentId);
        
        if (!$treatment) {
            Response::notFound('Treatment not found');
        }

        // ตรวจสอบว่าทันตแพทย์เป็นผู้ทำการรักษาหรือไม่
        if ($user['role'] === 'dentist' && $treatment['dentist_id'] != $user['ref_id']) {
            Response::forbidden('You can only edit your own treatments');
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'diagnosis' => 'min:10|max:1000',
            'treatment_provided' => 'min:10|max:1000',
            'medications' => 'max:500',
            'next_appointment_notes' => 'max:500',
            'cost' => 'numeric|min:0',
            'notes' => 'max:500'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // อัปเดตข้อมูล
        $success = $this->treatmentModel->update($treatmentId, $data);
        
        if (!$success) {
            Response::serverError('Failed to update treatment');
        }

        // ดึงข้อมูลที่อัปเดตแล้ว
        $updatedTreatment = $this->treatmentModel->findWithDetails($treatmentId);
        
        Response::success($updatedTreatment, 'Treatment updated successfully');
    }

    /**
     * ดูประวัติการรักษาของผู้ป่วย
     * GET /api/treatments/patient/:id
     */
    public function byPatient($id) {
        $patientId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->roleMiddleware->requirePatientAccess($patientId);
        
        $limit = (int)($_GET['limit'] ?? 10);
        $treatments = $this->treatmentModel->findRecentByPatient($patientId, $limit);
        
        Response::success($treatments, 'Patient treatment history retrieved successfully');
    }

    /**
     * ดูประวัติการรักษาของทันตแพทย์
     * GET /api/treatments/dentist/:id
     */
    public function byDentist($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->roleMiddleware->requireDentistAccess($dentistId);
        
        $limit = (int)($_GET['limit'] ?? 10);
        $treatments = $this->treatmentModel->findRecentByDentist($dentistId, $limit);
        
        Response::success($treatments, 'Dentist treatment history retrieved successfully');
    }

    /**
     * ดูการรักษาตามช่วงวันที่
     * GET /api/treatments/date-range
     */
    public function byDateRange() {
        $user = $this->roleMiddleware->requireRoles(['head_dentist', 'dentist']);
        
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';

        if (empty($dateFrom) || empty($dateTo)) {
            Response::error('Date range is required');
        }

        $treatments = $this->treatmentModel->findByDateRange($dateFrom, $dateTo);
        
        Response::success($treatments, 'Treatments by date range retrieved successfully');
    }

    /**
     * ดูสถิติการรักษา
     * GET /api/treatments/stats
     */
    public function stats() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-t');

        $stats = $this->treatmentModel->findTreatmentStats($dateFrom, $dateTo);
        
        Response::success($stats, 'Treatment statistics retrieved successfully');
    }

    /**
     * ดูสถิติการรักษาตามทันตแพทย์
     * GET /api/treatments/dentist-stats/:id
     */
    public function dentistStats($id) {
        $dentistId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->roleMiddleware->requireDentistAccess($dentistId);
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-t');

        $stats = $this->treatmentModel->findDentistTreatmentStats($dentistId, $dateFrom, $dateTo);
        
        Response::success($stats, 'Dentist treatment statistics retrieved successfully');
    }

    /**
     * ดูสถิติการรักษาตามบริการ
     * GET /api/treatments/service-stats/:id
     */
    public function serviceStats($id) {
        $serviceId = (int)$id;
        
        $user = $this->roleMiddleware->requireRoles(['head_dentist', 'dentist']);
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-t');

        $stats = $this->treatmentModel->findServiceTreatmentStats($serviceId, $dateFrom, $dateTo);
        
        Response::success($stats, 'Service treatment statistics retrieved successfully');
    }

    /**
     * ดูการรักษาที่มีค่าใช้จ่ายสูงสุด
     * GET /api/treatments/most-expensive
     */
    public function mostExpensive() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $limit = (int)($_GET['limit'] ?? 10);
        $treatments = $this->treatmentModel->findMostExpensiveTreatments($limit);
        
        Response::success($treatments, 'Most expensive treatments retrieved successfully');
    }

    /**
     * ดูการรักษาที่มีค่าใช้จ่ายต่ำสุด
     * GET /api/treatments/least-expensive
     */
    public function leastExpensive() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $limit = (int)($_GET['limit'] ?? 10);
        $treatments = $this->treatmentModel->findLeastExpensiveTreatments($limit);
        
        Response::success($treatments, 'Least expensive treatments retrieved successfully');
    }
}
