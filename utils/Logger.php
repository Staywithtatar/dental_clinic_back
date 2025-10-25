<?php

/**
 * Logger Utility
 * จัดการการบันทึก log ต่างๆ
 */

class Logger {
    private static $logDir = __DIR__ . '/../logs/';
    private static $logLevel = 'INFO';
    
    const EMERGENCY = 'EMERGENCY';
    const ALERT = 'ALERT';
    const CRITICAL = 'CRITICAL';
    const ERROR = 'ERROR';
    const WARNING = 'WARNING';
    const NOTICE = 'NOTICE';
    const INFO = 'INFO';
    const DEBUG = 'DEBUG';

    /**
     * ตั้งค่า log directory
     * @param string $dir
     */
    public static function setLogDir($dir) {
        self::$logDir = $dir;
        
        // สร้าง directory ถ้ายังไม่มี
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    /**
     * ตั้งค่า log level
     * @param string $level
     */
    public static function setLogLevel($level) {
        self::$logLevel = $level;
    }

    /**
     * บันทึก log
     * @param string $level
     * @param string $message
     * @param array $context
     */
    public static function log($level, $message, $context = []) {
        $levels = [
            self::EMERGENCY => 0,
            self::ALERT => 1,
            self::CRITICAL => 2,
            self::ERROR => 3,
            self::WARNING => 4,
            self::NOTICE => 5,
            self::INFO => 6,
            self::DEBUG => 7
        ];

        $currentLevel = $levels[self::$logLevel] ?? 6;
        $messageLevel = $levels[$level] ?? 6;

        // ตรวจสอบว่า level นี้ควรบันทึกหรือไม่
        if ($messageLevel > $currentLevel) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logMessage = "[{$timestamp}] {$level}: {$message}{$contextStr}" . PHP_EOL;

        // บันทึกลงไฟล์
        $logFile = self::$logDir . date('Y-m-d') . '.log';
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);

        // บันทึกลง error log ของ PHP ด้วย
        if (in_array($level, [self::ERROR, self::CRITICAL, self::ALERT, self::EMERGENCY])) {
            error_log($logMessage);
        }
    }

    /**
     * บันทึก emergency log
     * @param string $message
     * @param array $context
     */
    public static function emergency($message, $context = []) {
        self::log(self::EMERGENCY, $message, $context);
    }

    /**
     * บันทึก alert log
     * @param string $message
     * @param array $context
     */
    public static function alert($message, $context = []) {
        self::log(self::ALERT, $message, $context);
    }

    /**
     * บันทึก critical log
     * @param string $message
     * @param array $context
     */
    public static function critical($message, $context = []) {
        self::log(self::CRITICAL, $message, $context);
    }

    /**
     * บันทึก error log
     * @param string $message
     * @param array $context
     */
    public static function error($message, $context = []) {
        self::log(self::ERROR, $message, $context);
    }

    /**
     * บันทึก warning log
     * @param string $message
     * @param array $context
     */
    public static function warning($message, $context = []) {
        self::log(self::WARNING, $message, $context);
    }

    /**
     * บันทึก notice log
     * @param string $message
     * @param array $context
     */
    public static function notice($message, $context = []) {
        self::log(self::NOTICE, $message, $context);
    }

    /**
     * บันทึก info log
     * @param string $message
     * @param array $context
     */
    public static function info($message, $context = []) {
        self::log(self::INFO, $message, $context);
    }

    /**
     * บันทึก debug log
     * @param string $message
     * @param array $context
     */
    public static function debug($message, $context = []) {
        self::log(self::DEBUG, $message, $context);
    }

    /**
     * บันทึก API request log
     * @param string $method
     * @param string $path
     * @param array $params
     * @param int $statusCode
     * @param float $executionTime
     */
    public static function logApiRequest($method, $path, $params = [], $statusCode = 200, $executionTime = 0) {
        $context = [
            'method' => $method,
            'path' => $path,
            'params' => $params,
            'status_code' => $statusCode,
            'execution_time' => $executionTime . 's',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];

        $level = $statusCode >= 400 ? self::WARNING : self::INFO;
        self::log($level, "API Request: {$method} {$path}", $context);
    }

    /**
     * บันทึก database query log
     * @param string $query
     * @param array $params
     * @param float $executionTime
     */
    public static function logDatabaseQuery($query, $params = [], $executionTime = 0) {
        $context = [
            'query' => $query,
            'params' => $params,
            'execution_time' => $executionTime . 's'
        ];

        self::debug('Database Query', $context);
    }

    /**
     * บันทึก authentication log
     * @param string $username
     * @param string $action
     * @param bool $success
     * @param string $ip
     */
    public static function logAuthentication($username, $action, $success, $ip = null) {
        $context = [
            'username' => $username,
            'action' => $action,
            'success' => $success,
            'ip' => $ip ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
        ];

        $level = $success ? self::INFO : self::WARNING;
        self::log($level, "Authentication: {$action} for {$username}", $context);
    }
}

