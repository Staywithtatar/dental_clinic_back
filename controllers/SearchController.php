<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../utils/ErrorHandler.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Dentist.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/TreatmentHistory.php';

/**
 * Search Controller
 * จัดการการค้นหาและกรองข้อมูล
 */
class SearchController {
    private $appointmentModel;
    private $patientModel;
    private $dentistModel;
    private $serviceModel;
    private $treatmentModel;
    private $sessionAuth;

    public function __construct() {
        $this->appointmentModel = new Appointment();
        $this->patientModel = new Patient();
        $this->dentistModel = new Dentist();
        $this->serviceModel = new Service();
        $this->treatmentModel = new TreatmentHistory();
        $this->sessionAuth = new SessionAuth();
    }

    /**
     * ค้นหานัดหมายแบบครอบคลุม
     * GET /api/search/appointments
     */
    public function searchAppointments() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $filters = $this->buildAppointmentFilters($_GET, $user);
            $searchTerm = $_GET['q'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $sortBy = $_GET['sort_by'] ?? 'appointment_date';
            $sortOrder = $_GET['sort_order'] ?? 'ASC';

            $results = $this->appointmentModel->advancedSearch($filters, $searchTerm, $page, $limit, $sortBy, $sortOrder);
            
            Response::success($results, 'Appointments search completed successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'appointment search');
        }
    }

    /**
     * ค้นหาผู้ป่วยแบบครอบคลุม
     * GET /api/search/patients
     */
    public function searchPatients() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $filters = $this->buildPatientFilters($_GET);
            $searchTerm = $_GET['q'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $sortBy = $_GET['sort_by'] ?? 'name';
            $sortOrder = $_GET['sort_order'] ?? 'ASC';

            $results = $this->patientModel->advancedSearch($filters, $searchTerm, $page, $limit, $sortBy, $sortOrder);
            
            Response::success($results, 'Patients search completed successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'patient search');
        }
    }

    /**
     * ค้นหาทันตแพทย์แบบครอบคลุม
     * GET /api/search/dentists
     */
    public function searchDentists() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $filters = $this->buildDentistFilters($_GET);
            $searchTerm = $_GET['q'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $sortBy = $_GET['sort_by'] ?? 'name';
            $sortOrder = $_GET['sort_order'] ?? 'ASC';

            $results = $this->dentistModel->advancedSearch($filters, $searchTerm, $page, $limit, $sortBy, $sortOrder);
            
            Response::success($results, 'Dentists search completed successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'dentist search');
        }
    }

    /**
     * ค้นหาการรักษาแบบครอบคลุม
     * GET /api/search/treatments
     */
    public function searchTreatments() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist']);
            
            $filters = $this->buildTreatmentFilters($_GET, $user);
            $searchTerm = $_GET['q'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $sortBy = $_GET['sort_by'] ?? 'treatment_date';
            $sortOrder = $_GET['sort_order'] ?? 'DESC';

            $results = $this->treatmentModel->advancedSearch($filters, $searchTerm, $page, $limit, $sortBy, $sortOrder);
            
            Response::success($results, 'Treatments search completed successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'treatment search');
        }
    }

    /**
     * ค้นหาทั่วไป (Global Search)
     * GET /api/search/global
     */
    public function globalSearch() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $searchTerm = $_GET['q'] ?? '';
            $limit = (int)($_GET['limit'] ?? 10);

            if (empty($searchTerm)) {
                Response::validationError(['q' => ['Search term is required']]);
            }

            $results = [
                'appointments' => [],
                'patients' => [],
                'dentists' => [],
                'services' => [],
                'treatments' => []
            ];

            // ค้นหาตาม role
            if (in_array($user['role'], ['head_dentist', 'dentist'])) {
                $results['appointments'] = $this->appointmentModel->quickSearch($searchTerm, $limit);
                $results['patients'] = $this->patientModel->quickSearch($searchTerm, $limit);
                $results['dentists'] = $this->dentistModel->quickSearch($searchTerm, $limit);
                $results['services'] = $this->serviceModel->quickSearch($searchTerm, $limit);
                $results['treatments'] = $this->treatmentModel->quickSearch($searchTerm, $limit);
            } elseif ($user['role'] === 'patient') {
                $results['appointments'] = $this->appointmentModel->quickSearch($searchTerm, $limit, $user['ref_id']);
            }

            Response::success($results, 'Global search completed successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'global search');
        }
    }

    /**
     * สร้าง filters สำหรับนัดหมาย
     */
    private function buildAppointmentFilters($params, $user) {
        $filters = [];

        // กรองตาม role
        if ($user['role'] === 'patient') {
            $filters['patient_id'] = $user['ref_id'];
        } elseif ($user['role'] === 'dentist') {
            $filters['dentist_id'] = $user['ref_id'];
        }

        // กรองตามสถานะ
        if (!empty($params['status'])) {
            $filters['status'] = $params['status'];
        }

        // กรองตามวันที่
        if (!empty($params['date_from'])) {
            $filters['date_from'] = $params['date_from'];
        }
        if (!empty($params['date_to'])) {
            $filters['date_to'] = $params['date_to'];
        }

        // กรองตามทันตแพทย์
        if (!empty($params['dentist_id'])) {
            $filters['dentist_id'] = $params['dentist_id'];
        }

        // กรองตามบริการ
        if (!empty($params['service_id'])) {
            $filters['service_id'] = $params['service_id'];
        }

        return $filters;
    }

    /**
     * สร้าง filters สำหรับผู้ป่วย
     */
    private function buildPatientFilters($params) {
        $filters = [];

        // กรองตามเพศ
        if (!empty($params['gender'])) {
            $filters['gender'] = $params['gender'];
        }

        // กรองตามช่วงอายุ
        if (!empty($params['age_from'])) {
            $filters['age_from'] = $params['age_from'];
        }
        if (!empty($params['age_to'])) {
            $filters['age_to'] = $params['age_to'];
        }

        // กรองตามวันที่สร้าง
        if (!empty($params['created_from'])) {
            $filters['created_from'] = $params['created_from'];
        }
        if (!empty($params['created_to'])) {
            $filters['created_to'] = $params['created_to'];
        }

        return $filters;
    }

    /**
     * สร้าง filters สำหรับทันตแพทย์
     */
    private function buildDentistFilters($params) {
        $filters = [];

        // กรองตามสถานะ
        if (!empty($params['status'])) {
            $filters['status'] = $params['status'];
        }

        // กรองตามความเชี่ยวชาญ
        if (!empty($params['specialization'])) {
            $filters['specialization'] = $params['specialization'];
        }

        return $filters;
    }

    /**
     * สร้าง filters สำหรับการรักษา
     */
    private function buildTreatmentFilters($params, $user) {
        $filters = [];

        // กรองตาม role
        if ($user['role'] === 'dentist') {
            $filters['dentist_id'] = $user['ref_id'];
        }

        // กรองตามวันที่รักษา
        if (!empty($params['treatment_date_from'])) {
            $filters['treatment_date_from'] = $params['treatment_date_from'];
        }
        if (!empty($params['treatment_date_to'])) {
            $filters['treatment_date_to'] = $params['treatment_date_to'];
        }

        // กรองตามทันตแพทย์
        if (!empty($params['dentist_id'])) {
            $filters['dentist_id'] = $params['dentist_id'];
        }

        // กรองตามผู้ป่วย
        if (!empty($params['patient_id'])) {
            $filters['patient_id'] = $params['patient_id'];
        }

        return $filters;
    }
}
