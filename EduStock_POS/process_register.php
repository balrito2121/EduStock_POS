<?php
header('Content-Type: application/json');
require_once __DIR__ . '/authorize.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!csrf_valid($_POST['csrf_token'] ?? null)) access_denied('Session expired. Refresh and try again.', 403, true);
require_once 'conn.php';

$full_name  = trim($_POST['full_name'] ?? '');
$username   = trim($_POST['username'] ?? '');
$password   = $_POST['password'] ?? '';
$user_level = 'cashier'; // Always default public registrations to cashier

// 1. Validate required fields
if (empty($full_name) || empty($username) || strlen($full_name) > 150 || strlen($username) > 80) {
    echo json_encode(['success' => false, 'message' => 'Full name and username are required (maximum 150 and 80 characters).']);
    exit;
}

// 2. Validate password length
if (strlen($password) < 8 || strlen($password) > 72) {
    echo json_encode(['success' => false, 'message' => 'Password must be 8–72 bytes long.']);
    exit;
}

// 3. Hash password securely
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 4. Insert into edustock_pos.users
try {
    $stmt = $conn->prepare("INSERT INTO users (username, full_name, password, user_level, status) VALUES (?, ?, ?, ?, 'inactive')");
    $stmt->bind_param("ssss", $username, $full_name, $hashed_password, $user_level);
    $stmt->execute();
    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Account created. Ask the administrator to activate your account.'
    ]);

} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        echo json_encode(['success' => false, 'message' => 'That username is already taken.']);
    } else {
        error_log($e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Registration failed. Check database setup.']);
    }
}
?>