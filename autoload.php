<?php

/**
 * Simple Autoloader for Dental Clinic API
 * Autoloader แบบง่ายสำหรับ API ระบบคลินิกทันตกรรม
 */

// กำหนด autoloader function
spl_autoload_register(function ($className) {
    // แปลง namespace เป็น file path
    $file = __DIR__ . '/' . str_replace('\\', '/', $className) . '.php';
    
    // ตรวจสอบว่าไฟล์มีอยู่หรือไม่
    if (file_exists($file)) {
        require_once $file;
        return true;
    }
    
    return false;
});

// โหลดไฟล์ที่จำเป็นตามลำดับ
$requiredFiles = [
    // Configuration
    'config/config.php',
    'config/database.php',
    
    // Utilities
    'utils/Logger.php',
    'utils/Response.php',
    'utils/Validator.php',
    'utils/JWTHandler.php',
    'utils/SessionAuth.php',
    
    // Middleware
    'middleware/AuthMiddleware.php',
    'middleware/RoleMiddleware.php',
    'middleware/RateLimitMiddleware.php',
    'middleware/CORSMiddleware.php',
    
    // Models
    'models/BaseModel.php',
    'models/User.php',
    'models/Patient.php',
    'models/Dentist.php',
    'models/HeadDentist.php',
    'models/Appointment.php',
    'models/Service.php',
    'models/TreatmentHistory.php',
    'models/Notification.php',
    
    // Controllers
    'controllers/AuthController.php',
    'controllers/PatientController.php',
    'controllers/DentistController.php',
    'controllers/HeadDentistController.php',
    'controllers/AppointmentController.php',
    'controllers/ServiceController.php',
    'controllers/TreatmentController.php',
    'controllers/NotificationController.php',
    
    // Routes
    'routes/api.php'
];

// โหลดไฟล์ทั้งหมด
foreach ($requiredFiles as $file) {
    $filePath = __DIR__ . '/' . $file;
    if (file_exists($filePath)) {
        require_once $filePath;
    } else {
        error_log("Required file not found: " . $filePath);
    }
}

// โหลดการตั้งค่า
Config::load();

// ตั้งค่า timezone
date_default_timezone_set(Config::get('app.timezone', 'Asia/Bangkok'));

// ตั้งค่า error reporting
if (Config::get('app.debug', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ตั้งค่า charset
ini_set('default_charset', Config::get('app.charset', 'UTF-8'));

// ตั้งค่า memory limit
ini_set('memory_limit', '256M');

// ตั้งค่า execution time
ini_set('max_execution_time', 30);