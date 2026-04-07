<?php
require_once __DIR__ . '/../config/database.php';

$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ikigai | Find Your Purpose Space</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/variable.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/components.css">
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
    <header>
        <div class="container nav-container">
            <a href="<?php echo $basePath; ?>/index.php" class="logo">Ikigai.</a>
            <ul class="nav-links">
                <li><a href="<?php echo $basePath; ?>/index.php">Home</a></li>
                <li><a href="<?php echo $basePath; ?>/listings.php">Offices</a></li>
                <li><a href="#">About</a></li>
            </ul>
           <div style="display: flex; gap: 10px;">
    <a href="<?php echo $basePath ?? ''; ?>/register.php" class="btn btn-primary" style="background: var(--secondary);">Register</a>
    <a href="<?php echo $basePath ?? ''; ?>/Tenant/login.php" class="btn btn-primary">Tenant Login</a>
    <a href="<?php echo $basePath ?? ''; ?>/admin/login.php" class="btn btn-primary">Admin Login</a>
</div>
        </div>
    </header>
    <main>