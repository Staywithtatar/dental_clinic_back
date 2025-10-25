<?php

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/PatientController.php';
require_once __DIR__ . '/../controllers/DentistController.php';
require_once __DIR__ . '/../controllers/HeadDentistController.php';
require_once __DIR__ . '/../controllers/AppointmentController.php';
require_once __DIR__ . '/../controllers/ServiceController.php';
require_once __DIR__ . '/../controllers/TreatmentController.php';
require_once __DIR__ . '/../controllers/NotificationController.php';
require_once __DIR__ . '/../controllers/SearchController.php';
require_once __DIR__ . '/../controllers/ReportController.php';
require_once __DIR__ . '/../controllers/CalendarController.php';
require_once __DIR__ . '/../controllers/SystemAdminController.php';

/**
 * API Routes
 * กำหนด routes ทั้งหมดสำหรับ API
 */

class Router {
    private $routes = [];
    private $method;
    private $path;

    public function __construct() {
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // ลบ /backend จาก path
        $this->path = str_replace('/backend', '', $this->path);
    }

    /**
     * กำหนด route
     * @param string $method HTTP method
     * @param string $path URL path
     * @param callable $handler Handler function
     */
    public function route($method, $path, $handler) {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler
        ];
    }

    /**
     * กำหนด GET route
     */
    public function get($path, $handler) {
        $this->route('GET', $path, $handler);
    }

    /**
     * กำหนด POST route
     */
    public function post($path, $handler) {
        $this->route('POST', $path, $handler);
    }

    /**
     * กำหนด PUT route
     */
    public function put($path, $handler) {
        $this->route('PUT', $path, $handler);
    }

    /**
     * กำหนด DELETE route
     */
    public function delete($path, $handler) {
        $this->route('DELETE', $path, $handler);
    }

    /**
     * ดำเนินการ routing
     */
    public function dispatch() {
        // จัดการ OPTIONS request สำหรับ CORS preflight
        if ($this->method === 'OPTIONS') {
            $this->handlePreflightRequest();
            return;
        }

        foreach ($this->routes as $route) {
            if ($this->matchRoute($route)) {
                $this->executeHandler($route);
                return;
            }
        }
        
        // ไม่พบ route ที่ตรงกัน
        Response::error('Route not found', [
            'path' => $this->path,
            'method' => $this->method,
            'available_routes' => [
                'GET /' => 'API information',
                'GET /health' => 'Health check',
                'POST /api/auth/register' => 'User registration',
                'POST /api/auth/login' => 'User login',
                'GET /api/auth/me' => 'Get current user',
                'GET /api/patients' => 'List patients',
                'GET /api/dentists' => 'List dentists',
                'GET /api/appointments' => 'List appointments',
                'GET /api/services' => 'List services'
            ]
        ], 404);
    }

    /**
     * จัดการ preflight request สำหรับ CORS
     */
    private function handlePreflightRequest() {
        // ตรวจสอบ origin
        $origin = $this->getOrigin();
        
        if ($this->isOriginAllowed($origin)) {
            header("Access-Control-Allow-Origin: $origin");
        } else if ($origin === null) {
            // ถ้าไม่มี origin (เช่น direct API call) ให้อนุญาต
            header('Access-Control-Allow-Origin: *');
        }

        // ตั้งค่า CORS headers อื่นๆ
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin, Access-Control-Request-Method, Access-Control-Request-Headers');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400'); // 24 hours
        
        // ส่ง response 200 OK สำหรับ preflight
        http_response_code(200);
        exit();
    }

    /**
     * ดึง origin จาก request
     */
    private function getOrigin() {
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            return $_SERVER['HTTP_ORIGIN'];
        }
        
        if (isset($_SERVER['HTTP_REFERER'])) {
            $referer = $_SERVER['HTTP_REFERER'];
            $parsed = parse_url($referer);
            if (isset($parsed['scheme']) && isset($parsed['host'])) {
                $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
                return $parsed['scheme'] . '://' . $parsed['host'] . $port;
            }
        }
        
        return null;
    }

    /**
     * ตรวจสอบว่า origin ถูกอนุญาตหรือไม่
     */
    private function isOriginAllowed($origin) {
        if (!$origin) {
            return false;
        }

        // อนุญาต localhost ใน development
        if (strpos($origin, 'localhost') !== false || strpos($origin, '127.0.0.1') !== false) {
            return true;
        }

        // ตรวจสอบกับ allowed origins
        $allowedOrigins = [
            'http://localhost:3000',
            'http://127.0.0.1:3000',
            'http://localhost:3001',
            'http://127.0.0.1:3001',
            'http://localhost:8080',
            'http://127.0.0.1:8080',
        ];

        return in_array($origin, $allowedOrigins);
    }

    /**
     * ตรวจสอบว่า route ตรงกันหรือไม่
     * @param array $route
     * @return bool
     */
    private function matchRoute($route) {
        // ตรวจสอบ HTTP method
        if ($route['method'] !== $this->method) {
            return false;
        }

        // ตรวจสอบ path
        $pattern = $this->convertPathToRegex($route['path']);
        return preg_match($pattern, $this->path, $matches);
    }

    /**
     * แปลง path pattern เป็น regex
     * @param string $path
     * @return string
     */
    private function convertPathToRegex($path) {
        // แทนที่ :id ด้วย regex pattern
        $pattern = preg_replace('/:([a-zA-Z0-9_]+)/', '([a-zA-Z0-9_-]+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * ดำเนินการ handler
     * @param array $route
     */
    private function executeHandler($route) {
        $pattern = $this->convertPathToRegex($route['path']);
        preg_match($pattern, $this->path, $matches);
        
        // ลบตัวแรกออก (เป็น path ทั้งหมด)
        array_shift($matches);
        
        // เรียกใช้ handler
        call_user_func_array($route['handler'], $matches);
    }

    /**
     * กำหนด routes ทั้งหมด
     */
    public function setupRoutes() {
        // Root route - API information
        $this->get('/', function() {
            Response::success([
                'name' => 'Dental Clinic API',
                'version' => '1.0.0',
                'description' => 'API สำหรับระบบคลินิกทันตกรรม',
                'endpoints' => [
                    'health' => '/api/health',
                    'auth' => '/api/auth/*',
                    'patients' => '/api/patients/*',
                    'dentists' => '/api/dentists/*',
                    'appointments' => '/api/appointments/*',
                    'services' => '/api/services/*',
                    'treatments' => '/api/treatments/*',
                    'notifications' => '/api/notifications/*'
                ],
                'documentation' => '/docs/API_Documentation.md'
            ], 'Welcome to Dental Clinic API');
        });

        // API root route - Same as root but for /api path
        $this->get('/api', function() {
            Response::success([
                'name' => 'Dental Clinic API',
                'version' => '1.0.0',
                'description' => 'API สำหรับระบบคลินิกทันตกรรม',
                'base_url' => 'http://localhost:8000',
                'endpoints' => [
                    'health' => '/api/health',
                    'auth' => '/api/auth/*',
                    'patients' => '/api/patients/*',
                    'dentists' => '/api/dentists/*',
                    'appointments' => '/api/appointments/*',
                    'services' => '/api/services/*',
                    'treatments' => '/api/treatments/*',
                    'notifications' => '/api/notifications/*'
                ],
                'documentation' => '/docs/API_Documentation.md',
                'authentication' => 'Bearer token required for most endpoints',
                'rate_limit' => '100 requests per minute per IP'
            ], 'Welcome to Dental Clinic API');
        });

        // Health check route
        $this->get('/api/health', function() {
            Response::success([
                'status' => 'healthy',
                'timestamp' => date('Y-m-d H:i:s'),
                'server_time' => time(),
                'php_version' => PHP_VERSION,
                'database' => 'connected'
            ], 'API is healthy');
        });

        // Authentication Routes
        $this->post('/api/auth/register', function() {
            $controller = new AuthController();
            $controller->register();
        });

        $this->post('/api/auth/login', function() {
            $controller = new AuthController();
            $controller->login();
        });

        $this->post('/api/auth/logout', function() {
            $controller = new AuthController();
            $controller->logout();
        });

        $this->get('/api/auth/me', function() {
            $controller = new AuthController();
            $controller->me();
        });

        $this->put('/api/auth/change-password', function() {
            $controller = new AuthController();
            $controller->changePassword();
        });

        $this->get('/api/auth/check', function() {
            $controller = new AuthController();
            $controller->checkAuth();
        });

        // Patient Routes
        $this->get('/api/patients', function() {
            $controller = new PatientController();
            $controller->index();
        });

        $this->get('/api/patients/stats', function() {
            $controller = new PatientController();
            $controller->stats();
        });

        $this->get('/api/patients/search', function() {
            $controller = new PatientController();
            $controller->search();
        });

        $this->get('/api/patients/new', function() {
            $controller = new PatientController();
            $controller->newPatients();
        });

        $this->get('/api/patients/inactive', function() {
            $controller = new PatientController();
            $controller->inactivePatients();
        });

        $this->get('/api/patients/:id', function($id) {
            $controller = new PatientController();
            $controller->show($id);
        });

        $this->put('/api/patients/:id', function($id) {
            $controller = new PatientController();
            $controller->update($id);
        });

        $this->get('/api/patients/:id/appointments', function($id) {
            $controller = new PatientController();
            $controller->appointments($id);
        });

        $this->get('/api/patients/:id/treatments', function($id) {
            $controller = new PatientController();
            $controller->treatments($id);
        });

        // Dentist Routes
        $this->get('/api/dentists', function() {
            $controller = new DentistController();
            $controller->index();
        });

        $this->get('/api/dentists/stats', function() {
            $controller = new DentistController();
            $controller->stats();
        });

        $this->get('/api/dentists/:id', function($id) {
            $controller = new DentistController();
            $controller->show($id);
        });

        $this->put('/api/dentists/:id', function($id) {
            $controller = new DentistController();
            $controller->update($id);
        });

        $this->get('/api/dentists/:id/appointments', function($id) {
            $controller = new DentistController();
            $controller->appointments($id);
        });

        $this->get('/api/dentists/:id/performance', function($id) {
            $controller = new DentistController();
            $controller->performance($id);
        });

        $this->get('/api/dentists/:id/today', function($id) {
            $controller = new DentistController();
            $controller->todayAppointments($id);
        });

        $this->get('/api/dentists/:id/pending', function($id) {
            $controller = new DentistController();
            $controller->pendingAppointments($id);
        });

        $this->get('/api/dentists/available', function() {
            $controller = new DentistController();
            $controller->available();
        });

        $this->get('/api/dentists/specialization/:specialization', function($specialization) {
            $controller = new DentistController();
            $controller->bySpecialization($specialization);
        });

        // Head Dentist Routes
        $this->get('/api/head-dentists/:id', function($id) {
            $controller = new HeadDentistController();
            $controller->show($id);
        });

        $this->put('/api/head-dentists/:id', function($id) {
            $controller = new HeadDentistController();
            $controller->update($id);
        });

        $this->get('/api/head-dentists/pending-assignments', function() {
            $controller = new HeadDentistController();
            $controller->pendingAssignments();
        });

        $this->get('/api/head-dentists/unconfirmed-assignments', function() {
            $controller = new HeadDentistController();
            $controller->unconfirmedAssignments();
        });

        $this->get('/api/head-dentists/monthly-stats', function() {
            $controller = new HeadDentistController();
            $controller->monthlyStats();
        });

        $this->get('/api/head-dentists/dentist-performance', function() {
            $controller = new HeadDentistController();
            $controller->dentistPerformance();
        });

        $this->get('/api/head-dentists/monthly-revenue', function() {
            $controller = new HeadDentistController();
            $controller->monthlyRevenue();
        });

        $this->get('/api/head-dentists/monthly-patient-stats', function() {
            $controller = new HeadDentistController();
            $controller->monthlyPatientStats();
        });

        $this->get('/api/head-dentists/expiring-assignments', function() {
            $controller = new HeadDentistController();
            $controller->expiringAssignments();
        });

        $this->get('/api/head-dentists/service-usage-stats', function() {
            $controller = new HeadDentistController();
            $controller->serviceUsageStats();
        });

        $this->get('/api/head-dentists/dashboard', function() {
            $controller = new HeadDentistController();
            $controller->dashboard();
        });

        // Dashboard Routes
        $this->get('/api/dashboard/stats', function() {
            $controller = new HeadDentistController();
            $controller->dashboardStats();
        });

        $this->get('/api/dashboard/recent-activity', function() {
            $controller = new HeadDentistController();
            $controller->recentActivity();
        });

        $this->get('/api/dashboard/today-appointments', function() {
            $controller = new AppointmentController();
            $controller->today();
        });

        $this->get('/api/dashboard/pending-appointments', function() {
            $controller = new AppointmentController();
            $controller->pending();
        });

        $this->get('/api/dashboard/upcoming-appointments', function() {
            $controller = new AppointmentController();
            $controller->upcoming();
        });

        // Appointment Routes
        $this->get('/api/appointments', function() {
            $controller = new AppointmentController();
            $controller->index();
        });

        $this->get('/api/appointments/stats', function() {
            $controller = new AppointmentController();
            $controller->stats();
        });

        $this->get('/api/appointments/pending', function() {
            $controller = new AppointmentController();
            $controller->pending();
        });

        $this->get('/api/appointments/today', function() {
            $controller = new AppointmentController();
            $controller->today();
        });

        $this->get('/api/appointments/upcoming', function() {
            $controller = new AppointmentController();
            $controller->upcoming();
        });

        $this->get('/api/appointments/my-cases', function() {
            $controller = new AppointmentController();
            $controller->myCases();
        });

        $this->get('/api/appointments/available-slots', function() {
            $controller = new AppointmentController();
            $controller->availableSlots();
        });

        $this->get('/api/appointments/:id', function($id) {
            $controller = new AppointmentController();
            $controller->show($id);
        });

        $this->post('/api/appointments', function() {
            $controller = new AppointmentController();
            $controller->create();
        });

        $this->put('/api/appointments/:id', function($id) {
            $controller = new AppointmentController();
            $controller->update($id);
        });

        $this->delete('/api/appointments/:id', function($id) {
            $controller = new AppointmentController();
            $controller->cancel($id);
        });

        $this->put('/api/appointments/:id/assign', function($id) {
            $controller = new AppointmentController();
            $controller->assign($id);
        });

        $this->put('/api/appointments/:id/confirm', function($id) {
            $controller = new AppointmentController();
            $controller->confirm($id);
        });

        $this->put('/api/appointments/:id/start', function($id) {
            $controller = new AppointmentController();
            $controller->start($id);
        });

        $this->put('/api/appointments/:id/complete', function($id) {
            $controller = new AppointmentController();
            $controller->complete($id);
        });

        // Service Routes
        $this->get('/api/services', function() {
            $controller = new ServiceController();
            $controller->index();
        });

        $this->get('/api/services/stats', function() {
            $controller = new ServiceController();
            $controller->stats();
        });

        $this->get('/api/services/search', function() {
            $controller = new ServiceController();
            $controller->search();
        });

        $this->get('/api/services/popular', function() {
            $controller = new ServiceController();
            $controller->popular();
        });

        $this->get('/api/services/price-range', function() {
            $controller = new ServiceController();
            $controller->priceRange();
        });

        $this->get('/api/services/duration', function() {
            $controller = new ServiceController();
            $controller->byDuration();
        });

        $this->get('/api/services/:id', function($id) {
            $controller = new ServiceController();
            $controller->show($id);
        });

        $this->post('/api/services', function() {
            $controller = new ServiceController();
            $controller->create();
        });

        $this->put('/api/services/:id', function($id) {
            $controller = new ServiceController();
            $controller->update($id);
        });

        $this->delete('/api/services/:id', function($id) {
            $controller = new ServiceController();
            $controller->delete($id);
        });

        $this->put('/api/services/:id/status', function($id) {
            $controller = new ServiceController();
            $controller->updateStatus($id);
        });

        $this->get('/api/services/unused', function() {
            $controller = new ServiceController();
            $controller->unused();
        });

        // Treatment Routes
        $this->get('/api/treatments', function() {
            $controller = new TreatmentController();
            $controller->index();
        });

        $this->get('/api/treatments/stats', function() {
            $controller = new TreatmentController();
            $controller->stats();
        });

        $this->get('/api/treatments/date-range', function() {
            $controller = new TreatmentController();
            $controller->byDateRange();
        });

        $this->get('/api/treatments/patient/:id', function($id) {
            $controller = new TreatmentController();
            $controller->byPatient($id);
        });

        $this->get('/api/treatments/dentist/:id', function($id) {
            $controller = new TreatmentController();
            $controller->byDentist($id);
        });

        $this->get('/api/treatments/dentist-stats/:id', function($id) {
            $controller = new TreatmentController();
            $controller->dentistStats($id);
        });

        $this->get('/api/treatments/service-stats/:id', function($id) {
            $controller = new TreatmentController();
            $controller->serviceStats($id);
        });

        $this->get('/api/treatments/:id', function($id) {
            $controller = new TreatmentController();
            $controller->show($id);
        });

        $this->post('/api/treatments', function() {
            $controller = new TreatmentController();
            $controller->create();
        });

        $this->put('/api/treatments/:id', function($id) {
            $controller = new TreatmentController();
            $controller->update($id);
        });

        $this->get('/api/treatments/most-expensive', function() {
            $controller = new TreatmentController();
            $controller->mostExpensive();
        });

        $this->get('/api/treatments/least-expensive', function() {
            $controller = new TreatmentController();
            $controller->leastExpensive();
        });

        // Notification Routes
        $this->get('/api/notifications', function() {
            $controller = new NotificationController();
            $controller->index();
        });

        $this->get('/api/notifications/unread', function() {
            $controller = new NotificationController();
            $controller->unread();
        });

        $this->get('/api/notifications/recent', function() {
            $controller = new NotificationController();
            $controller->recent();
        });

        $this->get('/api/notifications/type/:type', function($type) {
            $controller = new NotificationController();
            $controller->byType($type);
        });

        $this->put('/api/notifications/:id/read', function($id) {
            $controller = new NotificationController();
            $controller->markAsRead($id);
        });

        $this->put('/api/notifications/read-all', function() {
            $controller = new NotificationController();
            $controller->markAllAsRead();
        });

        $this->delete('/api/notifications/:id', function($id) {
            $controller = new NotificationController();
            $controller->delete($id);
        });

        $this->get('/api/notifications/count', function() {
            $controller = new NotificationController();
            $controller->count();
        });

        $this->get('/api/notifications/stats', function() {
            $controller = new NotificationController();
            $controller->stats();
        });

        $this->post('/api/notifications', function() {
            $controller = new NotificationController();
            $controller->create();
        });

        $this->delete('/api/notifications/cleanup', function() {
            $controller = new NotificationController();
            $controller->cleanup();
        });

        // Dashboard Routes
        $this->get('/api/dashboard/stats', function() {
            $controller = new HeadDentistController();
            $controller->dashboardStats();
        });

        $this->get('/api/dashboard/recent-activity', function() {
            $controller = new HeadDentistController();
            $controller->recentActivity();
        });

        $this->get('/api/dashboard/today-appointments', function() {
            $controller = new AppointmentController();
            $controller->today();
        });

        $this->get('/api/dashboard/pending-appointments', function() {
            $controller = new AppointmentController();
            $controller->pending();
        });

        $this->get('/api/dashboard/upcoming-appointments', function() {
            $controller = new AppointmentController();
            $controller->upcoming();
        });

        $this->get('/api/dashboard/head', function() {
            $controller = new HeadDentistController();
            $controller->dashboard();
        });

        $this->get('/api/dashboard/dentist/:id', function($id) {
            $controller = new DentistController();
            $controller->performance($id);
        });

        $this->get('/api/dashboard/patient/:id', function($id) {
            $controller = new PatientController();
            $controller->show($id);
        });

        // Search Routes
        $this->get('/api/search/appointments', function() {
            $controller = new SearchController();
            $controller->searchAppointments();
        });

        $this->get('/api/search/patients', function() {
            $controller = new SearchController();
            $controller->searchPatients();
        });

        $this->get('/api/search/dentists', function() {
            $controller = new SearchController();
            $controller->searchDentists();
        });

        $this->get('/api/search/treatments', function() {
            $controller = new SearchController();
            $controller->searchTreatments();
        });

        $this->get('/api/search/global', function() {
            $controller = new SearchController();
            $controller->globalSearch();
        });

        // Report Routes
        $this->get('/api/reports/appointments', function() {
            $controller = new ReportController();
            $controller->appointmentReport();
        });

        $this->get('/api/reports/patients', function() {
            $controller = new ReportController();
            $controller->patientReport();
        });

        $this->get('/api/reports/dentists', function() {
            $controller = new ReportController();
            $controller->dentistReport();
        });

        $this->get('/api/reports/treatments', function() {
            $controller = new ReportController();
            $controller->treatmentReport();
        });

        $this->get('/api/reports/revenue', function() {
            $controller = new ReportController();
            $controller->revenueReport();
        });

        $this->get('/api/reports/dentist-performance', function() {
            $controller = new ReportController();
            $controller->dentistPerformanceReport();
        });

        $this->post('/api/reports/custom', function() {
            $controller = new ReportController();
            $controller->customReport();
        });

        // Calendar Routes
        $this->get('/api/calendar/monthly', function() {
            $controller = new CalendarController();
            $controller->getMonthlyCalendar();
        });

        $this->get('/api/calendar/weekly', function() {
            $controller = new CalendarController();
            $controller->getWeeklyCalendar();
        });

        $this->get('/api/calendar/daily', function() {
            $controller = new CalendarController();
            $controller->getDailyCalendar();
        });

        $this->get('/api/calendar/available-slots', function() {
            $controller = new CalendarController();
            $controller->getAvailableSlots();
        });

        $this->get('/api/calendar/custom', function() {
            $controller = new CalendarController();
            $controller->getCustomCalendar();
        });

        $this->get('/api/calendar/stats', function() {
            $controller = new CalendarController();
            $controller->getCalendarStats();
        });

        // System Admin Routes
        $this->get('/api/admin/overview', function() {
            $controller = new SystemAdminController();
            $controller->getSystemOverview();
        });

        $this->get('/api/admin/users', function() {
            $controller = new SystemAdminController();
            $controller->getUsers();
        });

        $this->post('/api/admin/users', function() {
            $controller = new SystemAdminController();
            $controller->createUser();
        });

        $this->put('/api/admin/users/:id', function($id) {
            $controller = new SystemAdminController();
            $controller->updateUser($id);
        });

        $this->delete('/api/admin/users/:id', function($id) {
            $controller = new SystemAdminController();
            $controller->deleteUser($id);
        });

        $this->get('/api/admin/settings', function() {
            $controller = new SystemAdminController();
            $controller->getSystemSettings();
        });

        $this->put('/api/admin/settings', function() {
            $controller = new SystemAdminController();
            $controller->updateSystemSettings();
        });

        $this->get('/api/admin/logs', function() {
            $controller = new SystemAdminController();
            $controller->getSystemLogs();
        });

        $this->post('/api/admin/backup', function() {
            $controller = new SystemAdminController();
            $controller->createBackup();
        });

        $this->post('/api/admin/restore', function() {
            $controller = new SystemAdminController();
            $controller->restoreBackup();
        });

        $this->get('/api/admin/performance', function() {
            $controller = new SystemAdminController();
            $controller->getSystemPerformance();
        });

        $this->post('/api/admin/clear-cache', function() {
            $controller = new SystemAdminController();
            $controller->clearCache();
        });

        // Reports Routes
        $this->get('/api/reports/appointments', function() {
            $controller = new AppointmentController();
            $controller->stats();
        });

        $this->get('/api/reports/revenue', function() {
            $controller = new HeadDentistController();
            $controller->monthlyRevenue();
        });

        $this->get('/api/reports/dentist-performance', function() {
            $controller = new HeadDentistController();
            $controller->dentistPerformance();
        });
    }
}
