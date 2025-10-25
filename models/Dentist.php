<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Dentist Model
 * จัดการข้อมูลทันตแพทย์
 */

class Dentist extends BaseModel {
    protected $table = 'dentist';

    /**
     * ค้นหาทันตแพทย์ตาม email
     * @param string $email
     * @return array|null
     */
    public function findByEmail($email) {
        return $this->findOne(['email' => $email]);
    }

    /**
     * ค้นหาทันตแพทย์ที่ active
     * @return array
     */
    public function findActive() {
        return $this->findAll(['status' => 'active']);
    }

    /**
     * ค้นหาทันตแพทย์ตาม specialization
     * @param string $specialization
     * @return array
     */
    public function findBySpecialization($specialization) {
        return $this->findAll(['specialization' => $specialization]);
    }

    /**
     * ค้นหาทันตแพทย์พร้อมสถิติการทำงาน
     * @param int $dentistId
     * @return array|null
     */
    public function findWithPerformance($dentistId) {
        $sql = "SELECT d.*,
                COUNT(DISTINCT a.id) as total_appointments,
                COUNT(DISTINCT th.id) as total_treatments,
                SUM(th.cost) as total_revenue,
                AVG(th.cost) as avg_treatment_cost,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_appointments,
                COUNT(CASE WHEN a.status = 'cancelled' THEN 1 END) as cancelled_appointments
                FROM {$this->table} d
                LEFT JOIN appointment a ON d.id = a.dentist_id
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                WHERE d.id = :dentist_id
                GROUP BY d.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['dentist_id' => $dentistId]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาทันตแพทย์พร้อมนัดหมายวันนี้
     * @param int $dentistId
     * @return array
     */
    public function findTodayAppointments($dentistId) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                s.duration_minutes
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                WHERE a.dentist_id = :dentist_id
                AND a.appointment_date = CURDATE()
                AND a.status IN ('confirmed', 'in_progress')
                ORDER BY a.appointment_time ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['dentist_id' => $dentistId]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาทันตแพทย์พร้อมนัดหมายที่รอการยืนยัน
     * @param int $dentistId
     * @return array
     */
    public function findPendingAppointments($dentistId) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                s.duration_minutes,
                h.name as assigned_by_name
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN head_dentist h ON a.assigned_by = h.id
                WHERE a.dentist_id = :dentist_id
                AND a.status = 'assigned'
                ORDER BY a.assigned_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['dentist_id' => $dentistId]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาทันตแพทย์พร้อมข้อมูลการรักษาล่าสุด
     * @param int $dentistId
     * @param int $limit
     * @return array
     */
    public function findRecentTreatments($dentistId, $limit = 10) {
        $sql = "SELECT th.*, 
                p.name as patient_name,
                s.service_name,
                a.appointment_date,
                a.appointment_time
                FROM treatment_history th
                JOIN patient p ON th.patient_id = p.id
                JOIN service s ON th.service_id = s.id
                JOIN appointment a ON th.appointment_id = a.id
                WHERE th.dentist_id = :dentist_id
                ORDER BY th.treatment_date DESC, th.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'dentist_id' => $dentistId,
            'limit' => $limit
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาทันตแพทย์พร้อมสถิติรายเดือน
     * @param int $dentistId
     * @param int $year
     * @param int $month
     * @return array|null
     */
    public function findMonthlyStats($dentistId, $year, $month) {
        $sql = "SELECT 
                COUNT(DISTINCT a.id) as monthly_appointments,
                COUNT(DISTINCT th.id) as monthly_treatments,
                SUM(th.cost) as monthly_revenue,
                AVG(th.cost) as avg_monthly_cost,
                COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_count,
                COUNT(CASE WHEN a.status = 'cancelled' THEN 1 END) as cancelled_count
                FROM {$this->table} d
                LEFT JOIN appointment a ON d.id = a.dentist_id 
                    AND YEAR(a.appointment_date) = :year 
                    AND MONTH(a.appointment_date) = :month
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                WHERE d.id = :dentist_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'dentist_id' => $dentistId,
            'year' => $year,
            'month' => $month
        ]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาทันตแพทย์ที่ว่างในช่วงเวลาที่กำหนด
     * @param string $date
     * @param string $time
     * @param int $duration
     * @return array
     */
    public function findAvailableDentists($date, $time, $duration = 60) {
        $sql = "SELECT d.* FROM {$this->table} d
                WHERE d.status = 'active'
                AND d.id NOT IN (
                    SELECT DISTINCT dentist_id FROM appointment 
                    WHERE appointment_date = :date
                    AND dentist_id IS NOT NULL
                    AND status NOT IN ('cancelled', 'no_show')
                    AND (
                        (appointment_time <= :time AND ADDTIME(appointment_time, INTERVAL 60 MINUTE) > :time)
                        OR (appointment_time < ADDTIME(:time, INTERVAL :duration MINUTE) AND ADDTIME(appointment_time, INTERVAL 60 MINUTE) > :time)
                    )
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'date' => $date,
            'time' => $time,
            'duration' => $duration
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาทันตแพทย์พร้อมข้อมูลนัดหมายในอนาคต
     * @param int $dentistId
     * @param int $days
     * @return array
     */
    public function findUpcomingAppointments($dentistId, $days = 7) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                s.duration_minutes
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                WHERE a.dentist_id = :dentist_id
                AND a.appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :days DAY)
                AND a.status IN ('confirmed', 'assigned')
                ORDER BY a.appointment_date ASC, a.appointment_time ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'dentist_id' => $dentistId,
            'days' => $days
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

    /**
     * ค้นหาทันตแพทย์พร้อมข้อมูลการทำงานรายวัน
     * @param int $dentistId
     * @param string $date
     * @return array
     */
    public function findDailySchedule($dentistId, $date) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                s.duration_minutes,
                s.price
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                WHERE a.dentist_id = :dentist_id
                AND a.appointment_date = :date
                ORDER BY a.appointment_time ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'dentist_id' => $dentistId,
            'date' => $date
        ]);
        return $stmt->fetchAll();
    }
}












