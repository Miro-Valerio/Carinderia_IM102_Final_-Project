<?php
// includes/layout.php
// Usage: include this at top of every authenticated page after session_start()
// Set $pageTitle before including

$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';

// Map current script to nav item
$script = basename($_SERVER['PHP_SELF']);
$path = $_SERVER['PHP_SELF'];

function isActive($page) {
    global $activePage, $path;
    if ($activePage === $page) return 'active';
    if (strpos($path, '/modules/' . $page) !== false) return 'active';
    return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> — Check'N Jos</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <h2>🍽 Check'N Jos</h2>
            <p>Carinderia Management</p>
        </div>
        <div class="sidebar-user" style="display:flex;align-items:center;gap:10px;">
            <?php
            $sPhoto = $_SESSION['profile_photo'] ?? null;
            ?>
            <div style="width:38px;height:38px;border-radius:50%;overflow:hidden;border:2px solid rgba(255,255,255,0.2);flex-shrink:0;background:rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;">
                <?php if ($sPhoto): ?>
                    <img src="<?php echo BASE_URL . '/assets/uploads/profiles/' . htmlspecialchars($sPhoto); ?>" style="width:100%;height:100%;object-fit:cover;" alt="photo">
                <?php else: ?>
                    <span style="font-size:18px;"></span>
                <?php endif; ?>
            </div>
            <div>
                <strong style="display:block;font-size:13px;"><?php echo htmlspecialchars($_SESSION['fullname'] ?? ''); ?></strong>
                <span><?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?></span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Main</div>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="<?php echo isActive('dashboard'); ?>">
                <span class="icon">Dashboard</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/profile.php" class="<?php echo isActive('profile'); ?>">
                <span class="icon">Profile</span>
            </a>

            <div class="nav-label">Operations</div>
            <a href="<?php echo BASE_URL; ?>/modules/orders/index.php" class="<?php echo isActive('orders'); ?>">
                <span class="icon">Orders</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/transactions/index.php" class="<?php echo isActive('transactions'); ?>">
                <span class="icon">Transactions</span>
            </a>

            <div class="nav-label">Catalog</div>
            <a href="<?php echo BASE_URL; ?>/modules/menu/index.php" class="<?php echo isActive('menu'); ?>">
                <span class="icon">Menu</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/inventory/index.php" class="<?php echo isActive('inventory'); ?>">
                <span class="icon">Inventory</span>
            </a>

            <?php if (isAdmin()): ?>
            <div class="nav-label">Admin</div>
            <a href="<?php echo BASE_URL; ?>/modules/users/index.php" class="<?php echo isActive('users'); ?>">
                <span class="icon">Users</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/reports/index.php" class="<?php echo isActive('reports'); ?>">
                <span class="icon">Reports</span>
            </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <a href="<?php echo BASE_URL; ?>/logout.php">
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <div class="main">
        <div class="topbar">
            <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
            <div class="topbar-right"><?php echo date('l, F j, Y'); ?></div>
        </div>
        <div class="content">
<?php