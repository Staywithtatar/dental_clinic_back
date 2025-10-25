<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../models/Patient.php';

/**
 * Patient Controller
 * จัดการข้อมูลผู้ป่วย
 */

class PatientController {
    private $patientModel;
    private $sessionAuth;
    private $roleMiddleware;

    public function __construct() {
        $this->patientModel = new Patient();
        $this->sessionAuth = new SessionAuth();
        $this->roleMiddleware = new RoleMiddleware();
    }

    /**
     * ดูผู้ป่วยทั้งหมด (Admin only)
     * GET /api/patients
     */
    public function index() {
        $user = $this->roleMiddleware->requireHeadDentist();
        
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $offset = ($page - 1) * $limit;

        // ตรวจสอบการค้นหา
        $filters = [];
        if (!empty($_GET['search'])) {
            $filters['name'] = $_GET['search'];
        }
        if (!empty($_GET['email'])) {
            $filters['email'] = $_GET['email'];
        }
        if (!empty($_GET['phone'])) {
            $filters['phone'] = $_GET['phone'];
        }
        if (!empty($_GET['gender'])) {
            $filters['gender'] = $_GET['gender'];
        }

        $patients = $this->patientModel->search($filters, $limit, $offset);
        $total = $this->patientModel->count($filters);

        $pagination = [
            'current_page' => $page,
            'per_page' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ];

        Response::successWithPagination($patients, $pagination, 'Patients retrieved successfully');
    }

    /**
     * ดูข้อมูลผู้ป่วย
     * GET /api/patients/:id
     */
    public function show($id) {
        $patientId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->roleMiddleware->requirePatientAccess($patientId);
        
        $patient = $this->patientModel->findById($patientId);
        
        if (!$patient) {
            Response::notFound('Patient not found');
        }

        // ดึงข้อมูลเพิ่มเติม
        $patientWithStats = $this->patientModel->findWithStats($patientId);
        
        Response::success($patientWithStats, 'Patient information retrieved successfully');
    }

    /**
     * แก้ไขข้อมูลผู้ป่วย
     * PUT /api/patients/:id
     */
    public function update($id) {
        $patientId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->roleMiddleware->requirePatientAccess($patientId);
        
        $patient = $this->patientModel->findById($patientId);
        
        if (!$patient) {
            Response::notFound('Patient not found');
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
            'date_of_birth' => 'date',
            'gender' => 'in:male,female,other',
            'address' => 'max:500',
            'medical_history' => 'max:1000'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ตรวจสอบการซ้ำของ email
        if (isset($data['email']) && $this->patientModel->isEmailDuplicate($data['email'], $patientId)) {
            Response::validationError(['email' => ['Email already exists']]);
        }

        // อัปเดตข้อมูล
        $success = $this->patientModel->update($patientId, $data);
        
        if (!$success) {
            Response::serverError('Failed to update patient information');
        }

        // ดึงข้อมูลที่อัปเดตแล้ว
        $updatedPatient = $this->patientModel->findById($patientId);
        
        Response::success($updatedPatient, 'Patient information updated successfully');
    }

    /**
     * ดูนัดหมายของผู้ป่วย
     * GET /api/patients/:id/appointments
     */
    public function appointments($id) {
        $patientId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->roleMiddleware->requirePatientAccess($patientId);
        
        $patient = $this->patientModel->findById($patientId);
        
        if (!$patient) {
            Response::notFound('Patient not found');
        }

        $status = $_GET['status'] ?? null;
        $appointments = $this->patientModel->findAppointments($patientId, $status);
        
        Response::success($appointments, 'Patient appointments retrieved successfully');
    }

    /**
     * ดูประวัติการรักษาของผู้ป่วย
     * GET /api/patients/:id/treatments
     */
    public function treatments($id) {
        $patientId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->roleMiddleware->requirePatientAccess($patientId);
        
        $patient = $this->patientModel->findById($patientId);
        
        if (!$patient) {
            Response::notFound('Patient not found');
        }

        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 10);
        $offset = ($page - 1) * $limit;

        $treatments = $this->patientModel->findTreatmentHistory($patientId, $limit, $offset);
        
        Response::success($treatments, 'Patient treatment history retrieved successfully');
    }

    /**
     * ค้นหาผู้ป่วย
     * GET /api/patients/search
     */
    public function search() {
        $user = $this->roleMiddleware->requireDentistOrHeadDentist();
        
        $query = $_GET['q'] ?? '';
        
        if (empty($query)) {
            Response::error('Search query is required');
        }

        $patients = $this->patientModel->searchByName($query);
        
        Response::success($patients, 'Search results retrieved successfully');
    }

    /**
     * ดูผู้ป่วยใหม่
     * GET /api/patients/new
     */
    public function newPatients() {
        $user = $this->roleMiddleware->requireHeadDentist();
        
        $patients = $this->patientModel->findNewPatients();
        
        Response::success($patients, 'New patients retrieved successfully');
    }

    /**
     * ดูผู้ป่วยที่ไม่ได้มานาน
     * GET /api/patients/inactive
     */
    public function inactivePatients() {
        $user = $this->roleMiddleware->requireHeadDentist();
        
        $patients = $this->patientModel->findInactivePatients();
        
        Response::success($patients, 'Inactive patients retrieved successfully');
    }

    /**
     * ดูสถิติผู้ป่วย
     * GET /api/patients/stats
     */
    public function stats() {
        $user = $this->roleMiddleware->requireHeadDentist();
        
        $totalPatients = $this->patientModel->count();
        $newPatients = count($this->patientModel->findNewPatients());
        $inactivePatients = count($this->patientModel->findInactivePatients());
        
        $stats = [
            'total_patients' => $totalPatients,
            'new_patients_this_month' => $newPatients,
            'inactive_patients' => $inactivePatients,
            'active_patients' => $totalPatients - $inactivePatients
        ];
        
        Response::success($stats, 'Patient statistics retrieved successfully');
    }
}