<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Get messages for a specific request
if ($action === 'get_messages' && isset($_GET['request_id'])) {
    $requestId = (int)$_GET['request_id'];
    
    // Verify user has access to this request
    if ($userRole === 'tenant') {
        $stmt = $pdo->prepare("SELECT id FROM requests WHERE id = ? AND user_id = ? AND type = 'tour'");
        $stmt->execute([$requestId, $userId]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM requests WHERE id = ? AND type = 'tour'");
        $stmt->execute([$requestId]);
    }
    
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
    
    // Fetch messages
    $stmt = $pdo->prepare("
        SELECT m.*, u.name, u.role
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.request_id = ?
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$requestId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark messages as read for the current user
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = 1 
        WHERE request_id = ? AND sender_id != ? AND is_read = 0
    ");
    $stmt->execute([$requestId, $userId]);
    
    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

// Send a new message
if ($action === 'send_message' && isset($_POST['request_id']) && isset($_POST['message'])) {
    $requestId = (int)$_POST['request_id'];
    $message = trim($_POST['message']);
    
    if (empty($message)) {
        http_response_code(400);
        echo json_encode(['error' => 'Message cannot be empty']);
        exit;
    }
    
    // Verify user has access to this request
    if ($userRole === 'tenant') {
        $stmt = $pdo->prepare("SELECT id FROM requests WHERE id = ? AND user_id = ? AND type = 'tour'");
        $stmt->execute([$requestId, $userId]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM requests WHERE id = ? AND type = 'tour'");
        $stmt->execute([$requestId]);
    }
    
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
    
    // Insert message
    $stmt = $pdo->prepare("
        INSERT INTO messages (request_id, sender_id, message) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$requestId, $userId, $message]);
    
    $messageId = $pdo->lastInsertId();
    
    echo json_encode(['success' => true, 'message_id' => $messageId]);
    exit;
}

// Get all chat conversations for admin
if ($action === 'get_conversations' && $userRole === 'admin') {
    $stmt = $pdo->query("
        SELECT 
            r.id as request_id,
            u.name as tenant_name,
            u.email as tenant_email,
            o.title as office_title,
            r.status as request_status,
            r.created_at as request_date,
            (SELECT COUNT(*) FROM messages WHERE request_id = r.id AND is_read = 0 AND sender_id != r.user_id) as unread_count,
            (SELECT message FROM messages WHERE request_id = r.id ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT created_at FROM messages WHERE request_id = r.id ORDER BY created_at DESC LIMIT 1) as last_message_date
        FROM requests r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN offices o ON r.office_id = o.id
        WHERE r.type = 'tour'
        ORDER BY last_message_date DESC, r.created_at DESC
    ");
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'conversations' => $conversations]);
    exit;
}

// Get tenant's chat conversations
if ($action === 'get_my_conversations' && $userRole === 'tenant') {
    $stmt = $pdo->prepare("
        SELECT 
            r.id as request_id,
            o.title as office_title,
            o.image_url as office_image,
            r.status as request_status,
            r.created_at as request_date,
            (SELECT COUNT(*) FROM messages WHERE request_id = r.id AND is_read = 0 AND sender_id != ?) as unread_count,
            (SELECT message FROM messages WHERE request_id = r.id ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT created_at FROM messages WHERE request_id = r.id ORDER BY created_at DESC LIMIT 1) as last_message_date
        FROM requests r
        LEFT JOIN offices o ON r.office_id = o.id
        WHERE r.type = 'tour' AND r.user_id = ?
        ORDER BY last_message_date DESC, r.created_at DESC
    ");
    $stmt->execute([$userId, $userId]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'conversations' => $conversations]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid action']);
