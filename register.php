<?php
require_once __DIR__ . '/config/database.php';

// Calculate basePath for root-level files
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

// If already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: {$basePath}/admin/index.php");
    } else {
        header("Location: {$basePath}/Tenant/index.php");
    }
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = $_POST['phone'] ?? NULL;
    
    // Validation
    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if email exists
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        
        if ($checkStmt->fetch()) {
            $error = "Email already registered. Please login instead.";
        } else {
            // Create tenant account
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'tenant')");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone]);
            
            // Auto-login
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['name'] = $name;
            $_SESSION['role'] = 'tenant';
            
            header("Location: {$basePath}/Tenant/index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Ikigai</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/variable.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/admin.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-box animate-in">
            <div style="text-align: center; margin-bottom: 2rem;">
                <h1 style="color: var(--primary);">Create Account</h1>
                <p style="color: var(--gray);">Join Ikigai to manage your office space</p>
            </div>
            
            <?php if ($error): ?>
                <div style="background: #FEE2E2; color: #991B1B; padding: 10px; border-radius: var(--radius-sm); margin-bottom: 1rem; font-size: 0.9rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div style="background: #D1FAE5; color: #065F46; padding: 10px; border-radius: var(--radius-sm); margin-bottom: 1rem; font-size: 0.9rem;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <label style="font-weight: 600; font-size: 0.9rem;">Full Name</label>
                <input type="text" name="name" required placeholder="John Doe">
                
                <label style="font-weight: 600; font-size: 0.9rem;">Email Address</label>
                <input type="email" name="email" required placeholder="john@company.com">
                
                <label style="font-weight: 600; font-size: 0.9rem;">Phone Number (Optional)</label>
                <input type="text" name="phone" placeholder="+254 700 000 000">
                
                <label style="font-weight: 600; font-size: 0.9rem;">Password</label>
                <input type="password" name="password" required placeholder="Minimum 6 characters" minlength="6">
                
                <label style="font-weight: 600; font-size: 0.9rem;">Confirm Password</label>
                <input type="password" name="confirm_password" required placeholder="Re-enter password">
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Create Account</button>
            </form>
            <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--gray);">
                Already have an account? <a href="<?php echo $basePath; ?>/Tenant/login.php" style="color: var(--primary); text-decoration: none;">Login here</a>
            </div>
            <div style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: var(--gray);">
                <a href="<?php echo $basePath; ?>/index.php" style="color: var(--primary); text-decoration: none;">&larr; Back to Website</a>
            </div>
        </div>
    </div>
</body>
</html>