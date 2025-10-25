<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../utils/AppointmentValidator.php';
require_once __DIR__ . '/../utils/ErrorHandler.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Notification.php';

/**
 * Appointment Controller
 * จัดการข้อมูลนัดหมาย
 */

class AppointmentController {
    private $appointmentModel;
    private $notificationModel;
    private $sessionAuth;
    private $roleMiddleware;

    public function __construct() {
        $this->appointmentModel = new Appointment();
        $this->notificationModel = new Notification();
        $this->sessionAuth = new SessionAuth();
        $this->roleMiddleware = new RoleMiddleware();
    }

    /**
     * ดูนัดหมายทั้งหมด
     * GET /api/appointments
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
        if (!empty($_GET['status'])) {
            $filters['status'] = $_GET['status'];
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

        $appointments = $this->appointmentModel->search($filters, $limit, $offset);
        
        Response::success($appointments, 'Appointments retrieved successfully');
    }

    /**
     * ดูรายละเอียดนัดหมาย
     * GET /api/appointments/:id
     */
    public function show($id) {
        $appointmentId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireAppointmentAccess($appointmentId);
        
        $appointment = $this->appointmentModel->findWithDetails($appointmentId);
        
        if (!$appointment) {
            Response::notFound('Appointment not found');
        }
        
        Response::success($appointment, 'Appointment details retrieved successfully');
    }

