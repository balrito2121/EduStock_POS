<?php
// XAMPP defaults. Change these values if your MySQL settings differ.
date_default_timezone_set('Asia/Manila');
define('APP_NAME', 'EduStock POS');
define('APP_SUBTITLE', 'School Supplies & Inventory');
$db_host = '127.0.0.1';
$db_port = 3306;
$db_user = 'root';
$db_password = '';
$db_name = 'edustock_pos';
try {
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('mysqli extension unavailable');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($db_host, $db_user, $db_password, $db_name, $db_port);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+08:00'");
} catch (Throwable $e) {
    error_log('EduStock connection: ' . $e->getMessage());
    http_response_code(503);
    $message = 'Database connection failed. Start MySQL, import edustock_pos.sql, and check conn.php.';
    if (strpos($_SERVER['SCRIPT_NAME'] ?? '', 'authenticate.php') !== false ||
        strpos($_SERVER['SCRIPT_NAME'] ?? '', 'process_') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message]);
    } else {
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }
    exit;
}
