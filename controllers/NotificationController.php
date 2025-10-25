<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../models/Notification.php';

/**
 * Notification Controller
 * จัดการข้อมูลการแจ้งเตือน
 */

class NotificationController {
    private $notificationModel;
    private $sessionAuth;

    public function __construct() {
        $this->notificationModel = new Notification();
        $this->sessionAuth = new SessionAuth();
    }

    /**
     * ดูการแจ้งเตือนของฉัน
     * GET /api/notifications
     */
    public function index() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $offset = ($page - 1) * $limit;

        $notifications = $this->notificationModel->findWithDetails($user['user_id'], $limit, $offset);
        
        Response::success($notifications, 'Notifications retrieved successfully');
    }

    /**
     * ดูการแจ้งเตือนที่ยังไม่ได้อ่าน
     * GET /api/notifications/unread
     */
    public function unread() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $notifications = $this->notificationModel->findUnreadByUser($user['user_id']);
        
        Response::success($notifications, 'Unread notifications retrieved successfully');
    }

    /**
     * ดูการแจ้งเตือนล่าสุด
     * GET /api/notifications/recent
     */
    public function recent() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $limit = (int)($_GET['limit'] ?? 10);
        $notifications = $this->notificationModel->findRecent($user['user_id'], $limit);
        
        Response::success($notifications, 'Recent notifications retrieved successfully');
    }

    /**
     * ดูการแจ้งเตือนตามประเภท
     * GET /api/notifications/type/:type
     */
    public function byType($type) {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $notifications = $this->notificationModel->findByUserAndType($user['user_id'], $type);
        
        Response::success($notifications, 'Notifications by type retrieved successfully');
    }

    /**
     * ทำเครื่องหมายว่าอ่านแล้ว
     * PUT /api/notifications/:id/read
     */
    public function markAsRead($id) {
        $notificationId = (int)$id;
        
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $notification = $this->notificationModel->findById($notificationId);
        
        if (!$notification) {
            Response::notFound('Notification not found');
        }

        // ตรวจสอบว่าการแจ้งเตือนเป็นของผู้ใช้คนนี้หรือไม่
        if ($notification['user_id'] != $user['user_id']) {
            Response::forbidden('You can only mark your own notifications as read');
        }

        $success = $this->notificationModel->markAsRead($notificationId);
        
        if (!$success) {
            Response::serverError('Failed to mark notification as read');
        }

        Response::success(null, 'Notification marked as read successfully');
    }

    /**
     * อ่านทั้งหมด
     * PUT /api/notifications/read-all
     */
    public function markAllAsRead() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $success = $this->notificationModel->markAllAsRead($user['user_id']);
        
        if (!$success) {
            Response::serverError('Failed to mark all notifications as read');
        }

        Response::success(null, 'All notifications marked as read successfully');
    }

    /**
     * ลบการแจ้งเตือน
     * DELETE /api/notifications/:id
     */
    public function delete($id) {
        $notificationId = (int)$id;
        
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $notification = $this->notificationModel->findById($notificationId);
        
        if (!$notification) {
            Response::notFound('Notification not found');
        }

        // ตรวจสอบว่าการแจ้งเตือนเป็นของผู้ใช้คนนี้หรือไม่
        if ($notification['user_id'] != $user['user_id']) {
            Response::forbidden('You can only delete your own notifications');
        }

        $success = $this->notificationModel->delete($notificationId);
        
        if (!$success) {
            Response::serverError('Failed to delete notification');
        }

        Response::success(null, 'Notification deleted successfully');
    }

    /**
     * นับจำนวนการแจ้งเตือนที่ยังไม่ได้อ่าน
     * GET /api/notifications/count
     */
    public function count() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $unreadCount = $this->notificationModel->countUnread($user['user_id']);
        
        Response::success(['unread_count' => $unreadCount], 'Unread notification count retrieved successfully');
    }

    /**
     * ดูสถิติการแจ้งเตือน
     * GET /api/notifications/stats
     */
    public function stats() {
        $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
        
        $stats = $this->notificationModel->findNotificationStats($user['user_id']);
        
        Response::success($stats, 'Notification statistics retrieved successfully');
    }

    /**
     * สร้างการแจ้งเตือนใหม่
     * POST /api/notifications
     */
    public function create() {
        $user = $this->roleMiddleware->requireHeadDentist();
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            Response::error('Invalid JSON input');
        }

        // ตรวจสอบข้อมูลนำเข้า
        $rules = [
            'user_id' => 'required|numeric',
            'type' => 'required|in:new_appointment,assignment,confirmation,reminder,cancellation',
            'title' => 'required|min:5|max:200',
            'message' => 'required|min:10|max:1000',
            'related_appointment_id' => 'numeric'
        ];

        list($errors, $data) = Validator::validateAndSanitize($input, $rules);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // สร้างการแจ้งเตือนใหม่
        $notificationData = [
            'user_id' => $data['user_id'],
            'type' => $data['type'],
            'title' => $data['title'],
            'message' => $data['message'],
            'related_appointment_id' => $data['related_appointment_id'] ?? null,
            'is_read' => 0
        ];

        $notificationId = $this->notificationModel->createNotification($notificationData);
        
        // ดึงข้อมูลการแจ้งเตือนที่สร้างใหม่
        $newNotification = $this->notificationModel->findById($notificationId);
        
        Response::success($newNotification, 'Notification created successfully', 201);
    }

    /**
     * ลบการแจ้งเตือนเก่า
     * DELETE /api/notifications/cleanup
     */
    public function cleanup() {
        $user = $this->roleMiddleware->requireHeadDentist();
        
        $days = (int)($_GET['days'] ?? 30);
        $deletedCount = $this->notificationModel->deleteOldNotifications($days);
        
        Response::success(['deleted_count' => $deletedCount], 'Old notifications cleaned up successfully');
    }
}
