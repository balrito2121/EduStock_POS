<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('EDUSTOCKPOSSESSID');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
function home_page(): string {
    return ($_SESSION['user_level'] ?? '') === 'cashier' ? 'pos.php' : 'reports.php';
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_valid($token): bool {
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
function access_denied(string $message, int $code, bool $json): void {
    if ($json) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message]);
    } elseif ($code === 401) {
        header('Location: login.php');
    } else {
        http_response_code($code);
        echo '<h2>Access denied</h2><p>' . htmlspecialchars($message) . '</p><a href="index.php">Return to home</a>';
    }
    exit;
}
function authorize(array $allowed_roles = [], bool $json = false): void {
    if (!isset($_SESSION['user_id'])) access_denied('Please sign in.', 401, $json);
    global $conn;
    require_once __DIR__ . '/conn.php'; // refresh permissions from the database
    try {
        $stmt = $conn->prepare('SELECT id, username, full_name, user_level, status FROM users WHERE id = ?');
        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        access_denied('Unable to verify staff account. Check database setup.', 503, $json);
    }
    if (!$user || $user['status'] !== 'active') {
        $_SESSION = [];
        session_destroy();
        access_denied('Your session is no longer active. Sign in again.', 401, $json);
    }
    foreach (['username', 'full_name', 'user_level'] as $field) $_SESSION[$field] = $user[$field];
    $_SESSION['user_id'] = (int)$user['id'];
    if ($allowed_roles && !in_array($user['user_level'], $allowed_roles, true)) access_denied('You do not have permission to access this page.', 403, $json);
}
