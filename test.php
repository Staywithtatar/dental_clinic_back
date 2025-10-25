<?php
/**
 * Backend Test Script
 * ใช้สำหรับทดสอบว่า Backend ทำงานได้หรือไม่
 */

// กำหนดค่าเริ่มต้น
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Bangkok');
header('Content-Type: application/json; charset=utf-8');

// CORS Headers
// CORS will be handled by CORSMiddleware
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Test response
$response = [
    'success' => true,
    'message' => 'Backend is working!',
    'data' => [
        'timestamp' => date('Y-m-d H:i:s'),
        'server_time' => time(),
        'php_version' => PHP_VERSION,
        'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
        'http_host' => $_SERVER['HTTP_HOST'] ?? '',
        'http_origin' => $_SERVER['HTTP_ORIGIN'] ?? '',
        'http_referer' => $_SERVER['HTTP_REFERER'] ?? '',
    ]
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>