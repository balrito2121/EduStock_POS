<?php
require_once __DIR__ . '/authorize.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!csrf_valid($_POST['csrf_token'] ?? null)) access_denied('Session expired. Refresh and try again.', 403, true);
require_once 'conn.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please enter both username and password.']);
    exit;
}

try {
$stmt = $conn->prepare("SELECT id, username, full_name, password, user_level, status FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
    exit;
}

if ($user['status'] !== 'active') {
    echo json_encode(['success' => false, 'message' => 'Your account is inactive. Contact an admin.']);
    exit;
}

// Regenerate session ID for security
session_regenerate_id(true);
$_SESSION['user_id']    = (int)$user['id'];
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$_SESSION['username']   = $user['username'];
$_SESSION['full_name']  = $user['full_name'];
$_SESSION['user_level'] = $user['user_level'];

// Route based on role
$redirect = ($user['user_level'] === 'cashier') ? 'pos.php' : 'reports.php';

echo json_encode([
    'success'  => true,
    'redirect' => $redirect
]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Login failed. Check the database setup.']);
}
