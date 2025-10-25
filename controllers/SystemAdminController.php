<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../utils/ErrorHandler.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Dentist.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/TreatmentHistory.php';

/**
 * System Admin Controller
 * จัดการการบริหารระบบและการตั้งค่า
 */
class SystemAdminController {
    private $userModel;
    private $patientModel;
    private $dentistModel;
    private $appointmentModel;
    private $serviceModel;
    private $treatmentModel;
    private $sessionAuth;

    public function __construct() {
        $this->userModel = new User();
        $this->patientModel = new Patient();
        $this->dentistModel = new Dentist();
        $this->appointmentModel = new Appointment();
        $this->serviceModel = new Service();
        $this->treatmentModel = new TreatmentHistory();
        $this->sessionAuth = new SessionAuth();
    }

    /**
     * ดึงข้อมูลภาพรวมระบบ
     * GET /api/admin/overview
     */
    public function getSystemOverview() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $overview = $this->generateSystemOverview();
            
            Response::success($overview, 'System overview retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'system overview retrieval');
        }
    }

    /**
     * จัดการผู้ใช้ระบบ
     * GET /api/admin/users
     */
    public function getUsers() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $role = $_GET['role'] ?? null;
            $status = $_GET['status'] ?? null;

            $users = $this->userModel->getAllUsers($page, $limit, $role, $status);
            
            Response::success($users, 'Users retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'users retrieval');
        }
    }

    /**
     * สร้างผู้ใช้ใหม่
     * POST /api/admin/users
     */
    public function createUser() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ErrorHandler::handleBusinessError('Invalid JSON input');
            }

            $newUser = $this->userModel->createUser($input);
            
            Response::success($newUser, 'User created successfully', 201);

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'user creation');
        }
    }

    /**
     * อัปเดตผู้ใช้
     * PUT /api/admin/users/{id}
     */
    public function updateUser($id) {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ErrorHandler::handleBusinessError('Invalid JSON input');
            }

            $updatedUser = $this->userModel->updateUser($id, $input);
            
            Response::success($updatedUser, 'User updated successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'user update');
        }
    }

    /**
     * ลบผู้ใช้
     * DELETE /api/admin/users/{id}
     */
    public function deleteUser($id) {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $this->userModel->deleteUser($id);
            
            Response::success(null, 'User deleted successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'user deletion');
        }
    }

    /**
     * จัดการการตั้งค่าระบบ
     * GET /api/admin/settings
     */
    public function getSystemSettings() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $settings = $this->getDefaultSettings();
            
            Response::success($settings, 'System settings retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'system settings retrieval');
        }
    }

    /**
     * อัปเดตการตั้งค่าระบบ
     * PUT /api/admin/settings
     */
    public function updateSystemSettings() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                ErrorHandler::handleBusinessError('Invalid JSON input');
            }

            $updatedSettings = $this->updateSettings($input);
            
            Response::success($updatedSettings, 'System settings updated successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'system settings update');
        }
    }

    /**
     * ดึงข้อมูล Log ระบบ
     * GET /api/admin/logs
     */
    public function getSystemLogs() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 50);
            $level = $_GET['level'] ?? null;
            $dateFrom = $_GET['date_from'] ?? null;
            $dateTo = $_GET['date_to'] ?? null;

            $logs = $this->getSystemLogsData($page, $limit, $level, $dateFrom, $dateTo);
            
            Response::success($logs, 'System logs retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'system logs retrieval');
        }
    }

    /**
     * สำรองข้อมูลระบบ
     * POST /api/admin/backup
     */
    public function createBackup() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $backupType = $_POST['backup_type'] ?? 'full'; // full, data, structure
            $includeFiles = $_POST['include_files'] ?? false;

            $backupInfo = $this->createSystemBackup($backupType, $includeFiles);
            
            Response::success($backupInfo, 'Backup created successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'backup creation');
        }
    }

    /**
     * คืนค่าข้อมูลระบบ
     * POST /api/admin/restore
     */
    public function restoreBackup() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['backup_file'])) {
                ErrorHandler::handleBusinessError('Backup file is required');
            }

            $restoreInfo = $this->restoreSystemBackup($input['backup_file']);
            
            Response::success($restoreInfo, 'Backup restored successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'backup restore');
        }
    }

    /**
     * ดึงข้อมูลประสิทธิภาพระบบ
     * GET /api/admin/performance
     */
    public function getSystemPerformance() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $performance = $this->getPerformanceMetrics();
            
            Response::success($performance, 'System performance retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'system performance retrieval');
        }
    }

    /**
     * ล้างข้อมูล Cache
     * POST /api/admin/clear-cache
     */
    public function clearCache() {
        try {
            $user = $this->sessionAuth->requireHeadDentist();
            
            $cacheType = $_POST['cache_type'] ?? 'all'; // all, sessions, temp, logs

            $result = $this->clearSystemCache($cacheType);
            
            Response::success($result, 'Cache cleared successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'cache clearing');
        }
    }

    /**
     * สร้างข้อมูลภาพรวมระบบ
     */
    private function generateSystemOverview() {
        // สถิติผู้ใช้
        $userStats = $this->getUserStatistics();
        
        // สถิติข้อมูล
        $dataStats = $this->getDataStatistics();
        
        // สถิติการใช้งาน
        $usageStats = $this->getUsageStatistics();
        
        // สถิติประสิทธิภาพ
        $performanceStats = $this->getPerformanceStatistics();

        return [
            'system_info' => [
                'version' => '1.0.0',
                'php_version' => PHP_VERSION,
                'server_time' => date('Y-m-d H:i:s'),
                'timezone' => date_default_timezone_get(),
                'memory_usage' => memory_get_usage(true),
                'memory_limit' => ini_get('memory_limit'),
            ],
            'user_statistics' => $userStats,
            'data_statistics' => $dataStats,
            'usage_statistics' => $usageStats,
            'performance_statistics' => $performanceStats,
        ];
    }

    /**
     * สถิติผู้ใช้
     */
    private function getUserStatistics() {
        $sql = "SELECT 
                COUNT(*) as total_users,
                COUNT(CASE WHEN role = 'head_dentist' THEN 1 END) as head_dentists,
                COUNT(CASE WHEN role = 'dentist' THEN 1 END) as dentists,
                COUNT(CASE WHEN role = 'patient' THEN 1 END) as patients,
                COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_users,
                COUNT(CASE WHEN is_active = 0 THEN 1 END) as inactive_users,
                COUNT(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as recent_logins
                FROM users";

        $stmt = $this->userModel->getDb()->prepare($sql);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * สถิติข้อมูล
     */
    private function getDataStatistics() {
        $stats = [];

        // นับข้อมูลในแต่ละตาราง
        $tables = ['appointment', 'patient', 'dentist', 'service', 'treatment_history', 'notification'];
        
        foreach ($tables as $table) {
            $sql = "SELECT COUNT(*) as count FROM {$table}";
            $stmt = $this->userModel->getDb()->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats[$table] = $result['count'];
        }

        return $stats;
    }

    /**
     * สถิติการใช้งาน
     */
    private function getUsageStatistics() {
        $sql = "SELECT 
                COUNT(*) as total_appointments,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_appointments,
                COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as appointments_last_30_days,
                AVG(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) * 100 as completion_rate
                FROM appointment";

        $stmt = $this->userModel->getDb()->prepare($sql);
        $stmt->execute();
        $appointmentStats = $stmt->fetch();

        $sql = "SELECT 
                COUNT(*) as total_treatments,
                SUM(cost) as total_revenue,
                AVG(cost) as avg_treatment_cost
                FROM treatment_history 
                WHERE treatment_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

        $stmt = $this->userModel->getDb()->prepare($sql);
        $stmt->execute();
        $treatmentStats = $stmt->fetch();

        return [
            'appointments' => $appointmentStats,
            'treatments' => $treatmentStats,
        ];
    }

    /**
     * สถิติประสิทธิภาพ
     */
    private function getPerformanceStatistics() {
        return [
            'database_size' => $this->getDatabaseSize(),
            'log_file_size' => $this->getLogFileSize(),
            'cache_status' => $this->getCacheStatus(),
            'error_count' => $this->getErrorCount(),
        ];
    }

    /**
     * ขนาดฐานข้อมูล
     */
    private function getDatabaseSize() {
        $sql = "SELECT 
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'DB Size in MB'
                FROM information_schema.tables 
                WHERE table_schema = DATABASE()";

        $stmt = $this->userModel->getDb()->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['DB Size in MB'] ?? 0;
    }

    /**
     * ขนาดไฟล์ Log
     */
    private function getLogFileSize() {
        $logPath = __DIR__ . '/../logs/';
        if (!is_dir($logPath)) {
            return 0;
        }

        $totalSize = 0;
        $files = glob($logPath . '*.log');
        foreach ($files as $file) {
            $totalSize += filesize($file);
        }

        return round($totalSize / 1024 / 1024, 2); // MB
    }

    /**
     * สถานะ Cache
     */
    private function getCacheStatus() {
        return [
            'enabled' => function_exists('apcu_enabled') ? apcu_enabled() : false,
            'memory_usage' => function_exists('apcu_sma_info') ? apcu_sma_info() : null,
        ];
    }

    /**
     * จำนวน Error
     */
    private function getErrorCount() {
        $logPath = __DIR__ . '/../logs/error.log';
        if (!file_exists($logPath)) {
            return 0;
        }

        $content = file_get_contents($logPath);
        return substr_count($content, '[ERROR]');
    }

    /**
     * การตั้งค่าเริ่มต้น
     */
    private function getDefaultSettings() {
        return [
            'system' => [
                'site_name' => 'Dental Clinic Management System',
                'site_description' => 'ระบบจัดการคลินิกทันตกรรม',
                'timezone' => 'Asia/Bangkok',
                'date_format' => 'Y-m-d',
                'time_format' => 'H:i:s',
                'language' => 'th',
            ],
            'appointment' => [
                'working_hours_start' => '09:00',
                'working_hours_end' => '17:00',
                'appointment_duration' => 60,
                'advance_booking_days' => 30,
                'cancellation_hours' => 24,
            ],
            'notification' => [
                'email_enabled' => false,
                'sms_enabled' => false,
                'push_enabled' => true,
                'reminder_hours' => 24,
            ],
            'security' => [
                'session_timeout' => 3600,
                'max_login_attempts' => 5,
                'password_min_length' => 8,
                'require_password_change' => false,
            ],
            'backup' => [
                'auto_backup_enabled' => false,
                'backup_frequency' => 'daily',
                'backup_retention_days' => 30,
            ],
        ];
    }

    /**
     * อัปเดตการตั้งค่า
     */
    private function updateSettings($settings) {
        // TODO: Implement settings storage (database or config file)
        // For now, return the settings as updated
        return $settings;
    }

    /**
     * ดึงข้อมูล Log ระบบ
     */
    private function getSystemLogsData($page, $limit, $level, $dateFrom, $dateTo) {
        $logPath = __DIR__ . '/../logs/';
        $logs = [];

        if (is_dir($logPath)) {
            $files = glob($logPath . '*.log');
            foreach ($files as $file) {
                $content = file_get_contents($file);
                $lines = explode("\n", $content);
                
                foreach ($lines as $line) {
                    if (empty(trim($line))) continue;
                    
                    $logEntry = $this->parseLogLine($line);
                    if ($logEntry) {
                        $logs[] = $logEntry;
                    }
                }
            }
        }

        // กรองตาม level
        if ($level) {
            $logs = array_filter($logs, function($log) use ($level) {
                return $log['level'] === $level;
            });
        }

        // กรองตามวันที่
        if ($dateFrom) {
            $logs = array_filter($logs, function($log) use ($dateFrom) {
                return $log['timestamp'] >= $dateFrom;
            });
        }

        if ($dateTo) {
            $logs = array_filter($logs, function($log) use ($dateTo) {
                return $log['timestamp'] <= $dateTo;
            });
        }

        // เรียงลำดับตามเวลา (ใหม่สุดก่อน)
        usort($logs, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });

        // Pagination
        $total = count($logs);
        $offset = ($page - 1) * $limit;
        $paginatedLogs = array_slice($logs, $offset, $limit);

        return [
            'data' => $paginatedLogs,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total_items' => $total,
                'items_per_page' => $limit,
            ],
        ];
    }

    /**
     * Parse Log Line
     */
    private function parseLogLine($line) {
        // Format: [YYYY-MM-DD HH:MM:SS] [LEVEL] Message
        if (preg_match('/^\[([^\]]+)\] \[([^\]]+)\] (.+)$/', $line, $matches)) {
            return [
                'timestamp' => $matches[1],
                'level' => $matches[2],
                'message' => $matches[3],
            ];
        }
        return null;
    }

    /**
     * สร้างสำรองข้อมูลระบบ
     */
    private function createSystemBackup($backupType, $includeFiles) {
        $backupDir = __DIR__ . '/../backups/';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $timestamp = date('Y-m-d_H-i-s');
        $backupFile = $backupDir . "backup_{$backupType}_{$timestamp}.sql";

        // สร้าง SQL dump
        $command = "mysqldump --user=" . DB_USER . " --password=" . DB_PASS . " --host=" . DB_HOST . " " . DB_NAME . " > " . $backupFile;
        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new Exception('Failed to create database backup');
        }

        return [
            'backup_file' => basename($backupFile),
            'backup_type' => $backupType,
            'file_size' => filesize($backupFile),
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * คืนค่าข้อมูลระบบ
     */
    private function restoreSystemBackup($backupFile) {
        $backupPath = __DIR__ . '/../backups/' . $backupFile;
        
        if (!file_exists($backupPath)) {
            throw new Exception('Backup file not found');
        }

        // Restore database
        $command = "mysql --user=" . DB_USER . " --password=" . DB_PASS . " --host=" . DB_HOST . " " . DB_NAME . " < " . $backupPath;
        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new Exception('Failed to restore database backup');
        }

        return [
            'restored_file' => $backupFile,
            'restored_at' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * ดึงข้อมูลประสิทธิภาพระบบ
     */
    private function getPerformanceMetrics() {
        return [
            'memory' => [
                'current_usage' => memory_get_usage(true),
                'peak_usage' => memory_get_peak_usage(true),
                'limit' => ini_get('memory_limit'),
            ],
            'database' => [
                'connection_count' => $this->getDatabaseConnectionCount(),
                'query_time' => $this->getAverageQueryTime(),
            ],
            'server' => [
                'load_average' => sys_getloadavg(),
                'disk_usage' => $this->getDiskUsage(),
                'uptime' => $this->getServerUptime(),
            ],
        ];
    }

    /**
     * จำนวนการเชื่อมต่อฐานข้อมูล
     */
    private function getDatabaseConnectionCount() {
        $sql = "SHOW STATUS LIKE 'Threads_connected'";
        $stmt = $this->userModel->getDb()->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['Value'] ?? 0;
    }

    /**
     * เวลาเฉลี่ยของ Query
     */
    private function getAverageQueryTime() {
        // This would require query profiling to be enabled
        return 0;
    }

    /**
     * การใช้ Disk
     */
    private function getDiskUsage() {
        $total = disk_total_space('.');
        $free = disk_free_space('.');
        $used = $total - $free;

        return [
            'total' => $total,
            'used' => $used,
            'free' => $free,
            'percentage' => round(($used / $total) * 100, 2),
        ];
    }

    /**
     * เวลาทำงานของ Server
     */
    private function getServerUptime() {
        if (function_exists('sys_getloadavg')) {
            $uptime = shell_exec('uptime');
            return $uptime ? trim($uptime) : 'Unknown';
        }
        return 'Unknown';
    }

    /**
     * ล้างข้อมูล Cache
     */
    private function clearSystemCache($cacheType) {
        $cleared = [];

        switch ($cacheType) {
            case 'all':
            case 'sessions':
                // Clear session files
                $sessionPath = session_save_path();
                if ($sessionPath && is_dir($sessionPath)) {
                    $files = glob($sessionPath . '/sess_*');
                    foreach ($files as $file) {
                        unlink($file);
                    }
                    $cleared['sessions'] = count($files);
                }
                break;

            case 'all':
            case 'temp':
                // Clear temp files
                $tempPath = sys_get_temp_dir();
                $files = glob($tempPath . '/php*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
                $cleared['temp'] = count($files);
                break;

            case 'all':
            case 'logs':
                // Clear old log files (keep last 7 days)
                $logPath = __DIR__ . '/../logs/';
                if (is_dir($logPath)) {
                    $files = glob($logPath . '*.log');
                    $clearedCount = 0;
                    foreach ($files as $file) {
                        if (filemtime($file) < strtotime('-7 days')) {
                            unlink($file);
                            $clearedCount++;
                        }
                    }
                    $cleared['logs'] = $clearedCount;
                }
                break;
        }

        return $cleared;
    }
}
