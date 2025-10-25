<?php
/**
 * Backend API Test Script
 * ใช้สำหรับทดสอบ API endpoints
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

// Test API endpoints
$endpoints = [
    'GET /api/auth/check' => 'Check authentication status',
    'POST /api/auth/login' => 'Login endpoint',
    'POST /api/auth/register' => 'Register endpoint',
    'GET /api/patients' => 'Get patients',
    'GET /api/dentists' => 'Get dentists',
    'GET /api/appointments' => 'Get appointments'
];

// Test response
$response = [
    'success' => true,
    'message' => 'Backend API is working!',
    'data' => [
        'timestamp' => date('Y-m-d H:i:s'),
        'server_time' => time(),
        'php_version' => PHP_VERSION,
        'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
        'available_endpoints' => $endpoints,
        'cors_enabled' => true,
        'api_base_url' => 'http://localhost/backend/api'
    ]
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>