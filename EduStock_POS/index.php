<?php
require_once __DIR__ . '/authorize.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
} else {
    header('Location: ' . home_page());
}
exit;
