<?php
require_once __DIR__ . '/../../includes/auth_check.php';

// Calculate basePath for Tenant folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

requireLogin();
if ($_SESSION['role'] !== 'tenant') {
    header("Location: {$basePath}/admin/index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Dashboard | Ikigai</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/variable.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <a href="<?php echo $basePath; ?>/Tenant/index.php" class="logo">Ikigai Tenant</a>
            <ul class="admin-nav">
    <li><a href="<?php echo $basePath; ?>/Tenant/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="<?php echo $basePath; ?>/Tenant/leases.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'leases.php' ? 'active' : ''; ?>"><i class="fas fa-file-contract"></i> My Leases</a></li>
    <li><a href="<?php echo $basePath; ?>/Tenant/commitments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'commitments.php' ? 'active' : ''; ?>"><i class="fas fa-clipboard-list"></i> Commitments</a></li>
    <li><a href="<?php echo $basePath; ?>/Tenant/terminate-lease.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'terminate-lease.php' ? 'active' : ''; ?>"><i class="fas fa-sign-out-alt"></i> Terminate Lease</a></li>
    <li><a href="<?php echo $basePath; ?>/Tenant/payments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>"><i class="fas fa-credit-card"></i> Payments</a></li>
    <li><a href="<?php echo $basePath; ?>/Tenant/maintenance.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'maintenance.php' ? 'active' : ''; ?>"><i class="fas fa-tools"></i> Maintenance</a></li>
    <li><a href="<?php echo $basePath; ?>/Tenant/chat.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'chat.php' ? 'active' : ''; ?>"><i class="fas fa-comments"></i> Tour Chats</a></li>
    <li><a href="<?php echo $basePath; ?>/Tenant/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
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