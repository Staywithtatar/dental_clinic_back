<?php

/**
 * Appointment Validator
 * ตรวจสอบข้อมูลนัดหมายอย่างครอบคลุม
 */

class AppointmentValidator {
    
    /**
     * ตรวจสอบข้อมูลการสร้างนัดหมาย
     * @param array $data
     * @param string $userRole
     * @return array [errors, sanitized_data]
     */
    public static function validateCreate($data, $userRole) {
        $errors = [];
        $sanitized = [];
        
        // ตรวจสอบ service_id
        if (empty($data['service_id'])) {
            $errors['service_id'] = ['Service is required'];
        } elseif (!is_numeric($data['service_id'])) {
            $errors['service_id'] = ['Service ID must be numeric'];
        } else {
            $sanitized['service_id'] = (int)$data['service_id'];
        }
        
        // ตรวจสอบ appointment_date
        if (empty($data['appointment_date'])) {
            $errors['appointment_date'] = ['Appointment date is required'];
        } elseif (!self::isValidDate($data['appointment_date'])) {
            $errors['appointment_date'] = ['Invalid date format'];
        } elseif (self::isPastDate($data['appointment_date'])) {
            $errors['appointment_date'] = ['Appointment date cannot be in the past'];
        } elseif (self::isTooFarFuture($data['appointment_date'])) {
            $errors['appointment_date'] = ['Appointment date cannot be more than 3 months in the future'];
        } else {
            $sanitized['appointment_date'] = $data['appointment_date'];
        }
        
        // ตรวจสอบ patient_id (เฉพาะ Head Dentist)
        if ($userRole === 'head_dentist') {
            if (empty($data['patient_id'])) {
                $errors['patient_id'] = ['Patient is required'];
            } elseif (!is_numeric($data['patient_id'])) {
                $errors['patient_id'] = ['Patient ID must be numeric'];
            } else {
                $sanitized['patient_id'] = (int)$data['patient_id'];
            }
        }
        
        // ตรวจสอบ dentist_id (เฉพาะ Head Dentist)
        if ($userRole === 'head_dentist') {
            if (empty($data['dentist_id'])) {
                $errors['dentist_id'] = ['Dentist is required'];
            } elseif (!is_numeric($data['dentist_id'])) {
                $errors['dentist_id'] = ['Dentist ID must be numeric'];
            } else {
                $sanitized['dentist_id'] = (int)$data['dentist_id'];
            }
        }
        
        // ตรวจสอบ appointment_time (เฉพาะ Head Dentist)
        if ($userRole === 'head_dentist') {
            if (empty($data['appointment_time'])) {
                $errors['appointment_time'] = ['Appointment time is required'];
            } elseif (!self::isValidTime($data['appointment_time'])) {
                $errors['appointment_time'] = ['Invalid time format'];
            } elseif (!self::isBusinessHours($data['appointment_time'])) {
                $errors['appointment_time'] = ['Appointment time must be between 09:00 and 17:00'];
            } else {
                $sanitized['appointment_time'] = $data['appointment_time'];
            }
        }
        
        // ตรวจสอบ notes
        if (!empty($data['notes'])) {
            if (strlen($data['notes']) > 500) {
                $errors['notes'] = ['Notes cannot exceed 500 characters'];
            } else {
                $sanitized['notes'] = trim($data['notes']);
            }
        }
        
        return [$errors, $sanitized];
    }
    
    /**
     * ตรวจสอบข้อมูลการมอบหมายนัดหมาย
     * @param array $data
     * @return array [errors, sanitized_data]
     */
    public static function validateAssign($data) {
        $errors = [];
        $sanitized = [];
        
        if (empty($data['dentist_id'])) {
            $errors['dentist_id'] = ['Dentist is required'];
        } elseif (!is_numeric($data['dentist_id'])) {
            $errors['dentist_id'] = ['Dentist ID must be numeric'];
        } else {
            $sanitized['dentist_id'] = (int)$data['dentist_id'];
        }
        
        return [$errors, $sanitized];
    }
    
    /**
     * ตรวจสอบวันที่
     * @param string $date
     * @return bool
     */
    private static function isValidDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
    
    /**
     * ตรวจสอบว่าเป็นวันที่ในอดีตหรือไม่
     * @param string $date
     * @return bool
     */
    private static function isPastDate($date) {
        return $date < date('Y-m-d');
    }
    
    /**
     * ตรวจสอบว่าเป็นวันที่ไกลเกินไปหรือไม่
     * @param string $date
     * @return bool
     */
    private static function isTooFarFuture($date) {
        $maxDate = date('Y-m-d', strtotime('+3 months'));
        return $date > $maxDate;
    }
    
    /**
     * ตรวจสอบเวลา
     * @param string $time
     * @return bool
     */
    private static function isValidTime($time) {
        $t = DateTime::createFromFormat('H:i:s', $time);
        return $t && $t->format('H:i:s') === $time;
    }
    
    /**
     * ตรวจสอบเวลาทำการ
     * @param string $time
     * @return bool
     */
    private static function isBusinessHours($time) {
        $appointmentTime = strtotime($time);
        $startTime = strtotime('09:00:00');
        $endTime = strtotime('17:00:00');
        
        return $appointmentTime >= $startTime && $appointmentTime < $endTime;
    }
    
    /**
     * ตรวจสอบวันหยุด
     * @param string $date
     * @return bool
     */
    public static function isHoliday($date) {
        $holidays = [
            '2025-01-01', // วันขึ้นปีใหม่
            '2025-04-13', // วันสงกรานต์
            '2025-04-14', // วันสงกรานต์
            '2025-04-15', // วันสงกรานต์
            '2025-05-01', // วันแรงงาน
            '2025-12-25', // วันคริสต์มาส
        ];
        
        return in_array($date, $holidays);
    }
    
    /**
     * ตรวจสอบวันหยุดสุดสัปดาห์
     * @param string $date
     * @return bool
     */
    public static function isWeekend($date) {
        $dayOfWeek = date('w', strtotime($date));
        return $dayOfWeek == 0 || $dayOfWeek == 6; // 0 = Sunday, 6 = Saturday
    }
}
