<?php

// กำหนดค่าเริ่มต้น
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Bangkok');
header('Content-Type: application/json; charset=utf-8');

// กำหนดค่าหน่วยความจำและเวลาการทำงานสูงสุด
ini_set('memory_limit', '256M');
ini_set('max_execution_time', 300); // 5 minutes

// โหลด Autoloader
require_once __DIR__ . '/autoload.php';

// Initialize Middlewares
$corsMiddleware = new CORSMiddleware();
$rateLimitMiddleware = new RateLimitMiddleware();

// Handle CORS Preflight Request
$corsMiddleware->handle();

// Apply Rate Limiting
$rateLimitMiddleware->checkRateLimit();

// สร้าง Router และตั้งค่า routes
$router = new Router();
$router->setupRoutes();

// Global Exception Handler
set_exception_handler(function ($exception) {
    Logger::error("Unhandled exception: " . $exception->getMessage(), [
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ]);
    Response::serverError('An unexpected error occurred.', ['debug' => $exception->getMessage()]);
});

// Global Error Handler
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        // This error code is not included in error_reporting
        return;
    }
    Logger::error("Unhandled error: {$message}", [
        'severity' => $severity,
        'file' => $file,
        'line' => $line
    ]);
    // Convert errors to exceptions for consistent handling, but only for critical errors
    if (in_array($severity, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        Response::serverError('A critical error occurred.', ['debug' => $message]);
        exit();
    }
    return true; // Don't execute PHP's internal error handler
});

// Dispatch the request
$router->dispatch();