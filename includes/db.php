<?php
/**
 * Database Connection & Auto-Setup
 * Creates the job_portal database and all tables if they don't exist.
 */

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';       // Default XAMPP password (empty)
$db_name = 'job_portal';

// Connect to MySQL server (without selecting a database first)
$conn = new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($db_name);

// ─── Create Tables ───────────────────────────────────────────

// Users table
$conn->query("CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('seeker','employer','admin') NOT NULL DEFAULT 'seeker',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Jobs table
$conn->query("CREATE TABLE IF NOT EXISTS `jobs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employer_id` INT NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `company` VARCHAR(150) NOT NULL,
    `location` VARCHAR(150) NOT NULL,
    `type` ENUM('full-time','part-time','remote','internship') NOT NULL DEFAULT 'full-time',
    `salary` VARCHAR(100) DEFAULT NULL,
    `description` TEXT NOT NULL,
    `requirements` TEXT,
    `status` ENUM('open','closed') NOT NULL DEFAULT 'open',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`employer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB");

// Applications table
$conn->query("CREATE TABLE IF NOT EXISTS `applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `job_id` INT NOT NULL,
    `seeker_id` INT NOT NULL,
    `resume_path` VARCHAR(255) DEFAULT NULL,
    `cover_letter` TEXT,
    `status` ENUM('pending','reviewed','accepted','rejected') NOT NULL DEFAULT 'pending',
    `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`seeker_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB");

// Profiles table
$conn->query("CREATE TABLE IF NOT EXISTS `profiles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `phone` VARCHAR(20) DEFAULT NULL,
    `bio` TEXT,
    `skills` VARCHAR(500) DEFAULT NULL,
    `experience` TEXT,
    `education` TEXT,
    `resume_path` VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB");

// ─── Seed Admin Account ──────────────────────────────────────
// Pre-seed an admin user (admin@jobportal.com / admin123)
$adminCheck = $conn->query("SELECT id FROM users WHERE email = 'admin@jobportal.com'");
if ($adminCheck->num_rows === 0) {
    $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
    $adminName = 'System Admin';
    $adminEmail = 'admin@jobportal.com';
    $stmt->bind_param("sss", $adminName, $adminEmail, $adminPass);
    $stmt->execute();
    $stmt->close();
}
