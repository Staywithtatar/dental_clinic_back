-- Fix appointment table schema to allow NULL appointment_time for patients
ALTER TABLE appointment MODIFY COLUMN appointment_time time DEFAULT NULL;
