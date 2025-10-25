<?php
/**
 * Health Check Script
 * ใช้สำหรับตรวจสอบสถานะของ Backend
 */

// กำหนดค่าเริ่มต้น
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Bangkok');
header('Content-Type: application/json; charset=utf-8');

// CORS will be handled by CORSMiddleware if accessed through index.php

// Load autoloader
require_once __DIR__ . '/autoload.php';

// Check database connection
$dbStatus = 'unknown';
$dbError = null;

try {
    // Try to create database instance
    $db = new Database();
    $connection = $db->getConnection();
    
    if ($connection) {
        $dbStatus = 'connected';
    } else {
        $dbStatus = 'failed';
        $dbError = 'Failed to get database connection';
    }
} catch (Exception $e) {
    $dbStatus = 'error';
    $dbError = $e->getMessage();
}

// Check required files
$requiredFiles = [
    'autoload.php',
    'config/config.php',
    'config/database.php',
    'utils/Response.php',
    'utils/Validator.php',
    'utils/JWTHandler.php',
    'utils/Logger.php',
    'middleware/AuthMiddleware.php',
    'middleware/RoleMiddleware.php',
    'middleware/RateLimitMiddleware.php',
    'middleware/CORSMiddleware.php',
    'routes/api.php'
];

$missingFiles = [];
foreach ($requiredFiles as $file) {
    if (!file_exists(__DIR__ . '/' . $file)) {
        $missingFiles[] = $file;
    }
}

// Check if autoloader can load
$autoloaderStatus = 'unknown';
$autoloaderError = null;

try {
    if (file_exists(__DIR__ . '/autoload.php')) {
        require_once __DIR__ . '/autoload.php';
        $autoloaderStatus = 'loaded';
    } else {
        $autoloaderStatus = 'not_found';
        $autoloaderError = 'Autoloader file not found';
    }
} catch (Exception $e) {
    $autoloaderStatus = 'error';
    $autoloaderError = $e->getMessage();
}

// Health check response
$response = [
    'success' => true,
    'message' => 'Health check completed',
    'data' => [
        'timestamp' => date('Y-m-d H:i:s'),
        'server_time' => time(),
        'php_version' => PHP_VERSION,
        'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
        'http_host' => $_SERVER['HTTP_HOST'] ?? '',
        'http_origin' => $_SERVER['HTTP_ORIGIN'] ?? '',
        'database' => [
            'status' => $dbStatus,
            'error' => $dbError
        ],
        'autoloader' => [
            'status' => $autoloaderStatus,
            'error' => $autoloaderError
        ],
        'files' => [
            'missing' => $missingFiles,
            'all_required_files_present' => empty($missingFiles)
        ],
        'environment' => [
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'timezone' => date_default_timezone_get(),
            'display_errors' => ini_get('display_errors'),
            'error_reporting' => ini_get('error_reporting')
        ]
    ]
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>