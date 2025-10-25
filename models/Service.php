<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Service Model
 * จัดการข้อมูลบริการ
 */

class Service extends BaseModel {
    protected $table = 'service';

    /**
     * ค้นหาบริการที่ active
     * @return array
     */
    public function findActive() {
        return $this->findAll(['is_active' => 1]);
    }

    /**
     * ค้นหาบริการพร้อมสถิติการใช้งาน
     * @param int $serviceId
     * @return array|null
     */
    public function findWithStats($serviceId) {
        $sql = "SELECT s.*,
                COUNT(DISTINCT a.id) as total_appointments,
                COUNT(DISTINCT th.id) as completed_treatments,
                SUM(th.cost) as total_revenue,
                AVG(th.cost) as avg_cost
                FROM {$this->table} s
                LEFT JOIN appointment a ON s.id = a.service_id
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                WHERE s.id = :service_id
                GROUP BY s.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['service_id' => $serviceId]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาบริการพร้อมสถิติรายเดือน
     * @param int $year
     * @param int $month
     * @return array
     */
    public function findMonthlyStats($year, $month) {
        $sql = "SELECT s.id,
                s.service_name,
                s.price,
                COUNT(DISTINCT a.id) as monthly_appointments,
                COUNT(DISTINCT th.id) as monthly_treatments,
                SUM(th.cost) as monthly_revenue
                FROM {$this->table} s
                LEFT JOIN appointment a ON s.id = a.service_id 
                    AND YEAR(a.appointment_date) = :year 
                    AND MONTH(a.appointment_date) = :month
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                WHERE s.is_active = 1
                GROUP BY s.id, s.service_name, s.price
                ORDER BY monthly_revenue DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'year' => $year,
            'month' => $month
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาบริการที่ได้รับความนิยม
     * @param int $limit
     * @return array
     */
    public function findPopularServices($limit = 10) {
        $sql = "SELECT s.*,
                COUNT(DISTINCT a.id) as appointment_count,
                COUNT(DISTINCT th.id) as treatment_count
                FROM {$this->table} s
                LEFT JOIN appointment a ON s.id = a.service_id
                LEFT JOIN treatment_history th ON a.id = th.appointment_id
                WHERE s.is_active = 1
                GROUP BY s.id
                ORDER BY appointment_count DESC, treatment_count DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['limit' => $limit]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาบริการตามช่วงราคา
     * @param float $minPrice
     * @param float $maxPrice
     * @return array
     */
    public function findByPriceRange($minPrice, $maxPrice) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE is_active = 1 
                AND price BETWEEN :min_price AND :max_price
                ORDER BY price ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'min_price' => $minPrice,
            'max_price' => $maxPrice
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาบริการตามระยะเวลา
     * @param int $maxDuration
     * @return array
     */
    public function findByMaxDuration($maxDuration) {
        return $this->findAll([
            'is_active' => 1,
            'duration_minutes' => ['<=', $maxDuration]
        ]);
    }

    /**
     * ค้นหาบริการพร้อมการกรอง
     * @param array $filters
     * @return array
     */
    public function search($filters = []) {
        $sql = "SELECT * FROM {$this->table} WHERE is_active = 1";
        $params = [];

        if (!empty($filters['name'])) {
            $sql .= " AND service_name LIKE :name";
            $params['name'] = "%{$filters['name']}%";
        }

        if (!empty($filters['min_price'])) {
            $sql .= " AND price >= :min_price";
            $params['min_price'] = $filters['min_price'];
        }

        if (!empty($filters['max_price'])) {
            $sql .= " AND price <= :max_price";
            $params['max_price'] = $filters['max_price'];
        }

        if (!empty($filters['max_duration'])) {
            $sql .= " AND duration_minutes <= :max_duration";
            $params['max_duration'] = $filters['max_duration'];
        }

        $sql .= " ORDER BY service_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * เปลี่ยนสถานะบริการ
     * @param int $serviceId
     * @param bool $isActive
     * @return bool
     */
    public function updateStatus($serviceId, $isActive) {
        return $this->update($serviceId, ['is_active' => $isActive ? 1 : 0]);
    }

    /**
     * ค้นหาบริการที่ไม่ได้ใช้ในระยะเวลาที่กำหนด
     * @param int $months
     * @return array
     */
    public function findUnusedServices($months = 6) {
        $sql = "SELECT s.* FROM {$this->table} s
                WHERE s.is_active = 1
                AND s.id NOT IN (
                    SELECT DISTINCT service_id 
                    FROM appointment 
                    WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
                )
                ORDER BY s.service_name";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['months' => $months]);
        return $stmt->fetchAll();
    }
}












