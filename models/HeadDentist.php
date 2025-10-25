<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Head Dentist Model
 * จัดการข้อมูลหัวหน้าทันตแพทย์
 */

class HeadDentist extends BaseModel {
    protected $table = 'head_dentist';

    /**
     * ดึงสถิติสำหรับ dashboard
     * @return array
     */
    public function getTotalAppointments() {
        $sql = "SELECT COUNT(*) as total FROM appointment";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * ดึงจำนวนนัดหมายที่รอมอบหมาย
     * @return int
     */
    public function getPendingAppointments() {
        $sql = "SELECT COUNT(*) as total FROM appointment WHERE status = 'pending'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * ดึงจำนวนนัดหมายที่เสร็จสิ้น
     * @return int
     */
    public function getCompletedAppointments() {
        $sql = "SELECT COUNT(*) as total FROM appointment WHERE status = 'completed'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * ดึงจำนวนผู้ป่วยทั้งหมด
     * @return int
     */
    public function getTotalPatients() {
        $sql = "SELECT COUNT(*) as total FROM patient";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * ดึงจำนวนทันตแพทย์ทั้งหมด
     * @return int
     */
    public function getTotalDentists() {
        $sql = "SELECT COUNT(*) as total FROM dentist";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * ดึงรายได้รวม
     * @return float
     */
    public function getTotalRevenue() {
        $sql = "SELECT SUM(cost) as total FROM treatment_history";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (float)$result['total'];
    }

    /**
     * ดึงจำนวนนัดหมายวันนี้
     * @return int
     */
    public function getTodayAppointments() {
        $today = date('Y-m-d');
        $sql = "SELECT COUNT(*) as total FROM appointment WHERE appointment_date = :today";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['today' => $today]);
        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * ดึงกิจกรรมล่าสุด
     * @param int $limit
     * @return array
     */
    public function getRecentActivity($limit = 10) {
        $sql = "SELECT 
                    'appointment' as type,
                    CONCAT('นัดหมายใหม่: ', s.service_name, ' - ', p.name) as message,
                    TIME(a.created_at) as time,
                    a.created_at
                FROM appointment a
                JOIN service s ON a.service_id = s.id
                JOIN patient p ON a.patient_id = p.id
                WHERE a.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                
                UNION ALL
                
                SELECT 
                    'treatment' as type,
                    CONCAT('บันทึกการรักษาเสร็จสิ้น: ', th.treatment_provided, ' - ', p.name) as message,
                    TIME(th.created_at) as time,
                    th.created_at
                FROM treatment_history th
                JOIN patient p ON th.patient_id = p.id
                WHERE th.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                
                ORDER BY created_at DESC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['limit' => $limit]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาหัวหน้าทันตแพทย์พร้อมสถิติการทำงาน
     * @param int $headDentistId
     * @return array|null
     */
    public function findWithStats($headDentistId) {
        $sql = "SELECT h.*,
                COUNT(DISTINCT a.id) as total_assignments,
                COUNT(CASE WHEN a.status = 'confirmed' THEN 1 END) as confirmed_assignments,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_assignments,
                COUNT(CASE WHEN a.status = 'cancelled' THEN 1 END) as cancelled_assignments,
                COUNT(CASE WHEN a.status = 'no_show' THEN 1 END) as no_show_assignments
                FROM {$this->table} h
                LEFT JOIN appointment a ON h.id = a.assigned_by
                WHERE h.id = :head_dentist_id
                GROUP BY h.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['head_dentist_id' => $headDentistId]);
        return $stmt->fetch();
    }

    /**
     * ค้นหานัดหมายที่รอมอบหมาย
     * @return array
     */
    public function findPendingAssignments() {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                s.duration_minutes,
                s.price
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                WHERE a.status = 'pending'
                AND a.dentist_id IS NULL
                ORDER BY a.created_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * ค้นหานัดหมายที่มอบหมายแล้วแต่ยังไม่ยืนยัน
     * @return array
     */
    public function findUnconfirmedAssignments() {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                d.name as dentist_name,
                d.specialization,
                h.name as assigned_by_name
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN head_dentist h ON a.assigned_by = h.id
                WHERE a.status = 'assigned'
                ORDER BY a.assigned_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาสถิติการมอบหมายงานรายเดือน
     * @param int $headDentistId
     * @param int $year
     * @param int $month
     * @return array|null
     */
    public function findMonthlyAssignmentStats($headDentistId, $year, $month) {
        $sql = "SELECT 
                COUNT(DISTINCT a.id) as monthly_assignments,
                COUNT(CASE WHEN a.status = 'confirmed' THEN 1 END) as confirmed_count,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_count,
                COUNT(CASE WHEN a.status = 'cancelled' THEN 1 END) as cancelled_count,
                COUNT(CASE WHEN a.status = 'no_show' THEN 1 END) as no_show_count,
                SUM(s.price) as total_revenue
                FROM {$this->table} h
                LEFT JOIN appointment a ON h.id = a.assigned_by 
                    AND YEAR(a.appointment_date) = :year 
                    AND MONTH(a.appointment_date) = :month
                LEFT JOIN service s ON a.service_id = s.id
                WHERE h.id = :head_dentist_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'head_dentist_id' => $headDentistId,
            'year' => $year,
            'month' => $month
        ]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาสถิติการทำงานของทันตแพทย์ทั้งหมด
     * @return array
     */
    public function findAllDentistPerformance() {
        $sql = "SELECT d.id,
                d.name,
                d.specialization,
                d.status,
                COUNT(DISTINCT a.id) as total_appointments,
                COUNT(DISTINCT th.id) as total_treatments,
                SUM(th.cost) as total_revenue,
                AVG(th.cost) as avg_treatment_cost,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_appointments,
                COUNT(CASE WHEN a.status = 'cancelled' THEN 1 END) as cancelled_appointments,
                ROUND((COUNT(CASE WHEN a.status = 'completed' THEN 1 END) * 100.0 / COUNT(DISTINCT a.id)), 2) as completion_rate
                FROM dentist d
                LEFT JOIN appointment a ON d.id = a.dentist_id
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                GROUP BY d.id, d.name, d.specialization, d.status
                ORDER BY total_revenue DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาสถิติรายได้รายเดือน
     * @param int $year
     * @param int $month
     * @return array|null
     */
    public function findMonthlyRevenue($year, $month) {
        $sql = "SELECT 
                SUM(th.cost) as total_revenue,
                COUNT(DISTINCT th.id) as total_treatments,
                COUNT(DISTINCT th.patient_id) as unique_patients,
                COUNT(DISTINCT th.dentist_id) as active_dentists,
                AVG(th.cost) as avg_treatment_cost
                FROM treatment_history th
                WHERE YEAR(th.treatment_date) = :year 
                AND MONTH(th.treatment_date) = :month";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'year' => $year,
            'month' => $month
        ]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาสถิติผู้ป่วยรายเดือน
     * @param int $year
     * @param int $month
     * @return array|null
     */
    public function findMonthlyPatientStats($year, $month) {
        $sql = "SELECT 
                COUNT(DISTINCT p.id) as total_patients,
                COUNT(DISTINCT CASE WHEN MONTH(p.created_at) = :month AND YEAR(p.created_at) = :year THEN p.id END) as new_patients,
                COUNT(DISTINCT CASE WHEN MONTH(a.appointment_date) = :month AND YEAR(a.appointment_date) = :year THEN a.patient_id END) as active_patients
                FROM patient p
                LEFT JOIN appointment a ON p.id = a.patient_id
                WHERE YEAR(p.created_at) <= :year";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'year' => $year,
            'month' => $month
        ]);
        return $stmt->fetch();
    }

    /**
     * ค้นหานัดหมายที่ใกล้หมดอายุ (ยังไม่ยืนยัน)
     * @param int $days
     * @return array
     */
    public function findExpiringAssignments($days = 3) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                d.name as dentist_name,
                DATEDIFF(a.appointment_date, CURDATE()) as days_until_appointment
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                WHERE a.status = 'assigned'
                AND a.appointment_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                ORDER BY a.appointment_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['days' => $days]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาสถิติการใช้งานบริการ
     * @param int $year
     * @param int $month
     * @return array
     */
    public function findServiceUsageStats($year, $month) {
        $sql = "SELECT s.id,
                s.service_name,
                s.price,
                COUNT(DISTINCT a.id) as total_appointments,
                COUNT(DISTINCT th.id) as completed_treatments,
                SUM(th.cost) as total_revenue,
                AVG(th.cost) as avg_cost
                FROM service s
                LEFT JOIN appointment a ON s.id = a.service_id 
                    AND YEAR(a.appointment_date) = :year 
                    AND MONTH(a.appointment_date) = :month
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                GROUP BY s.id, s.service_name, s.price
                ORDER BY total_revenue DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'year' => $year,
            'month' => $month
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ตรวจสอบว่า email ซ้ำหรือไม่
     * @param string $email
     * @param int $excludeId
     * @return bool
     */
    public function isEmailDuplicate($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = :email";
        $params = ['email' => $email];

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }

    /**
     * ตรวจสอบว่า license number ซ้ำหรือไม่
     * @param string $licenseNumber
     * @param int $excludeId
     * @return bool
     */
    public function isLicenseDuplicate($licenseNumber, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE license_number = :license_number";
        $params = ['license_number' => $licenseNumber];

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }
}








