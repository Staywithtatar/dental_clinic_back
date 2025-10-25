<?php
/**
 * Backend Login Test Script
 * ใช้สำหรับทดสอบ login endpoint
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

// Test login data
$testUsers = [
    [
        'username' => 'head01',
        'password' => 'password123',
        'role' => 'head_dentist'
    ],
    [
        'username' => 'dentist01',
        'password' => 'password123',
        'role' => 'dentist'
    ],
    [
        'username' => 'patient01',
        'password' => 'password123',
        'role' => 'patient'
    ]
];

// Test response
$response = [
    'success' => true,
    'message' => 'Login test endpoint is working!',
    'data' => [
        'timestamp' => date('Y-m-d H:i:s'),
        'server_time' => time(),
        'test_users' => $testUsers,
        'login_endpoint' => 'http://localhost/backend/api/auth/login',
        'cors_enabled' => true
    ]
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>