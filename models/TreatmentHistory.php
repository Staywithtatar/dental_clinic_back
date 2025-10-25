<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Treatment History Model
 * จัดการข้อมูลประวัติการรักษา
 */

class TreatmentHistory extends BaseModel {
    protected $table = 'treatment_history';

    /**
     * ค้นหาประวัติการรักษาตามผู้ป่วย
     * @param int $patientId
     * @return array
     */
    public function findByPatient($patientId) {
        return $this->findAll(['patient_id' => $patientId]);
    }

    /**
     * ค้นหาประวัติการรักษาตามทันตแพทย์
     * @param int $dentistId
     * @return array
     */
    public function findByDentist($dentistId) {
        return $this->findAll(['dentist_id' => $dentistId]);
    }

    /**
     * ค้นหาประวัติการรักษาตามวันที่
     * @param string $date
     * @return array
     */
    public function findByDate($date) {
        return $this->findAll(['treatment_date' => $date]);
    }

    /**
     * ค้นหาประวัติการรักษาพร้อมข้อมูลที่เกี่ยวข้อง
     * @param int $treatmentId
     * @return array|null
     */
    public function findWithDetails($treatmentId) {
        $sql = "SELECT th.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                p.email as patient_email,
                d.name as dentist_name,
                d.specialization,
                s.service_name,
                s.description as service_description,
                a.appointment_date,
                a.appointment_time,
                a.status as appointment_status
                FROM {$this->table} th
                JOIN patient p ON th.patient_id = p.id
                JOIN dentist d ON th.dentist_id = d.id
                JOIN service s ON th.service_id = s.id
                JOIN appointment a ON th.appointment_id = a.id
                WHERE th.id = :treatment_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['treatment_id' => $treatmentId]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาประวัติการรักษาล่าสุดของผู้ป่วย
     * @param int $patientId
     * @param int $limit
     * @return array
     */
    public function findRecentByPatient($patientId, $limit = 10) {
        $sql = "SELECT th.*, 
                s.service_name,
                d.name as dentist_name,
                a.appointment_date,
                a.appointment_time
                FROM {$this->table} th
                JOIN service s ON th.service_id = s.id
                JOIN dentist d ON th.dentist_id = d.id
                JOIN appointment a ON th.appointment_id = a.id
                WHERE th.patient_id = :patient_id
                ORDER BY th.treatment_date DESC, th.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'patient_id' => $patientId,
            'limit' => $limit
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาประวัติการรักษาล่าสุดของทันตแพทย์
     * @param int $dentistId
     * @param int $limit
     * @return array
     */
    public function findRecentByDentist($dentistId, $limit = 10) {
        $sql = "SELECT th.*, 
                p.name as patient_name,
                s.service_name,
                a.appointment_date,
                a.appointment_time
                FROM {$this->table} th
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
     * ค้นหาประวัติการรักษาตามช่วงวันที่
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    public function findByDateRange($dateFrom, $dateTo) {
        $sql = "SELECT th.*, 
                p.name as patient_name,
                d.name as dentist_name,
                s.service_name
                FROM {$this->table} th
                JOIN patient p ON th.patient_id = p.id
                JOIN dentist d ON th.dentist_id = d.id
                JOIN service s ON th.service_id = s.id
                WHERE th.treatment_date BETWEEN :date_from AND :date_to
                ORDER BY th.treatment_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาสถิติการรักษา
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    public function findTreatmentStats($dateFrom, $dateTo) {
        $sql = "SELECT 
                COUNT(*) as total_treatments,
                COUNT(DISTINCT patient_id) as unique_patients,
                COUNT(DISTINCT dentist_id) as active_dentists,
                COUNT(DISTINCT service_id) as services_used,
                SUM(cost) as total_revenue,
                AVG(cost) as avg_treatment_cost,
                MIN(cost) as min_treatment_cost,
                MAX(cost) as max_treatment_cost
                FROM {$this->table}
                WHERE treatment_date BETWEEN :date_from AND :date_to";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาสถิติการรักษาตามทันตแพทย์
     * @param int $dentistId
     * @param string $dateFrom
     * @param string $dateTo
     * @return array|null
     */
    public function findDentistTreatmentStats($dentistId, $dateFrom, $dateTo) {
        $sql = "SELECT 
                COUNT(*) as total_treatments,
                COUNT(DISTINCT patient_id) as unique_patients,
                COUNT(DISTINCT service_id) as services_provided,
                SUM(cost) as total_revenue,
                AVG(cost) as avg_treatment_cost
                FROM {$this->table}
                WHERE dentist_id = :dentist_id
                AND treatment_date BETWEEN :date_from AND :date_to";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'dentist_id' => $dentistId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาสถิติการรักษาตามบริการ
     * @param int $serviceId
     * @param string $dateFrom
     * @param string $dateTo
     * @return array|null
     */
    public function findServiceTreatmentStats($serviceId, $dateFrom, $dateTo) {
        $sql = "SELECT 
                COUNT(*) as total_treatments,
                COUNT(DISTINCT patient_id) as unique_patients,
                COUNT(DISTINCT dentist_id) as dentists_provided,
                SUM(cost) as total_revenue,
                AVG(cost) as avg_treatment_cost
                FROM {$this->table}
                WHERE service_id = :service_id
                AND treatment_date BETWEEN :date_from AND :date_to";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'service_id' => $serviceId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาประวัติการรักษาพร้อมการกรอง
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function search($filters = [], $limit = 20, $offset = 0) {
        $sql = "SELECT th.*, 
                p.name as patient_name,
                d.name as dentist_name,
                s.service_name
                FROM {$this->table} th
                JOIN patient p ON th.patient_id = p.id
                JOIN dentist d ON th.dentist_id = d.id
                JOIN service s ON th.service_id = s.id";

        $params = [];
        $conditions = [];

        if (!empty($filters['patient_id'])) {
            $conditions[] = "th.patient_id = :patient_id";
            $params['patient_id'] = $filters['patient_id'];
        }

        if (!empty($filters['dentist_id'])) {
            $conditions[] = "th.dentist_id = :dentist_id";
            $params['dentist_id'] = $filters['dentist_id'];
        }

        if (!empty($filters['service_id'])) {
            $conditions[] = "th.service_id = :service_id";
            $params['service_id'] = $filters['service_id'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "th.treatment_date >= :date_from";
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "th.treatment_date <= :date_to";
            $params['date_to'] = $filters['date_to'];
        }

        if (!empty($filters['patient_name'])) {
            $conditions[] = "p.name LIKE :patient_name";
            $params['patient_name'] = "%{$filters['patient_name']}%";
        }

        if (!empty($filters['dentist_name'])) {
            $conditions[] = "d.name LIKE :dentist_name";
            $params['dentist_name'] = "%{$filters['dentist_name']}%";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY th.treatment_date DESC, th.created_at DESC LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาการรักษาที่มีค่าใช้จ่ายสูงสุด
     * @param int $limit
     * @return array
     */
    public function findMostExpensiveTreatments($limit = 10) {
        $sql = "SELECT th.*, 
                p.name as patient_name,
                d.name as dentist_name,
                s.service_name
                FROM {$this->table} th
                JOIN patient p ON th.patient_id = p.id
                JOIN dentist d ON th.dentist_id = d.id
                JOIN service s ON th.service_id = s.id
                ORDER BY th.cost DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['limit' => $limit]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาการรักษาที่มีค่าใช้จ่ายต่ำสุด
     * @param int $limit
     * @return array
     */
    public function findLeastExpensiveTreatments($limit = 10) {
        $sql = "SELECT th.*, 
                p.name as patient_name,
                d.name as dentist_name,
                s.service_name
                FROM {$this->table} th
                JOIN patient p ON th.patient_id = p.id
                JOIN dentist d ON th.dentist_id = d.id
                JOIN service s ON th.service_id = s.id
                ORDER BY th.cost ASC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['limit' => $limit]);
        return $stmt->fetchAll();
    }
}












