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
 * Report Controller
 * จัดการการสร้างรายงานและสถิติต่างๆ
 */
class ReportController {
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
     * สร้างรายงานนัดหมาย
     * GET /api/reports/appointments
     */
    public function appointmentReport() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist']);
            
            $dateFrom = $_GET['date_from'] ?? date('Y-m-01'); // เริ่มต้นของเดือน
            $dateTo = $_GET['date_to'] ?? date('Y-m-d'); // วันนี้
            $format = $_GET['format'] ?? 'json'; // json, pdf, excel
            $dentistId = $_GET['dentist_id'] ?? null;
            $status = $_GET['status'] ?? null;

            $filters = [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'dentist_id' => $dentistId,
                'status' => $status
            ];

            $reportData = $this->generateAppointmentReport($filters);

            if ($format === 'pdf') {
                $this->generatePDFReport('appointments', $reportData);
            } elseif ($format === 'excel') {
                $this->generateExcelReport('appointments', $reportData);
            } else {
                Response::success($reportData, 'Appointment report generated successfully');
            }

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'appointment report generation');
        }
    }

    /**
     * สร้างรายงานผู้ป่วย
     * GET /api/reports/patients
     */
    public function patientReport() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
            $dateTo = $_GET['date_to'] ?? date('Y-m-d');
            $format = $_GET['format'] ?? 'json';
            $gender = $_GET['gender'] ?? null;
            $ageFrom = $_GET['age_from'] ?? null;
            $ageTo = $_GET['age_to'] ?? null;

            $filters = [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'gender' => $gender,
                'age_from' => $ageFrom,
                'age_to' => $ageTo
            ];

            $reportData = $this->generatePatientReport($filters);

            if ($format === 'pdf') {
                $this->generatePDFReport('patients', $reportData);
            } elseif ($format === 'excel') {
                $this->generateExcelReport('patients', $reportData);
            } else {
                Response::success($reportData, 'Patient report generated successfully');
            }

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'patient report generation');
        }
    }

    /**
     * สร้างรายงานทันตแพทย์
     * GET /api/reports/dentists
     */
    public function dentistReport() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
            $dateTo = $_GET['date_to'] ?? date('Y-m-d');
            $format = $_GET['format'] ?? 'json';
            $specialization = $_GET['specialization'] ?? null;

            $filters = [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'specialization' => $specialization
            ];

            $reportData = $this->generateDentistReport($filters);

            if ($format === 'pdf') {
                $this->generatePDFReport('dentists', $reportData);
            } elseif ($format === 'excel') {
                $this->generateExcelReport('dentists', $reportData);
            } else {
                Response::success($reportData, 'Dentist report generated successfully');
            }

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'dentist report generation');
        }
    }

    /**
     * สร้างรายงานการรักษา
     * GET /api/reports/treatments
     */
    public function treatmentReport() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist']);
            
            $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
            $dateTo = $_GET['date_to'] ?? date('Y-m-d');
            $format = $_GET['format'] ?? 'json';
            $dentistId = $_GET['dentist_id'] ?? null;
            $patientId = $_GET['patient_id'] ?? null;

            $filters = [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'dentist_id' => $dentistId,
                'patient_id' => $patientId
            ];

            $reportData = $this->generateTreatmentReport($filters);

            if ($format === 'pdf') {
                $this->generatePDFReport('treatments', $reportData);
            } elseif ($format === 'excel') {
                $this->generateExcelReport('treatments', $reportData);
            } else {
                Response::success($reportData, 'Treatment report generated successfully');
            }

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'treatment report generation');
        }
    }

    /**
     * สร้างรายงานรายได้
     * GET /api/reports/revenue
     */
    public function revenueReport() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
            $dateTo = $_GET['date_to'] ?? date('Y-m-d');
            $format = $_GET['format'] ?? 'json';
            $groupBy = $_GET['group_by'] ?? 'month'; // day, week, month, year

            $filters = [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'group_by' => $groupBy
            ];

            $reportData = $this->generateRevenueReport($filters);

            if ($format === 'pdf') {
                $this->generatePDFReport('revenue', $reportData);
            } elseif ($format === 'excel') {
                $this->generateExcelReport('revenue', $reportData);
            } else {
                Response::success($reportData, 'Revenue report generated successfully');
            }

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'revenue report generation');
        }
    }

    /**
     * สร้างรายงานประสิทธิภาพทันตแพทย์
     * GET /api/reports/dentist-performance
     */
    public function dentistPerformanceReport() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
            $dateTo = $_GET['date_to'] ?? date('Y-m-d');
            $format = $_GET['format'] ?? 'json';
            $dentistId = $_GET['dentist_id'] ?? null;

            $filters = [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'dentist_id' => $dentistId
            ];

            $reportData = $this->generateDentistPerformanceReport($filters);

            if ($format === 'pdf') {
                $this->generatePDFReport('dentist-performance', $reportData);
            } elseif ($format === 'excel') {
                $this->generateExcelReport('dentist-performance', $reportData);
            } else {
                Response::success($reportData, 'Dentist performance report generated successfully');
            }

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'dentist performance report generation');
        }
    }

    /**
     * สร้างรายงานแบบกำหนดเอง
     * POST /api/reports/custom
     */
    public function customReport() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ErrorHandler::handleBusinessError('Invalid JSON input');
            }

            $reportType = $input['report_type'] ?? 'appointments';
            $filters = $input['filters'] ?? [];
            $format = $input['format'] ?? 'json';
            $columns = $input['columns'] ?? [];

            $reportData = $this->generateCustomReport($reportType, $filters, $columns);

            if ($format === 'pdf') {
                $this->generatePDFReport('custom', $reportData);
            } elseif ($format === 'excel') {
                $this->generateExcelReport('custom', $reportData);
            } else {
                Response::success($reportData, 'Custom report generated successfully');
            }

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'custom report generation');
        }
    }

    /**
     * สร้างข้อมูลรายงานนัดหมาย
     */
    private function generateAppointmentReport($filters) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                p.email as patient_email,
                s.service_name,
                s.price,
                d.name as dentist_name,
                d.specialization
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                WHERE a.appointment_date BETWEEN :date_from AND :date_to";

        $params = [
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to']
        ];

        if (!empty($filters['dentist_id'])) {
            $sql .= " AND a.dentist_id = :dentist_id";
            $params['dentist_id'] = $filters['dentist_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND a.status = :status";
            $params['status'] = $filters['status'];
        }

        $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

        $stmt = $this->appointmentModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();

        // สถิติสรุป
        $summary = [
            'total_appointments' => count($appointments),
            'by_status' => [],
            'by_dentist' => [],
            'total_revenue' => 0
        ];

        foreach ($appointments as $appointment) {
            // นับตามสถานะ
            $status = $appointment['status'];
            $summary['by_status'][$status] = ($summary['by_status'][$status] ?? 0) + 1;

            // นับตามทันตแพทย์
            $dentistName = $appointment['dentist_name'] ?? 'ยังไม่ได้มอบหมาย';
            $summary['by_dentist'][$dentistName] = ($summary['by_dentist'][$dentistName] ?? 0) + 1;

            // คำนวณรายได้
            if ($appointment['status'] === 'completed') {
                $summary['total_revenue'] += (float)$appointment['price'];
            }
        }

        return [
            'report_type' => 'appointments',
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => $summary,
            'data' => $appointments
        ];
    }

    /**
     * สร้างข้อมูลรายงานผู้ป่วย
     */
    private function generatePatientReport($filters) {
        $sql = "SELECT p.*, 
                COUNT(a.id) as total_appointments,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_appointments,
                SUM(CASE WHEN a.status = 'completed' THEN s.price ELSE 0 END) as total_spent
                FROM patient p
                LEFT JOIN appointment a ON p.id = a.patient_id
                LEFT JOIN service s ON a.service_id = s.id
                WHERE p.created_at BETWEEN :date_from AND :date_to";

        $params = [
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to']
        ];

        if (!empty($filters['gender'])) {
            $sql .= " AND p.gender = :gender";
            $params['gender'] = $filters['gender'];
        }

        $sql .= " GROUP BY p.id ORDER BY p.created_at DESC";

        $stmt = $this->patientModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $patients = $stmt->fetchAll();

        // สถิติสรุป
        $summary = [
            'total_patients' => count($patients),
            'by_gender' => [],
            'by_age_group' => [],
            'total_revenue' => 0
        ];

        foreach ($patients as $patient) {
            // นับตามเพศ
            $gender = $patient['gender'];
            $summary['by_gender'][$gender] = ($summary['by_gender'][$gender] ?? 0) + 1;

            // นับตามกลุ่มอายุ
            $age = $this->calculateAge($patient['date_of_birth']);
            $ageGroup = $this->getAgeGroup($age);
            $summary['by_age_group'][$ageGroup] = ($summary['by_age_group'][$ageGroup] ?? 0) + 1;

            // คำนวณรายได้
            $summary['total_revenue'] += (float)$patient['total_spent'];
        }

        return [
            'report_type' => 'patients',
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => $summary,
            'data' => $patients
        ];
    }

    /**
     * สร้างข้อมูลรายงานทันตแพทย์
     */
    private function generateDentistReport($filters) {
        $sql = "SELECT d.*, 
                COUNT(a.id) as total_appointments,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_appointments,
                AVG(CASE WHEN a.status = 'completed' THEN s.price END) as avg_service_price
                FROM dentist d
                LEFT JOIN appointment a ON d.id = a.dentist_id
                LEFT JOIN service s ON a.service_id = s.id
                WHERE d.created_at BETWEEN :date_from AND :date_to";

        $params = [
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to']
        ];

        if (!empty($filters['specialization'])) {
            $sql .= " AND d.specialization LIKE :specialization";
            $params['specialization'] = "%{$filters['specialization']}%";
        }

        $sql .= " GROUP BY d.id ORDER BY d.created_at DESC";

        $stmt = $this->dentistModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $dentists = $stmt->fetchAll();

        // สถิติสรุป
        $summary = [
            'total_dentists' => count($dentists),
            'by_specialization' => [],
            'total_appointments' => 0,
            'completed_appointments' => 0
        ];

        foreach ($dentists as $dentist) {
            // นับตามความเชี่ยวชาญ
            $specialization = $dentist['specialization'] ?? 'ไม่ระบุ';
            $summary['by_specialization'][$specialization] = ($summary['by_specialization'][$specialization] ?? 0) + 1;

            // นับนัดหมาย
            $summary['total_appointments'] += (int)$dentist['total_appointments'];
            $summary['completed_appointments'] += (int)$dentist['completed_appointments'];
        }

        return [
            'report_type' => 'dentists',
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => $summary,
            'data' => $dentists
        ];
    }

    /**
     * สร้างข้อมูลรายงานการรักษา
     */
    private function generateTreatmentReport($filters) {
        $sql = "SELECT t.*, 
                p.name as patient_name,
                d.name as dentist_name,
                s.service_name,
                s.price
                FROM treatment_history t
                JOIN patient p ON t.patient_id = p.id
                JOIN dentist d ON t.dentist_id = d.id
                JOIN service s ON t.service_id = s.id
                WHERE t.treatment_date BETWEEN :date_from AND :date_to";

        $params = [
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to']
        ];

        if (!empty($filters['dentist_id'])) {
            $sql .= " AND t.dentist_id = :dentist_id";
            $params['dentist_id'] = $filters['dentist_id'];
        }

        if (!empty($filters['patient_id'])) {
            $sql .= " AND t.patient_id = :patient_id";
            $params['patient_id'] = $filters['patient_id'];
        }

        $sql .= " ORDER BY t.treatment_date DESC";

        $stmt = $this->treatmentModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $treatments = $stmt->fetchAll();

        // สถิติสรุป
        $summary = [
            'total_treatments' => count($treatments),
            'by_dentist' => [],
            'by_service' => [],
            'total_revenue' => 0
        ];

        foreach ($treatments as $treatment) {
            // นับตามทันตแพทย์
            $dentistName = $treatment['dentist_name'];
            $summary['by_dentist'][$dentistName] = ($summary['by_dentist'][$dentistName] ?? 0) + 1;

            // นับตามบริการ
            $serviceName = $treatment['service_name'];
            $summary['by_service'][$serviceName] = ($summary['by_service'][$serviceName] ?? 0) + 1;

            // คำนวณรายได้
            $summary['total_revenue'] += (float)$treatment['cost'];
        }

        return [
            'report_type' => 'treatments',
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => $summary,
            'data' => $treatments
        ];
    }

    /**
     * สร้างข้อมูลรายงานรายได้
     */
    private function generateRevenueReport($filters) {
        $groupBy = $filters['group_by'] ?? 'month';
        
        $dateFormat = match($groupBy) {
            'day' => '%Y-%m-%d',
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            'year' => '%Y',
            default => '%Y-%m'
        };

        $sql = "SELECT 
                DATE_FORMAT(t.treatment_date, :date_format) as period,
                COUNT(t.id) as total_treatments,
                SUM(t.cost) as total_revenue,
                AVG(t.cost) as avg_revenue_per_treatment
                FROM treatment_history t
                WHERE t.treatment_date BETWEEN :date_from AND :date_to
                GROUP BY DATE_FORMAT(t.treatment_date, :date_format)
                ORDER BY period DESC";

        $params = [
            'date_format' => $dateFormat,
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to']
        ];

        $stmt = $this->treatmentModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $revenueData = $stmt->fetchAll();

        // สถิติสรุป
        $summary = [
            'total_revenue' => array_sum(array_column($revenueData, 'total_revenue')),
            'total_treatments' => array_sum(array_column($revenueData, 'total_treatments')),
            'avg_revenue_per_treatment' => 0,
            'periods' => count($revenueData)
        ];

        if ($summary['total_treatments'] > 0) {
            $summary['avg_revenue_per_treatment'] = $summary['total_revenue'] / $summary['total_treatments'];
        }

        return [
            'report_type' => 'revenue',
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => $summary,
            'data' => $revenueData
        ];
    }

    /**
     * สร้างข้อมูลรายงานประสิทธิภาพทันตแพทย์
     */
    private function generateDentistPerformanceReport($filters) {
        $sql = "SELECT d.id, d.name, d.specialization,
                COUNT(a.id) as total_appointments,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_appointments,
                COUNT(CASE WHEN a.status = 'cancelled' THEN 1 END) as cancelled_appointments,
                COUNT(CASE WHEN a.status = 'no_show' THEN 1 END) as no_show_appointments,
                AVG(CASE WHEN a.status = 'completed' THEN s.price END) as avg_service_price,
                SUM(CASE WHEN a.status = 'completed' THEN s.price ELSE 0 END) as total_revenue
                FROM dentist d
                LEFT JOIN appointment a ON d.id = a.dentist_id
                LEFT JOIN service s ON a.service_id = s.id
                WHERE a.appointment_date BETWEEN :date_from AND :date_to";

        $params = [
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to']
        ];

        if (!empty($filters['dentist_id'])) {
            $sql .= " AND d.id = :dentist_id";
            $params['dentist_id'] = $filters['dentist_id'];
        }

        $sql .= " GROUP BY d.id ORDER BY total_revenue DESC";

        $stmt = $this->dentistModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $performanceData = $stmt->fetchAll();

        // คำนวณประสิทธิภาพ
        foreach ($performanceData as &$dentist) {
            $totalAppointments = (int)$dentist['total_appointments'];
            $completedAppointments = (int)$dentist['completed_appointments'];
            
            $dentist['completion_rate'] = $totalAppointments > 0 
                ? round(($completedAppointments / $totalAppointments) * 100, 2)
                : 0;
            
            $dentist['cancellation_rate'] = $totalAppointments > 0 
                ? round(((int)$dentist['cancelled_appointments'] / $totalAppointments) * 100, 2)
                : 0;
            
            $dentist['no_show_rate'] = $totalAppointments > 0 
                ? round(((int)$dentist['no_show_appointments'] / $totalAppointments) * 100, 2)
                : 0;
        }

        // สถิติสรุป
        $summary = [
            'total_dentists' => count($performanceData),
            'total_appointments' => array_sum(array_column($performanceData, 'total_appointments')),
            'total_revenue' => array_sum(array_column($performanceData, 'total_revenue')),
            'avg_completion_rate' => 0,
            'top_performer' => null
        ];

        if (count($performanceData) > 0) {
            $summary['avg_completion_rate'] = round(
                array_sum(array_column($performanceData, 'completion_rate')) / count($performanceData), 
                2
            );
            $summary['top_performer'] = $performanceData[0]['name'];
        }

        return [
            'report_type' => 'dentist-performance',
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => $summary,
            'data' => $performanceData
        ];
    }

    /**
     * สร้างรายงานแบบกำหนดเอง
     */
    private function generateCustomReport($reportType, $filters, $columns) {
        // ใช้ method ที่มีอยู่แล้วตาม report_type
        switch ($reportType) {
            case 'appointments':
                $reportData = $this->generateAppointmentReport($filters);
                break;
            case 'patients':
                $reportData = $this->generatePatientReport($filters);
                break;
            case 'dentists':
                $reportData = $this->generateDentistReport($filters);
                break;
            case 'treatments':
                $reportData = $this->generateTreatmentReport($filters);
                break;
            case 'revenue':
                $reportData = $this->generateRevenueReport($filters);
                break;
            case 'dentist-performance':
                $reportData = $this->generateDentistPerformanceReport($filters);
                break;
            default:
                throw new Exception('Invalid report type');
        }

        // กรอง columns ถ้ามีการระบุ
        if (!empty($columns) && isset($reportData['data'])) {
            $filteredData = [];
            foreach ($reportData['data'] as $row) {
                $filteredRow = [];
                foreach ($columns as $column) {
                    if (isset($row[$column])) {
                        $filteredRow[$column] = $row[$column];
                    }
                }
                $filteredData[] = $filteredRow;
            }
            $reportData['data'] = $filteredData;
            $reportData['selected_columns'] = $columns;
        }

        return $reportData;
    }

    /**
     * สร้าง PDF Report
     */
    private function generatePDFReport($reportType, $reportData) {
        // TODO: Implement PDF generation using TCPDF or similar library
        // For now, return JSON with PDF generation flag
        Response::success([
            'report_type' => $reportType,
            'format' => 'pdf',
            'message' => 'PDF generation not yet implemented',
            'data' => $reportData
        ], 'PDF report generation requested');
    }

    /**
     * สร้าง Excel Report
     */
    private function generateExcelReport($reportType, $reportData) {
        // TODO: Implement Excel generation using PhpSpreadsheet
        // For now, return JSON with Excel generation flag
        Response::success([
            'report_type' => $reportType,
            'format' => 'excel',
            'message' => 'Excel generation not yet implemented',
            'data' => $reportData
        ], 'Excel report generation requested');
    }

    /**
     * คำนวณอายุ
     */
    private function calculateAge($dateOfBirth) {
        $birthDate = new DateTime($dateOfBirth);
        $today = new DateTime();
        return $today->diff($birthDate)->y;
    }

    /**
     * กำหนดกลุ่มอายุ
     */
    private function getAgeGroup($age) {
        if ($age < 18) return 'เด็ก (0-17)';
        if ($age < 30) return 'วัยรุ่น (18-29)';
        if ($age < 50) return 'วัยกลางคน (30-49)';
        if ($age < 65) return 'วัยผู้ใหญ่ (50-64)';
        return 'ผู้สูงอายุ (65+)';
    }
}
