<?php

require_once __DIR__ . '/config.php';

/**
 * Database Configuration
 * การตั้งค่าการเชื่อมต่อฐานข้อมูล
 */

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $charset;
    private $options;
    public $conn;

    public function __construct() {
        // โหลดการตั้งค่าจาก config
        Config::load();
        
        $this->host = Config::get('database.host', 'localhost');
        $this->db_name = Config::get('database.database', 'dental_clinic');
        $this->username = Config::get('database.username', 'root');
        $this->password = Config::get('database.password', '');
        $this->charset = Config::get('database.charset', 'utf8mb4');
        $this->options = Config::get('database.options', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }

    /**
     * สร้างการเชื่อมต่อฐานข้อมูล
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $this->conn = new PDO($dsn, $this->username, $this->password, $this->options);
            
            // ตั้งค่าเพิ่มเติม
            $this->conn->exec("SET NAMES " . $this->charset);
            $this->conn->exec("SET time_zone = '+07:00'");
            
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            throw new Exception("Database connection failed");
        }

        return $this->conn;
    }

    /**
     * ปิดการเชื่อมต่อฐานข้อมูล
     */
    public function closeConnection() {
        $this->conn = null;
    }

    /**
     * ตรวจสอบการเชื่อมต่อฐานข้อมูล
     * @return bool
     */
    public function testConnection() {
        try {
            $this->getConnection();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * ดึงข้อมูลการตั้งค่าฐานข้อมูล
     * @return array
     */
    public function getConfig() {
        return [
            'host' => $this->host,
            'database' => $this->db_name,
            'username' => $this->username,
            'charset' => $this->charset
        ];
    }
}