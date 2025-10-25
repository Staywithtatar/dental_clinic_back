<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/SessionAuth.php';
require_once __DIR__ . '/../utils/ErrorHandler.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Dentist.php';
require_once __DIR__ . '/../models/Service.php';

/**
 * Calendar Controller
 * จัดการการแสดงผลและจัดการปฏิทินนัดหมาย
 */
class CalendarController {
    private $appointmentModel;
    private $dentistModel;
    private $serviceModel;
    private $sessionAuth;

    public function __construct() {
        $this->appointmentModel = new Appointment();
        $this->dentistModel = new Dentist();
        $this->serviceModel = new Service();
        $this->sessionAuth = new SessionAuth();
    }

    /**
     * ดึงข้อมูลปฏิทินรายเดือน
     * GET /api/calendar/monthly
     */
    public function getMonthlyCalendar() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $year = (int)($_GET['year'] ?? date('Y'));
            $month = (int)($_GET['month'] ?? date('n'));
            $dentistId = $_GET['dentist_id'] ?? null;

            $calendarData = $this->generateMonthlyCalendar($year, $month, $dentistId, $user);
            
            Response::success($calendarData, 'Monthly calendar data retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'monthly calendar retrieval');
        }
    }

    /**
     * ดึงข้อมูลปฏิทินรายสัปดาห์
     * GET /api/calendar/weekly
     */
    public function getWeeklyCalendar() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $date = $_GET['date'] ?? date('Y-m-d');
            $dentistId = $_GET['dentist_id'] ?? null;

            $calendarData = $this->generateWeeklyCalendar($date, $dentistId, $user);
            
            Response::success($calendarData, 'Weekly calendar data retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'weekly calendar retrieval');
        }
    }

    /**
     * ดึงข้อมูลปฏิทินรายวัน
     * GET /api/calendar/daily
     */
    public function getDailyCalendar() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $date = $_GET['date'] ?? date('Y-m-d');
            $dentistId = $_GET['dentist_id'] ?? null;

            $calendarData = $this->generateDailyCalendar($date, $dentistId, $user);
            
            Response::success($calendarData, 'Daily calendar data retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'daily calendar retrieval');
        }
    }

    /**
     * ดึงข้อมูล Time Slots ที่ว่าง
     * GET /api/calendar/available-slots
     */
    public function getAvailableSlots() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $date = $_GET['date'] ?? date('Y-m-d');
            $dentistId = $_GET['dentist_id'] ?? null;
            $duration = (int)($_GET['duration'] ?? 60);

            $availableSlots = $this->generateAvailableSlots($date, $dentistId, $duration);
            
            Response::success($availableSlots, 'Available time slots retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'available slots retrieval');
        }
    }

    /**
     * ดึงข้อมูลปฏิทินแบบกำหนดเอง
     * GET /api/calendar/custom
     */
    public function getCustomCalendar() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist', 'patient']);
            
            $startDate = $_GET['start_date'] ?? date('Y-m-d');
            $endDate = $_GET['end_date'] ?? date('Y-m-d', strtotime('+7 days'));
            $viewType = $_GET['view_type'] ?? 'week'; // day, week, month
            $dentistId = $_GET['dentist_id'] ?? null;

            $calendarData = $this->generateCustomCalendar($startDate, $endDate, $viewType, $dentistId, $user);
            
            Response::success($calendarData, 'Custom calendar data retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'custom calendar retrieval');
        }
    }

    /**
     * ดึงข้อมูลสถิติปฏิทิน
     * GET /api/calendar/stats
     */
    public function getCalendarStats() {
        try {
            $user = $this->sessionAuth->requireRoles(['head_dentist', 'dentist']);
            
            $date = $_GET['date'] ?? date('Y-m-d');
            $period = $_GET['period'] ?? 'month'; // day, week, month, year

            $stats = $this->generateCalendarStats($date, $period, $user);
            
            Response::success($stats, 'Calendar statistics retrieved successfully');

        } catch (Exception $e) {
            ErrorHandler::handleSystemError($e, 'calendar statistics retrieval');
        }
    }

    /**
     * สร้างข้อมูลปฏิทินรายเดือน
     */
    private function generateMonthlyCalendar($year, $month, $dentistId, $user) {
        $firstDay = mktime(0, 0, 0, $month, 1, $year);
        $lastDay = mktime(0, 0, 0, $month + 1, 0, $year);
        $daysInMonth = date('t', $firstDay);
        $firstDayOfWeek = date('N', $firstDay);

        // ดึงข้อมูลนัดหมาย
        $appointments = $this->getAppointmentsForMonth($year, $month, $dentistId, $user);

        // สร้างปฏิทิน
        $calendar = [];
        $currentDate = 1;

        // สร้างแถวแรก (อาจมีวันจากเดือนก่อนหน้า)
        $week = [];
        for ($i = 1; $i < $firstDayOfWeek; $i++) {
            $prevMonth = $month - 1;
            $prevYear = $year;
            if ($prevMonth < 1) {
                $prevMonth = 12;
                $prevYear--;
            }
            $prevDaysInMonth = date('t', mktime(0, 0, 0, $prevMonth, 1, $prevYear));
            $dayNumber = $prevDaysInMonth - ($firstDayOfWeek - $i - 1);
            
            $week[] = [
                'date' => $prevYear . '-' . sprintf('%02d', $prevMonth) . '-' . sprintf('%02d', $dayNumber),
                'day' => $dayNumber,
                'is_current_month' => false,
                'appointments' => [],
                'is_today' => false
            ];
        }

        // สร้างวันในเดือนปัจจุบัน
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateStr = $year . '-' . sprintf('%02d', $month) . '-' . sprintf('%02d', $day);
            $dayAppointments = $appointments[$dateStr] ?? [];
            
            $week[] = [
                'date' => $dateStr,
                'day' => $day,
                'is_current_month' => true,
                'appointments' => $dayAppointments,
                'is_today' => $dateStr === date('Y-m-d'),
                'appointment_count' => count($dayAppointments)
            ];

            // ถ้าเป็นวันสุดท้ายของสัปดาห์ ให้เพิ่มแถวใหม่
            if (count($week) === 7) {
                $calendar[] = $week;
                $week = [];
            }
        }

        // เติมวันจากเดือนถัดไปถ้าจำเป็น
        $nextDay = 1;
        while (count($week) < 7 && count($week) > 0) {
            $nextMonth = $month + 1;
            $nextYear = $year;
            if ($nextMonth > 12) {
                $nextMonth = 1;
                $nextYear++;
            }
            $dateStr = $nextYear . '-' . sprintf('%02d', $nextMonth) . '-' . sprintf('%02d', $nextDay);
            
            $week[] = [
                'date' => $dateStr,
                'day' => $nextDay,
                'is_current_month' => false,
                'appointments' => [],
                'is_today' => false
            ];
            $nextDay++;
        }

        if (!empty($week)) {
            $calendar[] = $week;
        }

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => $this->getMonthName($month),
            'calendar' => $calendar,
            'summary' => $this->getMonthlySummary($appointments)
        ];
    }

    /**
     * สร้างข้อมูลปฏิทินรายสัปดาห์
     */
    private function generateWeeklyCalendar($date, $dentistId, $user) {
        $startOfWeek = date('Y-m-d', strtotime('monday this week', strtotime($date)));
        $endOfWeek = date('Y-m-d', strtotime('sunday this week', strtotime($date)));

        // ดึงข้อมูลนัดหมาย
        $appointments = $this->getAppointmentsForDateRange($startOfWeek, $endOfWeek, $dentistId, $user);

        // สร้างปฏิทินรายสัปดาห์
        $calendar = [];
        $currentDate = $startOfWeek;

        for ($i = 0; $i < 7; $i++) {
            $dayAppointments = $appointments[$currentDate] ?? [];
            $timeSlots = $this->generateTimeSlots($currentDate, $dayAppointments);

            $calendar[] = [
                'date' => $currentDate,
                'day_name' => $this->getDayName($currentDate),
                'day_number' => date('j', strtotime($currentDate)),
                'is_today' => $currentDate === date('Y-m-d'),
                'appointments' => $dayAppointments,
                'time_slots' => $timeSlots,
                'appointment_count' => count($dayAppointments)
            ];

            $currentDate = date('Y-m-d', strtotime($currentDate . ' +1 day'));
        }

        return [
            'start_date' => $startOfWeek,
            'end_date' => $endOfWeek,
            'calendar' => $calendar,
            'summary' => $this->getWeeklySummary($appointments)
        ];
    }

    /**
     * สร้างข้อมูลปฏิทินรายวัน
     */
    private function generateDailyCalendar($date, $dentistId, $user) {
        // ดึงข้อมูลนัดหมาย
        $appointments = $this->getAppointmentsForDate($date, $dentistId, $user);

        // สร้าง Time Slots
        $timeSlots = $this->generateTimeSlots($date, $appointments);

        return [
            'date' => $date,
            'day_name' => $this->getDayName($date),
            'appointments' => $appointments,
            'time_slots' => $timeSlots,
            'summary' => $this->getDailySummary($appointments)
        ];
    }

    /**
     * สร้างข้อมูล Time Slots ที่ว่าง
     */
    private function generateAvailableSlots($date, $dentistId, $duration) {
        $workingHours = $this->getWorkingHours();
        $existingAppointments = $this->getAppointmentsForDate($date, $dentistId, null);
        
        $availableSlots = [];
        $currentTime = strtotime($workingHours['start']);
        $endTime = strtotime($workingHours['end']);

        while ($currentTime < $endTime) {
            $slotStart = date('H:i:s', $currentTime);
            $slotEnd = date('H:i:s', $currentTime + ($duration * 60));

            // ตรวจสอบว่าช่วงเวลานี้ว่างหรือไม่
            $isAvailable = $this->isTimeSlotAvailable($slotStart, $slotEnd, $existingAppointments);

            if ($isAvailable) {
                $availableSlots[] = [
                    'start_time' => $slotStart,
                    'end_time' => $slotEnd,
                    'duration' => $duration,
                    'formatted_time' => date('H:i', $currentTime) . ' - ' . date('H:i', $currentTime + ($duration * 60))
                ];
            }

            $currentTime += ($duration * 60);
        }

        return [
            'date' => $date,
            'duration' => $duration,
            'available_slots' => $availableSlots,
            'total_slots' => count($availableSlots)
        ];
    }

    /**
     * สร้างข้อมูลปฏิทินแบบกำหนดเอง
     */
    private function generateCustomCalendar($startDate, $endDate, $viewType, $dentistId, $user) {
        $appointments = $this->getAppointmentsForDateRange($startDate, $endDate, $dentistId, $user);

        $calendar = [];
        $currentDate = $startDate;

        while ($currentDate <= $endDate) {
            $dayAppointments = $appointments[$currentDate] ?? [];

            $calendar[] = [
                'date' => $currentDate,
                'day_name' => $this->getDayName($currentDate),
                'day_number' => date('j', strtotime($currentDate)),
                'is_today' => $currentDate === date('Y-m-d'),
                'appointments' => $dayAppointments,
                'appointment_count' => count($dayAppointments)
            ];

            $currentDate = date('Y-m-d', strtotime($currentDate . ' +1 day'));
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'view_type' => $viewType,
            'calendar' => $calendar,
            'summary' => $this->getCustomSummary($appointments, $startDate, $endDate)
        ];
    }

    /**
     * สร้างข้อมูลสถิติปฏิทิน
     */
    private function generateCalendarStats($date, $period, $user) {
        $startDate = $this->getPeriodStartDate($date, $period);
        $endDate = $this->getPeriodEndDate($date, $period);

        $appointments = $this->getAppointmentsForDateRange($startDate, $endDate, null, $user);

        $stats = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_appointments' => 0,
            'by_status' => [],
            'by_dentist' => [],
            'by_day' => [],
            'busiest_day' => null,
            'busiest_time' => null
        ];

        $timeSlotCounts = [];

        foreach ($appointments as $dateStr => $dayAppointments) {
            $stats['total_appointments'] += count($dayAppointments);
            $stats['by_day'][$dateStr] = count($dayAppointments);

            foreach ($dayAppointments as $appointment) {
                // นับตามสถานะ
                $status = $appointment['status'];
                $stats['by_status'][$status] = ($stats['by_status'][$status] ?? 0) + 1;

                // นับตามทันตแพทย์
                $dentistName = $appointment['dentist_name'] ?? 'ยังไม่ได้มอบหมาย';
                $stats['by_dentist'][$dentistName] = ($stats['by_dentist'][$dentistName] ?? 0) + 1;

                // นับตามช่วงเวลา
                if ($appointment['appointment_time']) {
                    $hour = date('H', strtotime($appointment['appointment_time']));
                    $timeSlotCounts[$hour] = ($timeSlotCounts[$hour] ?? 0) + 1;
                }
            }
        }

        // หาวันที่ยุ่งที่สุด
        if (!empty($stats['by_day'])) {
            $busiestDay = array_search(max($stats['by_day']), $stats['by_day']);
            $stats['busiest_day'] = [
                'date' => $busiestDay,
                'count' => $stats['by_day'][$busiestDay]
            ];
        }

        // หาช่วงเวลาที่ยุ่งที่สุด
        if (!empty($timeSlotCounts)) {
            $busiestHour = array_search(max($timeSlotCounts), $timeSlotCounts);
            $stats['busiest_time'] = [
                'hour' => $busiestHour,
                'count' => $timeSlotCounts[$busiestHour]
            ];
        }

        return $stats;
    }

    /**
     * ดึงข้อมูลนัดหมายสำหรับเดือน
     */
    private function getAppointmentsForMonth($year, $month, $dentistId, $user) {
        $startDate = $year . '-' . sprintf('%02d', $month) . '-01';
        $endDate = $year . '-' . sprintf('%02d', $month) . '-' . date('t', mktime(0, 0, 0, $month, 1, $year));

        return $this->getAppointmentsForDateRange($startDate, $endDate, $dentistId, $user);
    }

    /**
     * ดึงข้อมูลนัดหมายสำหรับช่วงวันที่
     */
    private function getAppointmentsForDateRange($startDate, $endDate, $dentistId, $user) {
        $sql = "SELECT a.*, 
                p.name as patient_name,
                p.phone as patient_phone,
                s.service_name,
                s.duration_minutes,
                s.price,
                d.name as dentist_name,
                d.specialization
                FROM appointment a
                JOIN patient p ON a.patient_id = p.id
                JOIN service s ON a.service_id = s.id
                LEFT JOIN dentist d ON a.dentist_id = d.id
                WHERE a.appointment_date BETWEEN :start_date AND :end_date";

        $params = [
            'start_date' => $startDate,
            'end_date' => $endDate
        ];

        // กรองตาม role
        if ($user['role'] === 'patient') {
            $sql .= " AND a.patient_id = :patient_id";
            $params['patient_id'] = $user['ref_id'];
        } elseif ($user['role'] === 'dentist') {
            $sql .= " AND a.dentist_id = :dentist_id";
            $params['dentist_id'] = $user['ref_id'];
        }

        if ($dentistId) {
            $sql .= " AND a.dentist_id = :filter_dentist_id";
            $params['filter_dentist_id'] = $dentistId;
        }

        $sql .= " ORDER BY a.appointment_date ASC, a.appointment_time ASC";

        $stmt = $this->appointmentModel->getDb()->prepare($sql);
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();

        // จัดกลุ่มตามวันที่
        $groupedAppointments = [];
        foreach ($appointments as $appointment) {
            $date = $appointment['appointment_date'];
            if (!isset($groupedAppointments[$date])) {
                $groupedAppointments[$date] = [];
            }
            $groupedAppointments[$date][] = $appointment;
        }

        return $groupedAppointments;
    }

    /**
     * ดึงข้อมูลนัดหมายสำหรับวันที่เดียว
     */
    private function getAppointmentsForDate($date, $dentistId, $user) {
        $appointments = $this->getAppointmentsForDateRange($date, $date, $dentistId, $user);
        return $appointments[$date] ?? [];
    }

    /**
     * สร้าง Time Slots
     */
    private function generateTimeSlots($date, $appointments) {
        $workingHours = $this->getWorkingHours();
        $timeSlots = [];
        
        $currentTime = strtotime($workingHours['start']);
        $endTime = strtotime($workingHours['end']);

        while ($currentTime < $endTime) {
            $slotStart = date('H:i:s', $currentTime);
            $slotEnd = date('H:i:s', $currentTime + 3600); // 1 ชั่วโมง

            // หานัดหมายในช่วงเวลานี้
            $slotAppointments = array_filter($appointments, function($appointment) use ($slotStart, $slotEnd) {
                if (!$appointment['appointment_time']) return false;
                $appointmentTime = strtotime($appointment['appointment_time']);
                $slotStartTime = strtotime($slotStart);
                $slotEndTime = strtotime($slotEnd);
                return $appointmentTime >= $slotStartTime && $appointmentTime < $slotEndTime;
            });

            $timeSlots[] = [
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'formatted_time' => date('H:i', $currentTime) . ' - ' . date('H:i', $currentTime + 3600),
                'appointments' => array_values($slotAppointments),
                'is_available' => empty($slotAppointments)
            ];

            $currentTime += 3600;
        }

        return $timeSlots;
    }

    /**
     * ตรวจสอบว่า Time Slot ว่างหรือไม่
     */
    private function isTimeSlotAvailable($slotStart, $slotEnd, $appointments) {
        foreach ($appointments as $appointment) {
            if (!$appointment['appointment_time']) continue;
            
            $appointmentTime = strtotime($appointment['appointment_time']);
            $slotStartTime = strtotime($slotStart);
            $slotEndTime = strtotime($slotEnd);
            
            // ตรวจสอบการซ้อนทับ
            if ($appointmentTime >= $slotStartTime && $appointmentTime < $slotEndTime) {
                return false;
            }
        }
        return true;
    }

    /**
     * ดึงเวลาทำการ
     */
    private function getWorkingHours() {
        return [
            'start' => '09:00:00',
            'end' => '17:00:00'
        ];
    }

    /**
     * ดึงชื่อเดือน
     */
    private function getMonthName($month) {
        $months = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];
        return $months[$month] ?? '';
    }

    /**
     * ดึงชื่อวัน
     */
    private function getDayName($date) {
        $days = [
            'Monday' => 'จันทร์', 'Tuesday' => 'อังคาร', 'Wednesday' => 'พุธ',
            'Thursday' => 'พฤหัสบดี', 'Friday' => 'ศุกร์', 'Saturday' => 'เสาร์', 'Sunday' => 'อาทิตย์'
        ];
        $dayName = date('l', strtotime($date));
        return $days[$dayName] ?? $dayName;
    }

    /**
     * ดึงวันที่เริ่มต้นของช่วงเวลา
     */
    private function getPeriodStartDate($date, $period) {
        switch ($period) {
            case 'day':
                return $date;
            case 'week':
                return date('Y-m-d', strtotime('monday this week', strtotime($date)));
            case 'month':
                return date('Y-m-01', strtotime($date));
            case 'year':
                return date('Y-01-01', strtotime($date));
            default:
                return $date;
        }
    }

    /**
     * ดึงวันที่สิ้นสุดของช่วงเวลา
     */
    private function getPeriodEndDate($date, $period) {
        switch ($period) {
            case 'day':
                return $date;
            case 'week':
                return date('Y-m-d', strtotime('sunday this week', strtotime($date)));
            case 'month':
                return date('Y-m-t', strtotime($date));
            case 'year':
                return date('Y-12-31', strtotime($date));
            default:
                return $date;
        }
    }

    /**
     * สร้างสรุปข้อมูลรายเดือน
     */
    private function getMonthlySummary($appointments) {
        $totalAppointments = 0;
        $byStatus = [];
        $byDentist = [];

        foreach ($appointments as $dateAppointments) {
            $totalAppointments += count($dateAppointments);
            
            foreach ($dateAppointments as $appointment) {
                $status = $appointment['status'];
                $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
                
                $dentistName = $appointment['dentist_name'] ?? 'ยังไม่ได้มอบหมาย';
                $byDentist[$dentistName] = ($byDentist[$dentistName] ?? 0) + 1;
            }
        }

        return [
            'total_appointments' => $totalAppointments,
            'by_status' => $byStatus,
            'by_dentist' => $byDentist
        ];
    }

    /**
     * สร้างสรุปข้อมูลรายสัปดาห์
     */
    private function getWeeklySummary($appointments) {
        return $this->getMonthlySummary($appointments);
    }

    /**
     * สร้างสรุปข้อมูลรายวัน
     */
    private function getDailySummary($appointments) {
        $byStatus = [];
        $byDentist = [];

        foreach ($appointments as $appointment) {
            $status = $appointment['status'];
            $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
            
            $dentistName = $appointment['dentist_name'] ?? 'ยังไม่ได้มอบหมาย';
            $byDentist[$dentistName] = ($byDentist[$dentistName] ?? 0) + 1;
        }

        return [
            'total_appointments' => count($appointments),
            'by_status' => $byStatus,
            'by_dentist' => $byDentist
        ];
    }

    /**
     * สร้างสรุปข้อมูลแบบกำหนดเอง
     */
    private function getCustomSummary($appointments, $startDate, $endDate) {
        return $this->getMonthlySummary($appointments);
    }
}
