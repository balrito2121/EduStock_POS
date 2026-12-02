<?php $current = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">ES</span>
        <div>
            <div class="brand-title">EduStock POS</div>
            <div class="brand-sub">Smart retail workspace</div>
        </div>
    </div>

    <div class="sidebar-section">Main Menu</div>
    <nav class="sidebar-nav">
        <a href="pos.php" class="<?= $current == 'pos.php' ? 'active' : '' ?>">
            POS Terminal
        </a>
        <a href="my_sales.php" class="<?= $current == 'my_sales.php' ? 'active' : '' ?>">My Transactions</a>
        <?php if (in_array($_SESSION['user_level'] ?? '', ['admin', 'manager'])): ?>
            <a href="inventory.php" class="<?= $current == 'inventory.php' ? 'active' : '' ?>">
                Inventory
            </a>
            <a href="catalog.php" class="<?= $current == 'catalog.php' ? 'active' : '' ?>">Categories &amp; Suppliers</a>
            <a href="stock_logs.php" class="<?= $current == 'stock_logs.php' ? 'active' : '' ?>">Stock Movement Log</a>
            <a href="reports.php" class="<?= $current == 'reports.php' ? 'active' : '' ?>">
                Dashboard &amp; Sales Reports
            </a>
        <?php endif; ?>
        <?php if (($_SESSION['user_level'] ?? '') === 'admin'): ?>
            <div class="sidebar-section" style="margin-top: 18px;">Administration</div>
            <a href="users.php" class="<?= $current == 'users.php' ? 'active' : '' ?>">
                Staff & Roles
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="brand-note">Smart Inventory.<br>Seamless Sales.</div>
        <div class="user-info">
            <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Staff') ?></div>
            <div class="user-role"><?= htmlspecialchars(ucfirst($_SESSION['user_level'] ?? '')) ?></div>
        </div>
        <form action="logout.php" method="POST" onsubmit="return confirm('Sign out of your session?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <button type="submit" class="btn-logout" style="width:100%;border:0;cursor:pointer;">Sign Out</button>
        </form>
    </div>
</aside>