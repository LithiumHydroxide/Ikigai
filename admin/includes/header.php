<?php
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Ikigai</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/variable.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div style="background: #D1FAE5; color: #065F46; padding: 1rem; text-align: center; border-bottom: 1px solid #A7F3D0;">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div style="background: #FEE2E2; color: #991B1B; padding: 1rem; text-align: center; border-bottom: 1px solid #FECACA;">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <a href="<?php echo $basePath; ?>/admin/index.php" class="logo">Ikigai Admin</a>
            <ul class="admin-nav">
    <li><a href="<?php echo $basePath; ?>/admin/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/offices.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'offices.php' ? 'active' : ''; ?>"><i class="fas fa-building"></i> Offices</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/tenants.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'tenants.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Tenants</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/lease-commitments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'lease-commitments.php' ? 'active' : ''; ?>"><i class="fas fa-file-contract"></i> Lease Commitments</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/terminations.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'terminations.php' ? 'active' : ''; ?>"><i class="fas fa-sign-out-alt"></i> Terminations</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/maintenance.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'maintenance.php' ? 'active' : ''; ?>"><i class="fas fa-tools"></i> Maintenance</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/payments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>"><i class="fas fa-credit-card"></i> Payments</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/requests.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'requests.php' ? 'active' : ''; ?>"><i class="fas fa-calendar-check"></i> Requests</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/chat.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'chat.php' ? 'active' : ''; ?>"><i class="fas fa-comments"></i> Tour Chats</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Reports</a></li>
    <li><a href="<?php echo $basePath; ?>/admin/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
</ul>
        </aside>

        <div class="admin-content">
            <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.5rem;"><?php echo $pageTitle ?? 'Dashboard'; ?></h2>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="color: var(--gray);">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    <div style="width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                        <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
                    </div>
                </div>
            </header>