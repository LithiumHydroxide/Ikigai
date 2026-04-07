<?php
$pageTitle = "Tour Chats";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin();

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $requestId = (int)$_POST['request_id'];
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        // Verify request exists
        $stmt = $pdo->prepare("SELECT id FROM requests WHERE id = ? AND type = 'tour'");
        $stmt->execute([$requestId]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO messages (request_id, sender_id, message) VALUES (?, ?, ?)");
            $stmt->execute([$requestId, $_SESSION['user_id'], $message]);
            header("Location: chat.php?id=" . $requestId);
            exit;
        }
    }
}

// Get request_id from URL if viewing a specific chat
$requestId = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Get chat request details if viewing specific chat
$chatRequest = null;
if ($requestId) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as tenant_name, u.email as tenant_email, o.title as office_title, o.image_url as office_image
        FROM requests r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN offices o ON r.office_id = o.id
        WHERE r.id = ? AND r.type = 'tour'
    ");
    $stmt->execute([$requestId]);
    $chatRequest = $stmt->fetch();
    
    if (!$chatRequest) {
        echo '<div class="table-container animate-in"><p style="color: var(--danger);">Chat not found.</p></div>';
        include 'includes/footer.php';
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
    $messages = $stmt->fetchAll();
}
?>

<?php if (!$requestId): ?>
<!-- Show list of all conversations -->
<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">All Tour Conversations</h3>
        <p style="font-size: 0.9rem; color: var(--gray); margin-top: 0.5rem;">Manage conversations with tenants about tour scheduling</p>
    </div>
    <div style="padding: 1.5rem;">
        <?php
        $stmt = $pdo->query("
            SELECT 
                r.id as request_id,
                u.name as tenant_name,
                u.email as tenant_email,
                o.title as office_title,
                r.status as request_status,
                r.created_at as request_date,
                (SELECT COUNT(*) FROM messages WHERE request_id = r.id AND is_read = 0 AND sender_id != r.user_id) as unread_count,
                (SELECT message FROM messages WHERE request_id = r.id ORDER BY created_at DESC LIMIT 1) as last_message
            FROM requests r
            JOIN users u ON r.user_id = u.id
            LEFT JOIN offices o ON r.office_id = o.id
            WHERE r.type = 'tour'
            ORDER BY r.created_at DESC
        ");
        $conversations = $stmt->fetchAll();
        
        if (count($conversations) > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tenant</th>
                        <th>Office</th>
                        <th>Last Message</th>
                        <th>Status</th>
                        <th>Unread</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($conversations as $conv): 
                        $lastMessage = $conv['last_message'] ? 
                            (strlen($conv['last_message']) > 50 ? substr($conv['last_message'], 0, 50) . '...' : $conv['last_message']) 
                            : 'No messages yet';
                        $statusColor = $conv['request_status'] === 'approved' ? 'var(--success)' : 
                                       ($conv['request_status'] === 'rejected' ? 'var(--danger)' : 'var(--warning)');
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($conv['tenant_name']); ?></div>
                            <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($conv['tenant_email']); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($conv['office_title'] ?: 'N/A'); ?></td>
                        <td style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--gray); font-size: 0.9rem;"><?php echo htmlspecialchars($lastMessage); ?></td>
                        <td>
                            <span style="display: inline-block; padding: 4px 12px; background: <?php echo $statusColor; ?>20; color: <?php echo $statusColor; ?>; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">
                                <?php echo $conv['request_status']; ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($conv['unread_count'] > 0): ?>
                                <span style="background: var(--primary); color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;"><?php echo $conv['unread_count']; ?></span>
                            <?php else: ?>
                                <span style="color: var(--gray);">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?id=<?php echo $conv['request_id']; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-comments"></i> View Chat
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; color: var(--gray); padding: 2rem;">
                <i class="fas fa-comments" style="font-size: 3rem; margin-bottom: 1rem; display: block; color: var(--gray-light);"></i>
                No conversations yet.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- Show specific conversation -->
<div class="animate-in">
    <!-- Chat Header -->
    <div class="table-container" style="margin-bottom: 1.5rem;">
        <div style="padding: 1.5rem; display: flex; gap: 1rem; align-items: center;">
            <a href="chat.php" style="color: var(--primary); font-size: 1.2rem;"><i class="fas fa-arrow-left"></i></a>
            <img src="<?php echo htmlspecialchars($chatRequest['office_image'] ?: 'https://via.placeholder.com/80'); ?>" style="width: 80px; height: 60px; object-fit: cover; border-radius: var(--radius-sm);">
            <div style="flex: 1;">
                <h3 style="margin: 0;"><?php echo htmlspecialchars($chatRequest['office_title']); ?></h3>
                <p style="margin: 0.25rem 0 0; color: var(--gray); font-size: 0.9rem;">
                    Tenant: <strong><?php echo htmlspecialchars($chatRequest['tenant_name']); ?></strong> | 
                    Email: <?php echo htmlspecialchars($chatRequest['tenant_email']); ?> | 
                    Status: 
                    <span style="color: <?php echo $chatRequest['status'] === 'approved' ? 'var(--success)' : ($chatRequest['status'] === 'rejected' ? 'var(--danger)' : 'var(--warning)'); ?>; font-weight: 600;">
                        <?php echo ucfirst($chatRequest['status']); ?>
                    </span>
                </p>
            </div>
            <div>
                <a href="<?php echo $basePath; ?>/admin/requests.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-list"></i> All Requests
                </a>
            </div>
        </div>
    </div>

    <!-- Chat Messages -->
    <div class="table-container" style="margin-bottom: 1.5rem;">
        <div style="padding: 1rem 1.5rem; border-bottom: 1px solid #F1F5F9;">
            <h4 style="margin: 0;">Conversation with <?php echo htmlspecialchars($chatRequest['tenant_name']); ?></h4>
        </div>
        <div style="height: 400px; overflow-y: auto; padding: 1.5rem;">
            <?php if (count($messages) > 0): ?>
                <?php 
                $lastDate = '';
                foreach ($messages as $msg): 
                    $msgDate = date('M d, Y', strtotime($msg['created_at']));
                    if ($msgDate !== $lastDate):
                        $lastDate = $msgDate;
                ?>
                <div style="text-align: center; margin: 1rem 0; color: var(--gray); font-size: 0.85rem;"><?php echo $msgDate; ?></div>
                <?php endif; ?>
                
                <?php $isOwn = $msg['sender_id'] == $_SESSION['user_id']; ?>
                <div style="display: flex; justify-content: <?php echo $isOwn ? 'flex-end' : 'flex-start'; ?>; margin-bottom: 0.75rem;">
                    <div style="max-width: 70%; background: <?php echo $isOwn ? 'var(--primary)' : '#F1F5F9'; ?>; color: <?php echo $isOwn ? 'white' : 'var(--gray-dark)'; ?>; padding: 0.75rem 1rem; border-radius: <?php echo $isOwn ? '12px 12px 0 12px' : '12px 12px 12px 0'; ?>;">
                        <div style="font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; <?php echo $isOwn ? 'color: rgba(255,255,255,0.9)' : 'color: var(--gray)'; ?>;"><?php echo htmlspecialchars($msg['name']); ?></div>
                        <div style="word-wrap: break-word;"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                        <div style="font-size: 0.75rem; margin-top: 0.25rem; <?php echo $isOwn ? 'color: rgba(255,255,255,0.7)' : 'color: var(--gray)'; ?>; text-align: right;"><?php echo date('h:i A', strtotime($msg['created_at'])); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: var(--gray); padding: 2rem;">
                    <i class="fas fa-comment-dots" style="font-size: 2rem; margin-bottom: 0.5rem; display: block; color: var(--gray-light);"></i>
                    No messages yet. The tenant will be able to see this chat when they view their tour requests.
                </p>
            <?php endif; ?>
        </div>
        <div style="padding: 1rem 1.5rem; border-top: 1px solid #F1F5F9;">
            <form method="POST" style="display: flex; gap: 0.5rem;">
                <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                <textarea name="message" placeholder="Type your reply..." style="flex: 1; padding: 0.75rem; border: 1px solid #E2E8F0; border-radius: var(--radius-sm); resize: none; font-family: inherit;" rows="2" required></textarea>
                <button type="submit" name="send_message" class="btn btn-primary" style="align-self: flex-end;">
                    <i class="fas fa-paper-plane"></i> Send
                </button>
            </form>
        </div>
    </div>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
