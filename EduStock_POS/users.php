<?php
require_once "authorize.php";
authorize(['admin']);
require_once "conn.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $uid    = (int)($_POST['user_id'] ?? 0);
    $role   = $_POST['user_level'] ?? '';
    $status = $_POST['status'] ?? '';

    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Session expired. Refresh and try again.';
    } elseif ($uid === (int)$_SESSION['user_id']) {
        $error = "You cannot modify your own role or status.";
    } elseif (in_array($role, ['admin', 'manager', 'cashier'], true) && in_array($status, ['active', 'inactive'], true)) {
        $stmt = $conn->prepare("UPDATE users SET user_level = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssi", $role, $status, $uid);
        $stmt->execute();
        $stmt->close();
        header("Location: users.php?updated=1");
        exit;
    } else {
        $error = 'Invalid role or status.';
    }
}

$users = $conn->query("SELECT id, username, full_name, user_level, status, created_at FROM users ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff & Roles | EduStock POS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "navbar.php"; ?>

<div class="container">
    <div class="page-header">
        <h1>Staff & Role Management</h1>
        <p>Assign system access levels and manage active staff accounts.</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="card" style="border-left: 4px solid var(--danger); color: #991b1b; padding: 14px 20px;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="card" style="border-left: 4px solid var(--success); color: #065f46; padding: 14px 20px;">
            User permissions updated successfully.
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>Registered Staff Accounts</h3>
        <table>
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Username</th>
                    <th style="width: 180px;">Access Level</th>
                    <th style="width: 160px;">Account Status</th>
                    <th style="width: 140px; text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($u = $users->fetch_assoc()): ?>
                <?php
                    $isSelf = ((int)$u['id'] === (int)$_SESSION['user_id']);
                    $formId = "user-form-" . $u['id'];
                    $initials = strtoupper(substr($u['full_name'], 0, 1));
                ?>
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <span class="avatar-circle"><?= htmlspecialchars($initials) ?></span>
                            <div>
                                <div style="font-weight:600; color:var(--text-main);"><?= htmlspecialchars($u['full_name']) ?></div>
                                <div style="font-size:12px; color:var(--text-muted);">Joined <?= date("M d, Y", strtotime($u['created_at'])) ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="color:var(--text-muted); font-weight:500;">@<?= htmlspecialchars($u['username']) ?></td>
                    <td>
                        <select name="user_level" form="<?= $formId ?>" <?= $isSelf ? 'disabled' : '' ?>>
                            <option value="cashier" <?= $u['user_level'] === 'cashier' ? 'selected' : '' ?>>Cashier</option>
                            <option value="manager" <?= $u['user_level'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                            <option value="admin"   <?= $u['user_level'] === 'admin'   ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </td>
                    <td>
                        <select name="status" form="<?= $formId ?>" <?= $isSelf ? 'disabled' : '' ?>>
                            <option value="active"   <?= $u['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $u['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </td>
                    <td style="text-align: right;">
                        <?php if ($isSelf): ?>
                            <span class="badge badge-success">Current Admin</span>
                        <?php else: ?>
                            <form id="<?= $formId ?>" method="POST" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" name="update_user" class="btn btn-primary" style="padding: 8px 16px;">Save</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>