    /**
     * จองนัดหมายใหม่
     * POST /api/appointments
     */
    public function create() {
        try {
            $user = $this->sessionAuth->requireRoles(['patient', 'head_dentist']);
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ErrorHandler::handleBusinessError('Invalid JSON input');
            }

            // ใช้ enhanced validation
            list($errors, $data) = AppointmentValidator::validateCreate($input, $user['role']);

            if (!empty($errors)) {
                ErrorHandler::handleValidationError($errors);
            }

            // ตรวจสอบวันหยุดและวันหยุดสุดสัปดาห์
            if (AppointmentValidator::isHoliday($data['appointment_date'])) {
                ErrorHandler::handleBusinessError('ไม่สามารถจองนัดหมายในวันหยุดได้');
            }
            
            if (AppointmentValidator::isWeekend($data['appointment_date'])) {
                ErrorHandler::handleBusinessError('ไม่สามารถจองนัดหมายในวันหยุดสุดสัปดาห์ได้');
            }

            // ตรวจสอบการซ้อนทับของเวลา (เฉพาะ Head Dentist)
            if ($user['role'] === 'head_dentist' && isset($data['dentist_id']) && isset($data['appointment_time'])) {
                if ($this->appointmentModel->hasTimeConflict($data['dentist_id'], $data['appointment_date'], $data['appointment_time'], 60)) {
                    ErrorHandler::handleBusinessError('ทันตแพทย์มีนัดหมายในช่วงเวลานี้แล้ว');
                }
            }

            // เริ่ม transaction
            $this->appointmentModel->beginTransaction();

            // สร้างนัดหมายใหม่
            $appointmentData = [
                'patient_id' => $user['role'] === 'patient' 
                    ? $user['ref_id'] 
                    : $data['patient_id'],
                'service_id' => $data['service_id'],
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'] ?? null,
                'dentist_id' => $data['dentist_id'] ?? null,
                'status' => 'pending',
                'notes' => $data['notes'] ?? null
            ];

            $appointmentId = $this->appointmentModel->create($appointmentData);

            if (!$appointmentId) {
                throw new Exception('Failed to create appointment');
            }

            // สร้างการแจ้งเตือนให้หัวหน้าทันตแพทย์ (เฉพาะ Patient)
            if ($user['role'] === 'patient') {
                try {
                    $headDentistId = 1; // ควรหาแบบ dynamic
                    $this->notificationModel->createNewAppointmentNotification($appointmentId, $headDentistId);
                } catch (Exception $e) {
                    error_log("Notification creation error: " . $e->getMessage());
                    // ไม่ให้ notification error ทำให้ appointment creation fail
                }
            }

            // commit transaction
            $this->appointmentModel->commit();

            // ดึงข้อมูลนัดหมายที่สร้างใหม่
            $newAppointment = $this->appointmentModel->findWithDetails($appointmentId);
            
            Response::success($newAppointment, 'Appointment created successfully', 201);

        } catch (PDOException $e) {
            if ($this->appointmentModel->inTransaction()) {
                $this->appointmentModel->rollback();
            }
            ErrorHandler::handleDatabaseError($e, 'appointment creation');
        } catch (Exception $e) {
            if ($this->appointmentModel->inTransaction()) {
                $this->appointmentModel->rollback();
            }
            ErrorHandler::handleSystemError($e, 'appointment creation');
        }
    }

    /**
     * แก้ไขนัดหมาย
     * PUT /api/appointments/:id
     */
    public function update($id) {
        $appointmentId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireAppointmentAccess($appointmentId);
        
        $appointment = $this->appointmentModel->findById($appointmentId);
        
        if (!$appointment) {
            Response::notFound('Appointment not found');
        }

        // ตรวจสอบสถานะนัดหมาย
        if (in_array($appointment['status'], ['completed', 'cancelled'])) {
            Response::error('Cannot modify completed or cancelled appointment');
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'service_id' => 'numeric',
            'appointment_date' => 'date',
            'appointment_time' => 'time',
            'notes' => 'max:500'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // ตรวจสอบการซ้อนทับของเวลา (ถ้าเปลี่ยนเวลา)
        if (isset($data['appointment_date']) || isset($data['appointment_time'])) {
            $checkDate = $data['appointment_date'] ?? $appointment['appointment_date'];
            $checkTime = $data['appointment_time'] ?? $appointment['appointment_time'];
            
            if ($appointment['dentist_id'] && $this->appointmentModel->hasTimeConflict($appointment['dentist_id'], $checkDate, $checkTime, 60, $appointmentId)) {
                Response::validationError(['appointment_time' => ['Time conflict with existing appointment']]);
            }
        }

        // อัปเดตข้อมูล
        $success = $this->appointmentModel->update($appointmentId, $data);
        
        if (!$success) {
            Response::serverError('Failed to update appointment');
        }

        // ดึงข้อมูลที่อัปเดตแล้ว
        $updatedAppointment = $this->appointmentModel->findWithDetails($appointmentId);
        
        Response::success($updatedAppointment, 'Appointment updated successfully');
    }

    /**
     * ยกเลิกนัดหมาย
     * DELETE /api/appointments/:id
     */
    public function cancel($id) {
        $appointmentId = (int)$id;
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        $user = $this->sessionAuth->requireAppointmentAccess($appointmentId);
        
        $appointment = $this->appointmentModel->findById($appointmentId);
        
        if (!$appointment) {
            Response::notFound('Appointment not found');
        }

        // ตรวจสอบสถานะนัดหมาย
        if (in_array($appointment['status'], ['completed', 'cancelled'])) {
            Response::error('Appointment is already completed or cancelled');
        }

        // ยกเลิกนัดหมาย
        $success = $this->appointmentModel->cancelAppointment($appointmentId);
        
        if (!$success) {
            Response::serverError('Failed to cancel appointment');
        }

        Response::success(null, 'Appointment cancelled successfully');
    }

    /**
     * มอบหมายนัดหมายให้ทันตแพทย์
     * PUT /api/appointments/:id/assign
     */
    public function assign($id) {
        try {
            $appointmentId = (int)$id;
            
            // ตรวจสอบสิทธิ์การเข้าถึง
            $user = $this->sessionAuth->requireHeadDentist();
            
            $appointment = $this->appointmentModel->findWithDetails($appointmentId);
            
            if (!$appointment) {
                ErrorHandler::handleNotFoundError('Appointment');
            }

            if ($appointment['status'] !== 'pending') {
                ErrorHandler::handleBusinessError('Only pending appointments can be assigned');
            }

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ErrorHandler::handleBusinessError('Invalid JSON input');
            }

            // ใช้ enhanced validation
            list($errors, $data) = AppointmentValidator::validateAssign($input);

            if (!empty($errors)) {
                ErrorHandler::handleValidationError($errors);
            }

            // ตรวจสอบการซ้อนทับของเวลา (เฉพาะเมื่อมี appointment_time)
            if ($appointment['appointment_time'] && !empty($appointment['appointment_time'])) {
                if ($this->appointmentModel->hasTimeConflict($data['dentist_id'], $appointment['appointment_date'], $appointment['appointment_time'], 60)) {
                    ErrorHandler::handleBusinessError('Dentist has time conflict');
                }
            }

            // เริ่ม transaction
            $this->appointmentModel->beginTransaction();

            // มอบหมายนัดหมาย
            $success = $this->appointmentModel->assignToDentist($appointmentId, $data['dentist_id'], $user['ref_id']);
            
            if (!$success) {
                throw new Exception('Failed to assign appointment');
            }

            // สร้างการแจ้งเตือนให้ทันตแพทย์
            try {
                // ตรวจสอบว่ามีข้อมูลที่จำเป็น
                if (isset($data['dentist_id']) && !empty($data['dentist_id'])) {
                    $patientName = $appointment['patient_name'] ?? 'ผู้ป่วย';
                    $this->notificationModel->createAssignmentNotification($appointmentId, $data['dentist_id'], $patientName);
                }
            } catch (Exception $e) {
                error_log("Notification creation error: " . $e->getMessage());
                // ไม่ให้ notification error ทำให้ assignment fail
            }

            // commit transaction
            $this->appointmentModel->commit();

            // ดึงข้อมูลนัดหมายที่อัปเดตแล้ว
            $updatedAppointment = $this->appointmentModel->findWithDetails($appointmentId);
            
            Response::success($updatedAppointment, 'Appointment assigned successfully');

        } catch (PDOException $e) {
            if ($this->appointmentModel->inTransaction()) {
                $this->appointmentModel->rollback();
            }
            ErrorHandler::handleDatabaseError($e, 'appointment assignment');
        } catch (Exception $e) {
            if ($this->appointmentModel->inTransaction()) {
                $this->appointmentModel->rollback();
            }
            ErrorHandler::handleSystemError($e, 'appointment assignment');
        }
    }

    /**
     * ยืนยันรับเคส
     * PUT /api/appointments/:id/confirm
     */
    public function confirm($id) {
        try {
            $appointmentId = (int)$id;
            
            // ตรวจสอบสิทธิ์การเข้าถึง
            $user = $this->sessionAuth->requireDentist();
            
            $appointment = $this->appointmentModel->findById($appointmentId);
            
            if (!$appointment) {
                ErrorHandler::handleNotFoundError('Appointment');
            }

            if ($appointment['status'] !== 'assigned' || $appointment['dentist_id'] != $user['ref_id']) {
                ErrorHandler::handleBusinessError('You can only confirm appointments assigned to you');
            }

            // เริ่ม transaction
            $this->appointmentModel->beginTransaction();

            // ยืนยันนัดหมาย
            $success = $this->appointmentModel->confirmAppointment($appointmentId);
            
            if (!$success) {
                throw new Exception('Failed to confirm appointment');
            }

            // สร้างการแจ้งเตือนให้ผู้ป่วย
            try {
                // ดึงข้อมูล appointment ที่มี details เพื่อได้ dentist_name
                $appointmentDetails = $this->appointmentModel->findWithDetails($appointmentId);
                $dentistName = $appointmentDetails['dentist_name'] ?? 'ทันตแพทย์';
                $patientId = $appointmentDetails['patient_id'] ?? $appointment['patient_id'];
                
                $this->notificationModel->createConfirmationNotification($appointmentId, $patientId, $dentistName);
            } catch (Exception $e) {
                error_log("Notification creation error: " . $e->getMessage());
                // ไม่ให้ notification error ทำให้ confirmation fail
            }

            // commit transaction
            $this->appointmentModel->commit();

            Response::success(null, 'Appointment confirmed successfully');

        } catch (PDOException $e) {
            if ($this->appointmentModel->inTransaction()) {
                $this->appointmentModel->rollback();
            }
            ErrorHandler::handleDatabaseError($e, 'appointment confirmation');
        } catch (Exception $e) {
            if ($this->appointmentModel->inTransaction()) {
                $this->appointmentModel->rollback();
            }
            ErrorHandler::handleSystemError($e, 'appointment confirmation');
        }
    }

    /**
     * เริ่มการรักษา
     * PUT /api/appointments/:id/start
     */
    public function start($id) {
        try {
            $appointmentId = (int)$id;
            
            // ตรวจสอบสิทธิ์การเข้าถึง
            $user = $this->sessionAuth->requireDentist();
            
            $appointment = $this->appointmentModel->findById($appointmentId);
            
            if (!$appointment) {
                ErrorHandler::handleNotFoundError('Appointment');
            }

            if ($appointment['status'] !== 'confirmed' || $appointment['dentist_id'] != $user['ref_id']) {
                ErrorHandler::handleBusinessError('You can only start confirmed appointments assigned to you');
            }

            // เริ่มการรักษา
            $success = $this->appointmentModel->startTreatment($appointmentId);
            
            if (!$success) {
                throw new Exception('Failed to start treatment');
            }

            Response::success(null, 'Treatment started successfully');

        } catch (PDOException $e) {
            ErrorHandler::handleDatabaseError($e, 'treatment start');
        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'treatment start');
        }
    }

    /**
     * เสร็จสิ้นการรักษา
     * PUT /api/appointments/:id/complete
     */
    public function complete($id) {
        try {
            $appointmentId = (int)$id;
            
            // ตรวจสอบสิทธิ์การเข้าถึง
            $user = $this->sessionAuth->requireDentist();
            
            $appointment = $this->appointmentModel->findById($appointmentId);
            
            if (!$appointment) {
                ErrorHandler::handleNotFoundError('Appointment');
            }

            if ($appointment['status'] !== 'in_progress' || $appointment['dentist_id'] != $user['ref_id']) {
                ErrorHandler::handleBusinessError('You can only complete in-progress appointments assigned to you');
            }

            // เสร็จสิ้นการรักษา
            $success = $this->appointmentModel->completeAppointment($appointmentId);
            
            if (!$success) {
                throw new Exception('Failed to complete appointment');
            }

            Response::success(null, 'Appointment completed successfully');

        } catch (PDOException $e) {
            ErrorHandler::handleDatabaseError($e, 'appointment completion');
        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'appointment completion');
        }
    }

    /**
     * ดูนัดหมายวันนี้
     * GET /api/appointments/today
     */
    public function today() {
        try {
            $today = date('Y-m-d');
            $appointments = $this->appointmentModel->findByDate($today);
            
            Response::success($appointments, 'Today appointments retrieved successfully');
        } catch (Exception $e) {
            Response::error('Failed to retrieve today appointments: ' . $e->getMessage());
        }
    }

    /**
     * ดูนัดหมายที่กำลังจะมาถึง
     * GET /api/appointments/upcoming
     */
    public function upcoming() {
        try {
            $today = date('Y-m-d');
            $appointments = $this->appointmentModel->findUpcoming($today);
            
            Response::success($appointments, 'Upcoming appointments retrieved successfully');
        } catch (Exception $e) {
            Response::error('Failed to retrieve upcoming appointments: ' . $e->getMessage());
        }
    }

    /**
     * ดูนัดหมายที่รอมอบหมาย
     * GET /api/appointments/pending
     */
    public function pending() {
        try {
            $appointments = $this->appointmentModel->findByStatus('pending');
            
            Response::success($appointments, 'Pending appointments retrieved successfully');
        } catch (Exception $e) {
            error_log('AppointmentController::pending error: ' . $e->getMessage());
            Response::error('Failed to retrieve pending appointments: ' . $e->getMessage());
        }
    }

    /**
     * ดูเคสของฉัน (สำหรับทันตแพทย์)
     * GET /api/appointments/my-cases
     */
    public function myCases() {
        $user = $this->sessionAuth->requireDentist();
        
        $appointments = $this->appointmentModel->findByDentist($user['ref_id']);
        
        Response::success($appointments, 'My cases retrieved successfully');
    }

    /**
     * ตรวจสอบช่วงเวลาว่าง
     * GET /api/appointments/available-slots
     */
    public function availableSlots() {
        $user = $this->roleMiddleware->requireRoles(['head_dentist', 'patient']);
        
        $dentistId = (int)($_GET['dentist_id'] ?? 0);
        $date = $_GET['date'] ?? '';
        $duration = (int)($_GET['duration'] ?? 60);

        if (empty($date) || $dentistId <= 0) {
            Response::error('Dentist ID and date are required');
        }

        $slots = $this->appointmentModel->findAvailableTimeSlots($dentistId, $date, $duration);
        
        Response::success($slots, 'Available time slots retrieved successfully');
    }

    /**
     * ดูสถิติการนัดหมาย
     * GET /api/appointments/stats
     */
    public function stats() {
        $user = $this->sessionAuth->requireHeadDentist();
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-t');

        $stats = $this->appointmentModel->findAppointmentStats($dateFrom, $dateTo);
        
        Response::success($stats, 'Appointment statistics retrieved successfully');
    }
}
