-- Hotel Booking Management System: database schema, version 1.
-- Safe to run more than once: nothing is dropped.

-- 1. Create the database (only if it does not exist yet)
CREATE DATABASE IF NOT EXISTS hotel_booking_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- 2. Select it, so the next statement creates the table inside it
USE hotel_booking_system;

-- 3. One table: one row = one booking
CREATE TABLE IF NOT EXISTS bookings (
    id          INT         NOT NULL AUTO_INCREMENT,  -- booking reference, made by MySQL
    first_name  VARCHAR(80) NOT NULL,
    last_name   VARCHAR(80) NOT NULL,
    room_number INT         NOT NULL,                 -- not unique: PHP checks that dates do not overlap
    check_in    DATE        NOT NULL,
    check_out   DATE        NOT NULL,
    status      VARCHAR(20) NOT NULL DEFAULT 'Confirmed',
    PRIMARY KEY (id)
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;