<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Notification Model
 * จัดการข้อมูลการแจ้งเตือน
 */

class Notification extends BaseModel {
    protected $table = 'notification';

    /**
     * ค้นหาการแจ้งเตือนตามผู้ใช้
     * @param int $userId
     * @return array
     */
    public function findByUser($userId) {
        return $this->findAll(['user_id' => $userId]);
    }

    /**
     * ค้นหาการแจ้งเตือนที่ยังไม่ได้อ่าน
     * @param int $userId
     * @return array
     */
    public function findUnreadByUser($userId) {
        return $this->findAll(['user_id' => $userId, 'is_read' => 0]);
    }

    /**
     * ค้นหาการแจ้งเตือนตามประเภท
     * @param string $type
     * @return array
     */
    public function findByType($type) {
        return $this->findAll(['type' => $type]);
    }

    /**
     * ค้นหาการแจ้งเตือนตามนัดหมาย
     * @param int $appointmentId
     * @return array
     */
    public function findByAppointment($appointmentId) {
        return $this->findAll(['related_appointment_id' => $appointmentId]);
    }

    /**
     * สร้างการแจ้งเตือนใหม่ (แบบเรียบง่าย)
     * @param array $data
     * @return int ID ของการแจ้งเตือนที่สร้างใหม่
     */
    public function createSimpleNotification($data) {
        try {
            // ตรวจสอบข้อมูลที่จำเป็น
            if (empty($data['user_id']) || empty($data['type']) || empty($data['title']) || empty($data['message'])) {
                error_log("Missing required notification data");
                return false;
            }
            
            // เพิ่ม created_at ถ้าไม่มี
            if (!isset($data['created_at'])) {
                $data['created_at'] = date('Y-m-d H:i:s');
            }
            
            // สร้าง SQL query แบบง่าย
            $sql = "INSERT INTO {$this->table} (user_id, type, title, message, is_read, created_at) VALUES (:user_id, :type, :title, :message, 0, :created_at)";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                'user_id' => $data['user_id'],
                'type' => $data['type'],
                'title' => $data['title'],
                'message' => $data['message'],
                'created_at' => $data['created_at']
            ]);
            
            if (!$result) {
                error_log("Failed to execute notification insert");
                return false;
            }
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Simple notification creation failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * ทำเครื่องหมายว่าอ่านแล้ว
     * @param int $notificationId
     * @return bool
     */
    public function markAsRead($notificationId) {
        return $this->update($notificationId, ['is_read' => 1]);
    }

    /**
     * ทำเครื่องหมายว่าอ่านแล้วทั้งหมดของผู้ใช้
     * @param int $userId
     * @return bool
     */
    public function markAllAsRead($userId) {
        $sql = "UPDATE {$this->table} SET is_read = 1 WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $userId]);
    }

