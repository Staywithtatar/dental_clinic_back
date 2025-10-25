<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Patient Model
 * จัดการข้อมูลผู้ป่วย
 */

class Patient extends BaseModel {
    protected $table = 'patient';

    /**
     * ค้นหาผู้ป่วยตาม email
     * @param string $email
     * @return array|null
     */
    public function findByEmail($email) {
        return $this->findOne(['email' => $email]);
    }

    /**
     * ค้นหาผู้ป่วยตามเบอร์โทรศัพท์
     * @param string $phone
     * @return array|null
     */
    public function findByPhone($phone) {
        return $this->findOne(['phone' => $phone]);
    }

    /**
     * ค้นหาผู้ป่วยตามชื่อ (LIKE search)
     * @param string $name
     * @return array
     */
    public function searchByName($name) {
        $sql = "SELECT * FROM {$this->table} WHERE name LIKE :name ORDER BY name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['name' => "%{$name}%"]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาผู้ป่วยพร้อมข้อมูลนัดหมายล่าสุด
     * @param int $patientId
     * @return array|null
     */
    public function findWithLastAppointment($patientId) {
        $sql = "SELECT p.*, 
                a.id as last_appointment_id,
                a.appointment_date as last_appointment_date,
                a.status as last_appointment_status,
                s.service_name as last_service_name
                FROM {$this->table} p
                LEFT JOIN appointment a ON p.id = a.patient_id
                LEFT JOIN service s ON a.service_id = s.id
                WHERE p.id = :patient_id
                ORDER BY a.appointment_date DESC, a.appointment_time DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['patient_id' => $patientId]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาผู้ป่วยพร้อมสถิติการรักษา
     * @param int $patientId
     * @return array|null
     */
    public function findWithStats($patientId) {
        $sql = "SELECT p.*,
                COUNT(DISTINCT a.id) as total_appointments,
                COUNT(DISTINCT th.id) as total_treatments,
                SUM(th.cost) as total_spent,
                MAX(a.appointment_date) as last_visit_date
                FROM {$this->table} p
                LEFT JOIN appointment a ON p.id = a.patient_id
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                WHERE p.id = :patient_id
                GROUP BY p.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['patient_id' => $patientId]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาผู้ป่วยใหม่ (สร้างในเดือนปัจจุบัน)
     * @return array
     */
    public function findNewPatients() {
        $sql = "SELECT * FROM {$this->table} 
                WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                AND YEAR(created_at) = YEAR(CURRENT_DATE())
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาผู้ป่วยที่ไม่ได้มานาน (มากกว่า 6 เดือน)
     * @return array
     */
    public function findInactivePatients() {
        $sql = "SELECT p.*, MAX(a.appointment_date) as last_appointment_date
                FROM {$this->table} p
                LEFT JOIN appointment a ON p.id = a.patient_id
                GROUP BY p.id
                HAVING last_appointment_date IS NULL 
                OR last_appointment_date < DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
                ORDER BY last_appointment_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาผู้ป่วยพร้อมข้อมูลการรักษา
     * @param int $patientId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function findTreatmentHistory($patientId, $limit = 10, $offset = 0) {
        $sql = "SELECT th.*, 
                s.service_name,
                d.name as dentist_name,
                a.appointment_date,
                a.appointment_time
                FROM treatment_history th
                JOIN service s ON th.service_id = s.id
                JOIN dentist d ON th.dentist_id = d.id
                JOIN appointment a ON th.appointment_id = a.id
                WHERE th.patient_id = :patient_id
                ORDER BY th.treatment_date DESC, th.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'patient_id' => $patientId,
            'limit' => $limit,
            'offset' => $offset
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาผู้ป่วยพร้อมข้อมูลนัดหมาย
     * @param int $patientId
     * @param string $status
     * @return array
     */
    public function findAppointments($patientId, $status = null) {
        $sql = "SELECT a.*, 
                s.service_name,
                s.duration_minutes,
                s.price,
                d.name as dentist_name,
                d.specialization,
                h.name as assigned_by_name
                FROM appointment a
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                LEFT JOIN head_dentist h ON a.assigned_by = h.id
                WHERE a.patient_id = :patient_id";

        $params = ['patient_id' => $patientId];

        if ($status) {
            $sql .= " AND a.status = :status";
            $params['status'] = $status;
        }

        $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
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
     * ค้นหาผู้ป่วยด้วยเงื่อนไขหลายตัว
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function search($filters = [], $limit = 20, $offset = 0) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];
        $conditions = [];

        if (!empty($filters['name'])) {
            $conditions[] = "name LIKE :name";
            $params['name'] = "%{$filters['name']}%";
        }

        if (!empty($filters['email'])) {
            $conditions[] = "email LIKE :email";
            $params['email'] = "%{$filters['email']}%";
        }

        if (!empty($filters['phone'])) {
            $conditions[] = "phone LIKE :phone";
            $params['phone'] = "%{$filters['phone']}%";
        }

        if (!empty($filters['gender'])) {
            $conditions[] = "gender = :gender";
            $params['gender'] = $filters['gender'];
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}












