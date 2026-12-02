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
    <title>Sign In — EduStock POS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { min-height:100vh; display: grid; grid-template-columns: 1.1fr 1fr; background: #ffffff; }
        .left-panel {
            background: linear-gradient(145deg,#1d4ed8,#2563eb 55%,#0d9488); color: #ffffff; padding: 60px;
            display: flex; flex-direction: column; justify-content: center;
        }
        .left-panel h1 { font-size: 36px; margin-bottom: 16px; line-height: 1.2; }
        .left-panel p { color: #e0f2fe; font-size: 16px; max-width: 440px; }
        .right-panel {
            display: flex; align-items: center; justify-content: center; padding: 40px; background: #f0f7ff;
        }
        .login-box {
            background: #ffffff; padding: 42px; border-radius: 12px; width: 100%; max-width: 400px;
            border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
        }
        .login-box h2 { font-size: 22px; margin-bottom: 6px; }
        .login-box .subtitle { color: #64748b; font-size: 14px; margin-bottom: 24px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155; }
        #errorMsg { color: #dc2626; font-size: 14px; margin-top: 14px; text-align: center; font-weight: 500; }
        @media (max-width: 850px) { body { grid-template-columns: 1fr; } .left-panel { display: none; } }
    </style>
</head>
<body>
    <div class="left-panel">
        <div class="auth-mark">ES</div><p class="eyebrow">SCHOOL SUPPLY RETAIL</p><h1>EduStock POS</h1><h2>Smart Inventory. Seamless Sales.</h2>
        <p>Your all-in-one workspace for school supplies, fast checkout, accurate stock and informed store decisions.</p>
    </div>

    <div class="right-panel">
        <div class="login-box">
            <h2>Welcome to EduStock POS</h2>
            <p class="subtitle">Sign in with your staff credentials to continue.</p>

            <form id="loginForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="e.g., admin" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" id="loginBtn" class="btn btn-primary" style="width:100%; padding:13px;">Sign In</button>
            </form>
            <div id="errorMsg"></div>
            <p style="text-align:center; margin-top:20px; font-size:14px; color:#475569;">
    Need a staff account? <a href="register.php" style="color:#1d4ed8; font-weight:600; text-decoration:none;">Register here</a>
</p>
        </div>
    </div>

    <script>
        document.getElementById("loginForm").addEventListener("submit", function(e) {
            e.preventDefault();
            const btn = document.getElementById("loginBtn");
            const errorMsg = document.getElementById("errorMsg");
            btn.disabled = true;
            btn.textContent = "Signing in...";
            errorMsg.textContent = "";

            fetch("authenticate.php", { method: "POST", body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) window.location.href = data.redirect;
                else errorMsg.textContent = data.message;
            })
            .catch(() => errorMsg.textContent = "Unable to connect to server.")
            .finally(() => { btn.disabled = false; btn.textContent = "Sign In"; });
        });
    </script>
</body>
</html>