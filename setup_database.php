<?php
/**
 * setup_database.php — Creates the gym_management database and all tables
 * Run this ONCE to set up the database structure
 */

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    // Connect without database first
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `gym_management` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `gym_management`");

    // Members table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `members` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `age` INT NOT NULL,
        `phone` VARCHAR(20) NOT NULL,
        `plan` ENUM('Monthly','Quarterly','Yearly') NOT NULL DEFAULT 'Monthly',
        `join_date` DATE NOT NULL,
        `expiry_date` DATE NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Attendance table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `attendance` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `member_id` INT NOT NULL,
        `date` DATE NOT NULL,
        `status` ENUM('Present','Absent') NOT NULL DEFAULT 'Present',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
        UNIQUE KEY `unique_attendance` (`member_id`, `date`)
    ) ENGINE=InnoDB");

    // Workouts table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `workouts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `member_id` INT NOT NULL,
        `day` VARCHAR(20) NOT NULL,
        `workout_plan` TEXT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
        UNIQUE KEY `unique_workout` (`member_id`, `day`)
    ) ENGINE=InnoDB");

    // Payments table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `payments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `member_id` INT NOT NULL,
        `amount` DECIMAL(10,2) NOT NULL,
        `payment_date` DATE NOT NULL,
        `note` VARCHAR(255) DEFAULT '',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // Admin users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `admins` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Insert default admin (username: admin, password: admin123)
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO `admins` (`username`, `password`) VALUES (?, ?)");
    $stmt->execute(['admin', $hash]);

    echo json_encode([
        'success' => true,
        'message' => 'Database "gym_management" and all tables created successfully! Default admin: admin / admin123'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Setup failed: ' . $e->getMessage()]);
}
?>
