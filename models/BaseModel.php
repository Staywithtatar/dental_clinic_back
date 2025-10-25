<?php

require_once __DIR__ . '/../config/database.php';

/**
 * Base Model Class
 * คลาสพื้นฐานสำหรับ Models ทั้งหมด
 */

abstract class BaseModel {
    protected $db;
    protected $table;
    protected $primary_key = 'id';

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /**
     * Get database connection
     * @return PDO
     */
    public function getDb() {
        return $this->db;
    }

    /**
     * ค้นหาข้อมูลทั้งหมด
     * @param array $conditions เงื่อนไขการค้นหา
     * @param int $limit จำนวนข้อมูลที่ต้องการ
     * @param int $offset ตำแหน่งเริ่มต้น
     * @return array
     */
    public function findAll($conditions = [], $limit = null, $offset = 0) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $whereClause[] = "{$field} = :{$field}";
                $params[$field] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }

        if ($limit) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $params['limit'] = $limit;
            $params['offset'] = $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาข้อมูลตาม ID
     * @param int $id
     * @return array|null
     */
    public function findById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primary_key} = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * ค้นหาข้อมูลแรกที่ตรงเงื่อนไข
     * @param array $conditions
     * @return array|null
     */
    public function findOne($conditions) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $whereClause[] = "{$field} = :{$field}";
                $params[$field] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * สร้างข้อมูลใหม่
     * @param array $data
     * @return int ID ของข้อมูลที่สร้างใหม่
     */
    public function create($data) {
        $fields = array_keys($data);
        $placeholders = ':' . implode(', :', $fields);
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") VALUES ({$placeholders})";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);
        
        return $this->db->lastInsertId();
    }

    /**
     * อัปเดตข้อมูล
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        $fields = [];
        foreach (array_keys($data) as $field) {
            $fields[] = "{$field} = :{$field}";
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE {$this->primary_key} = :id";
        $data['id'] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    /**
     * ลบข้อมูล
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primary_key} = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * นับจำนวนข้อมูล
     * @param array $conditions
     * @return int
     */
    public function count($conditions = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $whereClause[] = "{$field} = :{$field}";
                $params[$field] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    /**
     * ดำเนินการ SQL query โดยตรง
     * @param string $sql
     * @param array $params
     * @return PDOStatement
     */
    protected function query($sql, $params = []) {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * เริ่มต้น transaction
     */
    public function beginTransaction() {
        $this->db->beginTransaction();
    }

    /**
     * commit transaction
     */
    public function commit() {
        $this->db->commit();
    }

    /**
     * rollback transaction
     */
    public function rollback() {
        $this->db->rollback();
    }

    /**
     * ตรวจสอบว่ามี active transaction หรือไม่
     */
    public function inTransaction() {
        return $this->db->inTransaction();
    }

    /**
     * ดึง database connection
     */
    public function getConnection() {
        return $this->db;
    }
}
