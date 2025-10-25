<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * User Model
 * จัดการข้อมูลผู้ใช้ระบบ
 */

class User extends BaseModel {
    protected $table = 'user';

    /**
     * ค้นหาผู้ใช้ตาม username
     * @param string $username
     * @return array|null
     */
    public function findByUsername($username) {
        return $this->findOne(['username' => $username]);
    }

    /**
     * ค้นหาผู้ใช้ตาม email
     * @param string $email
     * @return array|null
     */
    public function findByEmail($email) {
        return $this->findOne(['email' => $email]);
    }

    /**
     * ตรวจสอบรหัสผ่าน
     * @param string $password รหัสผ่านที่ผู้ใช้ป้อน
     * @param string $hashedPassword รหัสผ่านที่เข้ารหัสแล้วในฐานข้อมูล
     * @return bool
     */
    public function verifyPassword($password, $hashedPassword) {
        return password_verify($password, $hashedPassword);
    }

    /**
     * เข้ารหัสรหัสผ่าน
     * @param string $password
     * @return string
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * สร้างผู้ใช้ใหม่
     * @param array $data
     * @return int ID ของผู้ใช้ที่สร้างใหม่
     */
    public function createUser($data) {
        // เข้ารหัสรหัสผ่าน
        if (isset($data['password'])) {
            $data['password'] = $this->hashPassword($data['password']);
        }

        return $this->create($data);
    }

    /**
     * อัปเดตรหัสผ่าน
     * @param int $userId
     * @param string $newPassword
     * @return bool
     */
    public function updatePassword($userId, $newPassword) {
        $hashedPassword = $this->hashPassword($newPassword);
        return $this->update($userId, ['password' => $hashedPassword]);
    }

    /**
     * อัปเดตเวลาล็อกอินล่าสุด
     * @param int $userId
     * @return bool
     */
    public function updateLastLogin($userId) {
        return $this->update($userId, ['last_login' => date('Y-m-d H:i:s')]);
    }

    /**
     * เปลี่ยนสถานะผู้ใช้
     * @param int $userId
     * @param bool $isActive
     * @return bool
     */
    public function updateStatus($userId, $isActive) {
        return $this->update($userId, ['is_active' => $isActive ? 1 : 0]);
    }

    /**
     * ค้นหาผู้ใช้ตาม role
     * @param string $role
     * @return array
     */
    public function findByRole($role) {
        return $this->findAll(['role' => $role]);
    }

    /**
     * ค้นหาผู้ใช้ตาม ref_id และ role
     * @param int $refId
     * @param string $role
     * @return array|null
     */
    public function findByRefIdAndRole($refId, $role) {
        return $this->findOne([
            'ref_id' => $refId,
            'role' => $role
        ]);
    }

    /**
     * ตรวจสอบว่า username หรือ email ซ้ำหรือไม่
     * @param string $username
     * @param string $email
     * @param int $excludeId ID ที่จะไม่นับรวม (สำหรับการแก้ไข)
     * @return array รายการข้อมูลที่ซ้ำ
     */
    public function checkDuplicateCredentials($username, $email, $excludeId = null) {
        $sql = "SELECT username, email FROM {$this->table} WHERE (username = :username OR email = :email)";
        $params = [
            'username' => $username,
            'email' => $email
        ];

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาผู้ใช้พร้อมข้อมูลที่เกี่ยวข้อง
     * @param int $userId
     * @return array|null
     */
    public function findUserWithDetails($userId) {
        $sql = "SELECT u.*, ";
        
        // เพิ่มข้อมูลตาม role
        $sql .= "CASE 
            WHEN u.role = 'patient' THEN p.name
            WHEN u.role = 'dentist' THEN d.name
            WHEN u.role = 'head_dentist' THEN h.name
            ELSE NULL
        END as full_name,
        CASE 
            WHEN u.role = 'patient' THEN p.phone
            WHEN u.role = 'dentist' THEN d.phone
            WHEN u.role = 'head_dentist' THEN h.phone
            ELSE NULL
        END as phone
        FROM {$this->table} u
        LEFT JOIN patient p ON u.role = 'patient' AND u.ref_id = p.id
        LEFT JOIN dentist d ON u.role = 'dentist' AND u.ref_id = d.id
        LEFT JOIN head_dentist h ON u.role = 'head_dentist' AND u.ref_id = h.id
        WHERE u.id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch();
    }
}












