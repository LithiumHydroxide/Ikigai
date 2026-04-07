<?php
require_once __DIR__ . '/config/database.php';

$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Require login
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please login or register to request a tour.";
        header("Location: {$basePath}/Tenant/login.php");
        exit;
    }
    
    $office_id = $_POST['office_id'];
    $user_id = $_SESSION['user_id'];
    $date = $_POST['date'];
    $message = $_POST['message'] ?? '';
    
    // Server-side validation: Check if date is in the past
    $today = date('Y-m-d');
    if ($date < $today) {
        $_SESSION['error'] = "Cannot schedule a tour for a past date. Please select a future date.";
        header("Location: {$basePath}/office.php?id=$office_id");
        exit;
    }
    
    // Check if date is too far in the future (90 days max)
    $maxDate = date('Y-m-d', strtotime('+90 days'));
    if ($date > $maxDate) {
        $_SESSION['error'] = "Tours can only be scheduled up to 90 days in advance.";
        header("Location: {$basePath}/office.php?id=$office_id");
        exit;
    }
    
    // Check if user already has pending tour request for this office
    $checkStmt = $pdo->prepare("SELECT id FROM requests WHERE user_id = ? AND office_id = ? AND type = 'tour' AND status = 'pending'");
    $checkStmt->execute([$user_id, $office_id]);
    if ($checkStmt->fetch()) {
        $_SESSION['error'] = "You already have a pending tour request for this office.";
        header("Location: {$basePath}/office.php?id=$office_id");
        exit;
    }
    
    // Insert Request
    $stmt = $pdo->prepare("INSERT INTO requests (user_id, office_id, type, message, status) VALUES (?, ?, 'tour', ?, 'pending')");
    
    if ($stmt->execute([$user_id, $office_id, $message])) {
        $_SESSION['success'] = "Tour request sent successfully! We will contact you soon.";
        header("Location: {$basePath}/office.php?id=$office_id");
        exit;
    } else {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: {$basePath}/office.php?id=$office_id");
        exit;
    }
} else {
    header("Location: {$basePath}/index.php");
    exit;
}
?>