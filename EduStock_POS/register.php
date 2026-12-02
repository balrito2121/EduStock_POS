<?php
require_once __DIR__ . '/authorize.php';
if (isset($_SESSION['user_id'])) {
    header('Location: ' . home_page());
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Account | EduStock POS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .auth-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 36px;
            width: 100%;
            max-width: 420px;
            box-shadow: var(--shadow-md);
        }
        .auth-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .auth-header h2 {
            margin: 0;
            font-size: 22px;
            color: var(--text-main);
        }
        .auth-header p {
            margin: 6px 0 0;
            font-size: 14px;
            color: var(--text-muted);
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 6px;
        }
        .alert {
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 16px;
            display: none;
        }
        .alert-error { background: var(--danger-bg); color: #991b1b; }
        .alert-success { background: var(--success-bg); color: #065f46; }
        .auth-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: var(--text-muted);
        }
        .auth-footer a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }
        .auth-footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="auth-card">
    <div class="auth-header">
        <div class="auth-mark">ES</div><h2>Join EduStock POS</h2>
        <p>School supply retail · Staff registration<br><small>New cashier accounts require administrator activation.</small></p>
    </div>

    <div id="statusMsg" class="alert"></div>

    <form id="registerForm" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" placeholder="e.g. Juan Dela Cruz" required>
        </div>

        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Enter a unique username" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Minimum 8 characters" minlength="8" required>
        </div>

        <button type="submit" id="submitBtn" class="btn btn-primary" style="width:100%; padding:12px;">
            Create Account
        </button>
    </form>

    <div class="auth-footer">
        Already have an account? <a href="login.php">Sign In</a>
    </div>
</div>

<script>
document.getElementById("registerForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const btn = document.getElementById("submitBtn");
    const statusMsg = document.getElementById("statusMsg");

    btn.disabled = true;
    btn.textContent = "Creating account...";
    statusMsg.style.display = "none";

    fetch("process_register.php", {
        method: "POST",
        body: new FormData(this)
    })
    .then(res => res.json())
    .then(data => {
        statusMsg.textContent = data.message;
        statusMsg.className = "alert " + (data.success ? "alert-success" : "alert-error");
        statusMsg.style.display = "block";

        if (data.success) {
            setTimeout(() => {
                window.location.href = "login.php";
            }, 1200);
        } else {
            btn.disabled = false;
            btn.textContent = "Create Account";
        }
    })
    .catch(() => {
        statusMsg.textContent = "A network error occurred. Please try again.";
        statusMsg.className = "alert alert-error";
        statusMsg.style.display = "block";
        btn.disabled = false;
        btn.textContent = "Create Account";
    });
});
</script>

</body>
</html>