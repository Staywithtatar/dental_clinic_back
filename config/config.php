<?php

/**
 * Config Class
 * คลาสสำหรับจัดการการตั้งค่า
 */

if (!class_exists('Config')) {
class Config {
    private static $config = [];

    /**
     * โหลดการตั้งค่าจากไฟล์
     * @param string $file
     */
    public static function load($file = null) {
        if ($file === null) {
            $file = __DIR__ . '/config.php';
        }

        if (file_exists($file)) {
            self::$config = include $file;
        }
    }

    /**
     * ตั้งค่าค่า
     * @param string $key
     * @param mixed $value
     */
    public static function set($key, $value) {
        $keys = explode('.', $key);
        $config = &self::$config;

        foreach ($keys as $k) {
            if (!isset($config[$k])) {
                $config[$k] = [];
            }
            $config = &$config[$k];
        }

        $config = $value;
    }

    /**
     * ดึงค่าการตั้งค่า
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get($key, $default = null) {
        $keys = explode('.', $key);
        $config = self::$config;

        foreach ($keys as $k) {
            if (!isset($config[$k])) {
                return $default;
            }
            $config = $config[$k];
        }

        return $config;
    }

    /**
     * ตรวจสอบว่ามีการตั้งค่าหรือไม่
     * @param string $key
     * @return bool
     */
    public static function has($key) {
        $keys = explode('.', $key);
        $config = self::$config;

        foreach ($keys as $k) {
            if (!isset($config[$k])) {
                return false;
            }
            $config = $config[$k];
        }

        return true;
    }

    /**
     * Get JWT Secret Key
     * @return string
     */
    public static function getJWTSecret() {
        return self::get('jwt_secret', 'dental_clinic_secret_key_2024');
    }
}
}

// Load default configuration
Config::load(__DIR__ . '/config.default.php');