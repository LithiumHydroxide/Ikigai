<?php
require_once __DIR__ . '/../config/database.php';

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

session_start();
session_destroy();
header("Location: {$basePath}/Tenant/login.php");
exit;
?>