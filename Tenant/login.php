<?php
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Tenant folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

// If already logged in as tenant
if (isset($_SESSION['role']) && $_SESSION['role'] === 'tenant') {
    header("Location: {$basePath}/Tenant/index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'tenant'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['phone'] = $user['phone'] ?? '';
        $_SESSION['company'] = $user['company'] ?? '';
        header("Location: {$basePath}/Tenant/index.php");
        exit;
    } else {
        $error = "Invalid credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Login | Ikigai</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/variable.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/admin.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-box animate-in">
            <div style="text-align: center; margin-bottom: 2rem;">
                <h1 style="color: var(--primary);">Ikigai Tenant</h1>
                <p style="color: var(--gray);">Sign in to manage your lease</p>
            </div>
            
            <?php if ($error): ?>
                <div style="background: #FEE2E2; color: #991B1B; padding: 10px; border-radius: var(--radius-sm); margin-bottom: 1rem; font-size: 0.9rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <label style="font-weight: 600; font-size: 0.9rem;">Email Address</label>
                <input type="email" name="email" required placeholder="tenant@demo.com">
                
                <label style="font-weight: 600; font-size: 0.9rem;">Password</label>
                <input type="password" name="password" required placeholder="••••••••">
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Sign In</button>
            </form>
            <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--gray);">
                <a href="<?php echo $basePath; ?>/index.php" style="color: var(--primary); text-decoration: none;">&larr; Back to Website</a>
            </div>
        </div>
    </div>
</body>
</html>