    /**
     * ค้นหาการแจ้งเตือนพร้อมข้อมูลที่เกี่ยวข้อง
     * @param int $userId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function findWithDetails($userId, $limit = 20, $offset = 0) {
        $sql = "SELECT n.*, 
                a.appointment_date,
                a.appointment_time,
                p.name as patient_name,
                s.service_name,
                d.name as dentist_name
                FROM {$this->table} n
                LEFT JOIN appointment a ON n.related_appointment_id = a.id
                LEFT JOIN patient p ON a.patient_id = p.id
                LEFT JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                WHERE n.user_id = :user_id
                ORDER BY n.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'limit' => $limit,
            'offset' => $offset
        ]);
        return $stmt->fetchAll();
    }

    /**
     * ค้นหาการแจ้งเตือนล่าสุด
     * @param int $userId
     * @param int $limit
     * @return array
     */
    public function findRecent($userId, $limit = 10) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE user_id = :user_id
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'limit' => $limit
        ]);
        return $stmt->fetchAll();
    }

    /**
     * นับจำนวนการแจ้งเตือนที่ยังไม่ได้อ่าน
     * @param int $userId
     * @return int
     */
    public function countUnread($userId) {
        return $this->count(['user_id' => $userId, 'is_read' => 0]);
    }

    /**
     * ลบการแจ้งเตือนเก่า (มากกว่า 30 วัน)
     * @param int $days
     * @return int จำนวนการแจ้งเตือนที่ลบ
     */
    public function deleteOldNotifications($days = 30) {
        $sql = "DELETE FROM {$this->table} 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['days' => $days]);
        return $stmt->rowCount();
    }

    /**
     * สร้างการแจ้งเตือนสำหรับนัดหมายใหม่
     * @param int $appointmentId
     * @param int $headDentistId
     * @return int
     */
    public function createNewAppointmentNotification($appointmentId, $headDentistId) {
        $data = [
            'user_id' => $headDentistId,
            'type' => 'new_appointment',
            'title' => 'นัดหมายใหม่',
            'message' => "มีนัดหมายใหม่ที่รอการอนุมัติ (ID: {$appointmentId})"
        ];
        return $this->createSimpleNotification($data);
    }

    /**
     * สร้างการแจ้งเตือนสำหรับการมอบหมายงาน
     * @param int $appointmentId
     * @param int $dentistId
     * @param string $patientName
     * @return int
     */
    public function createAssignmentNotification($appointmentId, $dentistId, $patientName) {
        $data = [
            'user_id' => (int)$dentistId,
            'type' => 'assignment',
            'title' => 'ได้รับมอบหมายเคสใหม่',
            'message' => "ได้รับมอบหมายเคสของ " . ($patientName ?: 'ผู้ป่วย') . " (ID: {$appointmentId})"
        ];
        
        return $this->createSimpleNotification($data);
    }

    /**
     * สร้างการแจ้งเตือนสำหรับการยืนยันนัดหมาย
     * @param int $appointmentId
     * @param int $patientId
     * @param string $dentistName
     * @return int
     */
    public function createConfirmationNotification($appointmentId, $patientId, $dentistName) {
        $data = [
            'user_id' => (int)$patientId,
            'type' => 'confirmation',
            'title' => 'นัดหมายได้รับการยืนยัน',
            'message' => "นัดหมายของคุณได้รับการยืนยันโดย " . ($dentistName ?: 'ทันตแพทย์') . " (ID: {$appointmentId})"
        ];
        
        return $this->createSimpleNotification($data);
    }

    /**
     * สร้างการแจ้งเตือนเตือนล่วงหน้า
     * @param int $appointmentId
     * @param int $userId
     * @param string $patientName
     * @param string $appointmentDate
     * @param string $appointmentTime
     * @return int
     */
    public function createReminderNotification($appointmentId, $userId, $patientName, $appointmentDate, $appointmentTime) {
        $data = [
            'user_id' => $userId,
            'type' => 'reminder',
            'title' => 'เตือนนัดหมาย',
            'message' => "นัดหมายของ {$patientName} ในวันที่ {$appointmentDate} เวลา {$appointmentTime}",
            'related_appointment_id' => $appointmentId,
            'is_read' => 0
        ];
        return $this->createNotification($data);
    }

    /**
     * สร้างการแจ้งเตือนสำหรับการยกเลิกนัดหมาย
     * @param int $appointmentId
     * @param int $userId
     * @param string $patientName
     * @return int
     */
    public function createCancellationNotification($appointmentId, $userId, $patientName) {
        $data = [
            'user_id' => $userId,
            'type' => 'cancellation',
            'title' => 'นัดหมายถูกยกเลิก',
            'message' => "นัดหมายของ {$patientName} ถูกยกเลิก",
            'related_appointment_id' => $appointmentId,
            'is_read' => 0
        ];
        return $this->createNotification($data);
    }

    /**
     * ค้นหาการแจ้งเตือนตามประเภทและผู้ใช้
     * @param int $userId
     * @param string $type
     * @return array
     */
    public function findByUserAndType($userId, $type) {
        return $this->findAll(['user_id' => $userId, 'type' => $type]);
    }

    /**
     * ค้นหาสถิติการแจ้งเตือน
     * @param int $userId
     * @return array
     */
    public function findNotificationStats($userId) {
        $sql = "SELECT 
                COUNT(*) as total_notifications,
                COUNT(CASE WHEN is_read = 0 THEN 1 END) as unread_count,
                COUNT(CASE WHEN type = 'new_appointment' THEN 1 END) as new_appointment_count,
                COUNT(CASE WHEN type = 'assignment' THEN 1 END) as assignment_count,
                COUNT(CASE WHEN type = 'confirmation' THEN 1 END) as confirmation_count,
                COUNT(CASE WHEN type = 'reminder' THEN 1 END) as reminder_count,
                COUNT(CASE WHEN type = 'cancellation' THEN 1 END) as cancellation_count
                FROM {$this->table}
                WHERE user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch();
    }
}












