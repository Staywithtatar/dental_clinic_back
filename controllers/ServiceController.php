<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../models/Service.php';

/**
 * Service Controller
 * จัดการข้อมูลบริการ
 */

class ServiceController {
    private $serviceModel;
    private $sessionAuth;

    public function __construct() {
        $this->serviceModel = new Service();
        $this->sessionAuth = new SessionAuth();
    }

    /**
     * ดูบริการทั้งหมด
     * GET /api/services
     */
    public function index() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $services = $this->serviceModel->findActive();
        
        Response::success($services, 'Services retrieved successfully');
    }

    /**
     * ดูรายละเอียดบริการ
     * GET /api/services/:id
     */
    public function show($id) {
        $serviceId = (int)$id;
        
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $service = $this->serviceModel->findById($serviceId);
        
        if (!$service) {
            Response::notFound('Service not found');
        }

        if (!$service['is_active']) {
            Response::error('Service is not available');
        }

        // ดึงข้อมูลเพิ่มเติม
        $serviceWithStats = $this->serviceModel->findWithStats($serviceId);
        
        Response::success($serviceWithStats, 'Service details retrieved successfully');
    }

    /**
     * เพิ่มบริการใหม่
     * POST /api/services
     */
    public function create() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'service_name' => 'required|min:2|max:100',
            'description' => 'max:500',
            'duration_minutes' => 'required|numeric|min:15|max:480',
            'price' => 'required|numeric|min:0',
            'is_active' => 'in:0,1'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // สร้างบริการใหม่
        $serviceData = [
            'service_name' => $data['service_name'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'price' => $data['price'],
            'is_active' => $data['is_active'] ?? 1
        ];

        $serviceId = $this->serviceModel->create($serviceData);
        
        // ดึงข้อมูลบริการที่สร้างใหม่
        $newService = $this->serviceModel->findById($serviceId);
        
        Response::success($newService, 'Service created successfully', 201);
    }

    /**
     * แก้ไขบริการ
     * PUT /api/services/:id
     */
    public function update($id) {
        $serviceId = (int)$id;
        
        $user = $this->sessionAuth->requireHeadDentist();
        
        $service = $this->serviceModel->findById($serviceId);
        
        if (!$service) {
            Response::notFound('Service not found');
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'service_name' => 'min:2|max:100',
            'description' => 'max:500',
            'duration_minutes' => 'numeric|min:15|max:480',
            'price' => 'numeric|min:0',
            'is_active' => 'in:0,1'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // อัปเดตข้อมูล
        $success = $this->serviceModel->update($serviceId, $data);
        
        if (!$success) {
            Response::serverError('Failed to update service');
        }

        // ดึงข้อมูลที่อัปเดตแล้ว
        $updatedService = $this->serviceModel->findById($serviceId);
        
        Response::success($updatedService, 'Service updated successfully');
    }

    /**
     * ลบบริการ
     * DELETE /api/services/:id
     */
    public function delete($id) {
        $serviceId = (int)$id;
        
        $user = $this->sessionAuth->requireHeadDentist();
        
        $service = $this->serviceModel->findById($serviceId);
        
        if (!$service) {
            Response::notFound('Service not found');
        }

        // ตรวจสอบว่ามีนัดหมายที่ใช้บริการนี้หรือไม่
        $appointments = $this->serviceModel->query(
            "SELECT COUNT(*) as count FROM appointment WHERE service_id = :service_id AND status NOT IN ('cancelled', 'no_show')",
            ['service_id' => $serviceId]
        )->fetch();

        if ($appointments['count'] > 0) {
            Response::error('Cannot delete service that has active appointments');
        }

        // ลบบริการ
        $success = $this->serviceModel->delete($serviceId);
        
        if (!$success) {
            Response::serverError('Failed to delete service');
        }

        Response::success(null, 'Service deleted successfully');
    }

    /**
     * ค้นหาบริการ
     * GET /api/services/search
     */
    public function search() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $filters = [];
        
        if (!empty($_GET['name'])) {
            $filters['name'] = $_GET['name'];
        }
        if (!empty($_GET['min_price'])) {
            $filters['min_price'] = (float)$_GET['min_price'];
        }
        if (!empty($_GET['max_price'])) {
            $filters['max_price'] = (float)$_GET['max_price'];
        }
        if (!empty($_GET['max_duration'])) {
            $filters['max_duration'] = (int)$_GET['max_duration'];
        }

        $services = $this->serviceModel->search($filters);
        
        Response::success($services, 'Search results retrieved successfully');
    }

    /**
     * ดูบริการที่ได้รับความนิยม
     * GET /api/services/popular
     */
    public function popular() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $limit = (int)($_GET['limit'] ?? 10);
        $services = $this->serviceModel->findPopularServices($limit);
        
        Response::success($services, 'Popular services retrieved successfully');
    }

    /**
     * ดูบริการตามช่วงราคา
     * GET /api/services/price-range
     */
    public function priceRange() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $minPrice = (float)($_GET['min_price'] ?? 0);
        $maxPrice = (float)($_GET['max_price'] ?? 999999);

        $services = $this->serviceModel->findByPriceRange($minPrice, $maxPrice);
        
        Response::success($services, 'Services by price range retrieved successfully');
    }

    /**
     * ดูบริการตามระยะเวลา
     * GET /api/services/duration
     */
    public function byDuration() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $maxDuration = (int)($_GET['max_duration'] ?? 120);

        $services = $this->serviceModel->findByMaxDuration($maxDuration);
        
        Response::success($services, 'Services by duration retrieved successfully');
    }

    /**
     * ดูสถิติการใช้งานบริการ
     * GET /api/services/stats
     */
    public function stats() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        $monthlyStats = $this->serviceModel->findMonthlyStats($year, $month);
        
        Response::success($monthlyStats, 'Service usage statistics retrieved successfully');
    }

    /**
     * เปลี่ยนสถานะบริการ
     * PUT /api/services/:id/status
     */
    public function updateStatus($id) {
        $serviceId = (int)$id;
        
        $user = $this->sessionAuth->requireHeadDentist();
        
        $service = $this->serviceModel->findById($serviceId);
        
        if (!$service) {
            Response::notFound('Service not found');
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'is_active' => 'required|in:0,1'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // อัปเดตสถานะ
        $success = $this->serviceModel->updateStatus($serviceId, $data['is_active']);
        
        if (!$success) {
            Response::serverError('Failed to update service status');
        }

        Response::success(null, 'Service status updated successfully');
    }

    /**
     * ดูบริการที่ไม่ได้ใช้
     * GET /api/services/unused
     */
    public function unused() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $months = (int)($_GET['months'] ?? 6);
        $services = $this->serviceModel->findUnusedServices($months);
        
        Response::success($services, 'Unused services retrieved successfully');
    }
}
