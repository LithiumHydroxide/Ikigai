<?php
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        $basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        if ($basePath === '/' || $basePath === '.') {
            $basePath = '';
        }
        header("Location: {$basePath}/admin/login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: /Tenant/index.php");
        exit;
    }
}
?>