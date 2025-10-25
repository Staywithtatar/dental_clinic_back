<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Appointment Model
 * จัดการข้อมูลนัดหมาย
 */

class Appointment extends BaseModel {
    protected $table = 'appointment';

    /**
     * ค้นหานัดหมายตามสถานะ
     * @param string $status
     * @return array
     */
    public function findByStatus($status) {
        $sql = "SELECT a.*, 
                CONCAT(p.name, '') as patient_name,
                CONCAT(d.name, '') as dentist_name,
                s.service_name as service_name
                FROM {$this->table} a
                LEFT JOIN patient p ON a.patient_id = p.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN service s ON a.service_id = s.id
                WHERE a.status = :status
                ORDER BY a.appointment_date ASC, a.appointment_time ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหานัดหมายที่กำลังจะมาถึง
     * @param string $fromDate
     * @return array
     */
    public function findUpcoming($fromDate) {
        $sql = "SELECT a.*, 
                CONCAT(p.name, '') as patient_name,
                CONCAT(d.name, '') as dentist_name,
                s.service_name as service_name
                FROM {$this->table} a
                LEFT JOIN patient p ON a.patient_id = p.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN service s ON a.service_id = s.id
                WHERE a.appointment_date >= :from_date
                AND a.status IN ('pending', 'assigned', 'confirmed')
                ORDER BY a.appointment_date ASC, a.appointment_time ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['from_date' => $fromDate]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหานัดหมายตามวันที่
     * @param string $date
     * @return array
     */
    public function findByDate($date) {
        $sql = "SELECT a.*, 
                CONCAT(p.name, '') as patient_name,
                CONCAT(d.name, '') as dentist_name,
                s.service_name as service_name
                FROM {$this->table} a
                LEFT JOIN patient p ON a.patient_id = p.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN service s ON a.service_id = s.id
                WHERE a.appointment_date = :date
                ORDER BY a.appointment_time ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['date' => $date]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหานัดหมายตามทันตแพทย์
     * @param int $dentistId
     * @return array
     */
    public function findByDentist($dentistId) {
        return $this->findAll(['dentist_id' => $dentistId]);
    }

    /**
     * ค้นหานัดหมายตามผู้ป่วย
     * @param int $patientId
     * @return array
     */
    public function findByPatient($patientId) {
        return $this->findAll(['patient_id' => $patientId]);
    }

    /**
     * ค้นหานัดหมายพร้อมข้อมูลที่เกี่ยวข้อง
     * @param int $appointmentId
     * @return array|null
     */
    public function findWithDetails($appointmentId) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                p.email as patient_email,
                s.service_name,
                s.description as service_description,
                s.duration_minutes,
                s.price,
                d.name as dentist_name,
                d.specialization,
                d.phone as dentist_phone,
                h.name as assigned_by_name
                FROM {$this->table} a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN head_dentist h ON a.assigned_by = h.id
                WHERE a.id = :appointment_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['appointment_id' => $appointmentId]);
        return $stmt->fetch();
    }

    /**
     * ค้นหานัดหมายวันนี้
     * @param int $dentistId
     * @return array
     */
    public function findTodayAppointments($dentistId = null) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                s.duration_minutes,
                s.price
                FROM {$this->table} a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                WHERE a.appointment_date = CURDATE()";

        $params = [];

        if ($dentistId) {
            $sql .= " AND a.dentist_id = :dentist_id";
            $params['dentist_id'] = $dentistId;
        }

        $sql .= " ORDER BY a.appointment_time ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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
                FROM {$this->table} a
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
    public function findAssignedButNotConfirmed() {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                d.name as dentist_name,
                d.specialization,
                h.name as assigned_by_name
                FROM {$this->table} a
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
     * ค้นหานัดหมายที่ใกล้หมดอายุ
     * @param int $days
     * @return array
     */
    public function findExpiringAppointments($days = 3) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                d.name as dentist_name,
                DATEDIFF(a.appointment_date, CURDATE()) as days_until_appointment
                FROM {$this->table} a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                WHERE a.status IN ('assigned', 'confirmed')
                AND a.appointment_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                ORDER BY a.appointment_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['days' => $days]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาช่วงเวลาว่างของทันตแพทย์
     * @param int $dentistId
     * @param string $date
     * @param int $duration
     * @return array
     */
    public function findAvailableTimeSlots($dentistId, $date, $duration = 60) {
        $sql = "SELECT TIME_FORMAT(time_slot, '%H:%i') as available_time
                FROM (
                    SELECT '09:00:00' as time_slot UNION ALL
                    SELECT '10:00:00' UNION ALL
                    SELECT '11:00:00' UNION ALL
                    SELECT '13:00:00' UNION ALL
                    SELECT '14:00:00' UNION ALL
                    SELECT '15:00:00' UNION ALL
                    SELECT '16:00:00'
                ) slots
                WHERE time_slot NOT IN (
                    SELECT appointment_time 
                    FROM {$this->table} 
                    WHERE dentist_id = :dentist_id 
                    AND appointment_date = :date
                    AND status NOT IN ('cancelled', 'no_show')
                )
                AND ADDTIME(time_slot, INTERVAL :duration MINUTE) <= '17:00:00'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'dentist_id' => $dentistId,
            'date' => $date,
            'duration' => $duration
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ตรวจสอบการซ้อนทับของนัดหมาย
     * @param int $dentistId
     * @param string $date
     * @param string $time
     * @param int $duration
     * @param int $excludeId
     * @return bool
     */
    public function hasTimeConflict($dentistId, $date, $time, $duration, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}
                WHERE dentist_id = :dentist_id
                AND appointment_date = :date
                AND status NOT IN ('cancelled', 'no_show')
                AND (
                    (appointment_time <= :time1 AND DATE_ADD(appointment_time, INTERVAL 60 MINUTE) > :time2)
                    OR (appointment_time < DATE_ADD(:time3, INTERVAL :duration MINUTE) AND DATE_ADD(appointment_time, INTERVAL 60 MINUTE) > :time4)
                )";

        $params = [
            'dentist_id' => $dentistId,
            'date' => $date,
            'time1' => $time,
            'time2' => $time,
            'time3' => $time,
            'time4' => $time,
            'duration' => $duration
        ];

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
     * มอบหมายนัดหมายให้ทันตแพทย์
     * @param int $appointmentId
     * @param int $dentistId
     * @param int $assignedBy
     * @return bool
     */
    public function assignToDentist($appointmentId, $dentistId, $assignedBy) {
        return $this->update($appointmentId, [
            'dentist_id' => $dentistId,
            'status' => 'assigned'
        ]);
    }

    /**
     * ยืนยันการรับเคส
     * @param int $appointmentId
     * @return bool
     */
    public function confirmAppointment($appointmentId) {
        return $this->update($appointmentId, [
            'status' => 'confirmed'
        ]);
    }

    /**
     * เริ่มการรักษา
     * @param int $appointmentId
     * @return bool
     */
    public function startTreatment($appointmentId) {
        return $this->update($appointmentId, [
            'status' => 'in_progress'
        ]);
    }

    /**
     * เสร็จสิ้นการรักษา
     * @param int $appointmentId
     * @return bool
     */
    public function completeAppointment($appointmentId) {
        return $this->update($appointmentId, [
            'status' => 'completed'
        ]);
    }

    /**
     * ยกเลิกนัดหมาย
     * @param int $appointmentId
     * @return bool
     */
    public function cancelAppointment($appointmentId) {
        return $this->update($appointmentId, [
            'status' => 'cancelled'
        ]);
    }

    /**
     * ตั้งสถานะ no show
     * @param int $appointmentId
     * @return bool
     */
    public function markNoShow($appointmentId) {
        return $this->update($appointmentId, [
            'status' => 'no_show'
        ]);
    }

    /**
     * ค้นหานัดหมายพร้อมการกรอง
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function search($filters = [], $limit = 20, $offset = 0) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                d.name as dentist_name,
                h.name as assigned_by_name
                FROM {$this->table} a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN head_dentist h ON a.assigned_by = h.id";

        $params = [];
        $conditions = [];

        if (!empty($filters['status'])) {
            $conditions[] = "a.status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['patient_id'])) {
            $conditions[] = "a.patient_id = :patient_id";
            $params['patient_id'] = $filters['patient_id'];
        }

        if (!empty($filters['dentist_id'])) {
            $conditions[] = "a.dentist_id = :dentist_id";
            $params['dentist_id'] = $filters['dentist_id'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "a.appointment_date >= :date_from";
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "a.appointment_date <= :date_to";
            $params['date_to'] = $filters['date_to'];
        }

        if (!empty($filters['patient_name'])) {
            $conditions[] = "p.name LIKE :patient_name";
            $params['patient_name'] = "%{$filters['patient_name']}%";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาขั้นสูงสำหรับนัดหมาย
     * @param array $filters
     * @param string $searchTerm
     * @param int $page
     * @param int $limit
     * @param string $sortBy
     * @param string $sortOrder
     * @return array
     */
    public function advancedSearch($filters = [], $searchTerm = '', $page = 1, $limit = 20, $sortBy = 'appointment_date', $sortOrder = 'ASC') {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                p.email as patient_email,
                s.service_name,
                s.duration_minutes,
                s.price,
                d.name as dentist_name,
                d.specialization as dentist_specialization,
                h.name as assigned_by_name
                FROM {$this->table} a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN head_dentist h ON a.assigned_by = h.id";

        $params = [];
        $conditions = [];

        // ค้นหาจาก search term
        if (!empty($searchTerm)) {
            $conditions[] = "(p.name LIKE :search_term 
                           OR p.phone LIKE :search_term 
                           OR p.email LIKE :search_term 
                           OR s.service_name LIKE :search_term 
                           OR d.name LIKE :search_term 
                           OR a.notes LIKE :search_term)";
            $params['search_term'] = "%{$searchTerm}%";
        }

        // กรองตาม filters
        if (!empty($filters['status'])) {
            $conditions[] = "a.status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['patient_id'])) {
            $conditions[] = "a.patient_id = :patient_id";
            $params['patient_id'] = $filters['patient_id'];
        }

        if (!empty($filters['dentist_id'])) {
            $conditions[] = "a.dentist_id = :dentist_id";
            $params['dentist_id'] = $filters['dentist_id'];
        }

        if (!empty($filters['service_id'])) {
            $conditions[] = "a.service_id = :service_id";
            $params['service_id'] = $filters['service_id'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "a.appointment_date >= :date_from";
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "a.appointment_date <= :date_to";
            $params['date_to'] = $filters['date_to'];
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        // เรียงลำดับ
        $allowedSortFields = ['appointment_date', 'appointment_time', 'status', 'patient_name', 'dentist_name', 'service_name'];
        $sortBy = in_array($sortBy, $allowedSortFields) ? $sortBy : 'appointment_date';
        $sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';
        
        $sql .= " ORDER BY a.{$sortBy} {$sortOrder}";
        $sql .= " LIMIT :limit OFFSET :offset";
        
        $params['limit'] = $limit;
        $params['offset'] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();

        // นับจำนวนทั้งหมด
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} a
                     JOIN patient p ON a.patient_id = p.id
                     JOIN service s ON a.service_id = s.id
                     LEFT JOIN dentist d ON a.dentist_id = d.id
                     LEFT JOIN head_dentist h ON a.assigned_by = h.id";
        
        if (!empty($conditions)) {
            $countSql .= " WHERE " . implode(' AND ', $conditions);
        }

        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];

        return [
            'data' => $appointments,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total_items' => $total,
                'items_per_page' => $limit
            ],
            'filters' => $filters,
            'search_term' => $searchTerm
        ];
    }

    /**
     * ค้นหาอย่างรวดเร็วสำหรับ Global Search
     * @param string $searchTerm
     * @param int $limit
     * @param int $patientId
     * @return array
     */
    public function quickSearch($searchTerm, $limit = 10, $patientId = null) {
        $sql = "SELECT a.id, a.appointment_date, a.appointment_time, a.status,
                p.name as patient_name,
                s.service_name,
                d.name as dentist_name
                FROM {$this->table} a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                WHERE (p.name LIKE :search_term 
                       OR s.service_name LIKE :search_term 
                       OR d.name LIKE :search_term 
                       OR a.notes LIKE :search_term)";

        $params = ['search_term' => "%{$searchTerm}%"];

        if ($patientId) {
            $sql .= " AND a.patient_id = :patient_id";
            $params['patient_id'] = $patientId;
        }

        $sql .= " ORDER BY a.appointment_date DESC LIMIT :limit";
        $params['limit'] = $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาสถิติการนัดหมาย
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    public function findAppointmentStats($dateFrom, $dateTo) {
        $sql = "SELECT 
                COUNT(*) as total_appointments,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'assigned' THEN 1 END) as assigned_count,
                COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_count,
                COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_count,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_count,
                COUNT(CASE WHEN status = 'no_show' THEN 1 END) as no_show_count
                FROM {$this->table}
                WHERE appointment_date BETWEEN :date_from AND :date_to";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
        return $stmt->fetch();
    }

}







