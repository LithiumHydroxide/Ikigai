<?php
$pageTitle = "Dashboard";
require_once __DIR__ . '/../config/database.php';

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$userId = $_SESSION['user_id'];

$activeLeases = $pdo->prepare("SELECT COUNT(*) FROM leases WHERE user_id = ? AND status = 'active'");
$activeLeases->execute([$userId]);
$activeLeasesCount = $activeLeases->fetchColumn();

$pendingPayments = $pdo->prepare("SELECT COUNT(*) FROM payments p JOIN leases l ON p.lease_id = l.id WHERE l.user_id = ? AND p.status = 'pending'");
$pendingPayments->execute([$userId]);
$pendingPaymentsCount = $pendingPayments->fetchColumn();

$totalPaid = $pdo->prepare("SELECT SUM(p.amount) FROM payments p JOIN leases l ON p.lease_id = l.id WHERE l.user_id = ? AND p.status = 'paid'");
$totalPaid->execute([$userId]);
$totalPaidAmount = $totalPaid->fetchColumn() ?? 0;

$activeLeaseInfo = $pdo->prepare("
    SELECT l.*, o.title, o.location, o.image_url 
    FROM leases l 
    JOIN offices o ON l.office_id = o.id 
    WHERE l.user_id = ? AND l.status = 'active' 
    LIMIT 1
");
$activeLeaseInfo->execute([$userId]);
$lease = $activeLeaseInfo->fetch();
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Active Leases</h3>
            <p><?php echo $activeLeasesCount; ?></p>
        </div>
        <div class="stat-icon bg-blue-light"><i class="fas fa-file-contract"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Payments</h3>
            <p><?php echo $pendingPaymentsCount; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Paid</h3>
            <p>KSh <?php echo number_format($totalPaidAmount, 2); ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-dollar-sign"></i></div>
    </div>
</div>

<?php if ($lease): ?>
<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">Current Office</h3>
    </div>
    <div style="padding: 1.5rem; display: flex; gap: 1.5rem; align-items: center;">
        <img src="<?php echo htmlspecialchars($lease['image_url']); ?>" style="width: 150px; height: 100px; object-fit: cover; border-radius: var(--radius-sm);">
        <div style="flex: 1;">
            <h4 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($lease['title']); ?></h4>
            <p style="color: var(--gray); margin-bottom: 0.5rem;">📍 <?php echo htmlspecialchars($lease['location']); ?></p>
            <p style="font-size: 0.9rem;">Lease Period: <?php echo date('M d, Y', strtotime($lease['start_date'])); ?> - <?php echo date('M d, Y', strtotime($lease['end_date'])); ?></p>
        </div>
        <a href="<?php echo $basePath; ?>/Tenant/leases.php" class="btn btn-primary btn-sm">View Details</a>
    </div>
</div>
<?php else: ?>
<div class="table-container animate-in">
    <div style="padding: 3rem; text-align: center; color: var(--gray);">
        <i class="fas fa-building" style="font-size: 3rem; margin-bottom: 1rem; color: var(--primary);"></i>
        <h3>No Active Lease</h3>
        <p>You don't have an active office lease. Contact admin to rent an office.</p>
        <a href="<?php echo $basePath; ?>/listings.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Offices</a>
    </div>
</div>
<?php endif; ?>

<?php
// Add available offices section
$availableOffices = $pdo->query("SELECT * FROM offices WHERE status = 'available' LIMIT 4")->fetchAll();

// Get recent tour conversations count
$tourChats = $pdo->prepare("
    SELECT COUNT(DISTINCT r.id) 
    FROM requests r
    LEFT JOIN messages m ON r.id = m.request_id
    WHERE r.type = 'tour' AND r.user_id = ?
");
$tourChats->execute([$userId]);
$tourChatsCount = $tourChats->fetchColumn();

// Get unread messages count
$unreadMessages = $pdo->prepare("
    SELECT COUNT(m.id)
    FROM messages m
    JOIN requests r ON m.request_id = r.id
    WHERE r.user_id = ? AND m.sender_id != ? AND m.is_read = 0
");
$unreadMessages->execute([$userId, $userId]);
$unreadCount = $unreadMessages->fetchColumn();

// Get recent conversations for display
$recentChats = $pdo->prepare("
    SELECT 
        r.id as request_id,
        o.title as office_title,
        o.image_url as office_image,
        r.status as request_status,
        (SELECT COUNT(*) FROM messages WHERE request_id = r.id AND is_read = 0 AND sender_id != ?) as unread_count,
        (SELECT message FROM messages WHERE request_id = r.id ORDER BY created_at DESC LIMIT 1) as last_message
    FROM requests r
    LEFT JOIN offices o ON r.office_id = o.id
    WHERE r.type = 'tour' AND r.user_id = ?
    ORDER BY r.created_at DESC
    LIMIT 3
");
$recentChats->execute([$userId, $userId]);
$recentChatsList = $recentChats->fetchAll();
?>

<div class="table-container animate-in" style="margin-top: 2rem;">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center;">
        <h3 style="font-size: 1.1rem;">Available Offices</h3>
        <a href="<?php echo $basePath; ?>/listings.php" class="btn btn-primary btn-sm">View All</a>
    </div>
    <div style="padding: 1.5rem; display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1.5rem;">
        <?php foreach ($availableOffices as $office): ?>
        <div class="card office-card" style="box-shadow: none; border: 1px solid #E2E8F0;">
            <img src="<?php echo htmlspecialchars($office['image_url']); ?>" style="width: 100%; height: 150px; object-fit: cover; border-radius: var(--radius-sm);">
            <div style="padding: 1rem;">
                <h4 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($office['title']); ?></h4>
                <p style="color: var(--primary); font-weight: 600;">KSh <?php echo number_format($office['price_monthly']); ?><span style="font-weight: 400; color: var(--gray); font-size: 0.9rem;">/mo</span></p>
                <a href="<?php echo $basePath; ?>/office.php?id=<?php echo $office['id']; ?>" class="btn btn-primary btn-sm" style="width: 100%; margin-top: 1rem;">View Details</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Tour Chats Section -->
<div class="table-container animate-in" style="margin-top: 2rem;">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center;">
        <h3 style="font-size: 1.1rem;">
            <i class="fas fa-comments" style="color: var(--primary); margin-right: 0.5rem;"></i>
            Tour Conversations
            <?php if ($unreadCount > 0): ?>
                <span style="background: var(--danger); color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; margin-left: 0.5rem;"><?php echo $unreadCount; ?> new</span>
            <?php endif; ?>
        </h3>
        <a href="<?php echo $basePath; ?>/Tenant/chat.php" class="btn btn-primary btn-sm">View All Chats</a>
    </div>
    <?php if ($tourChatsCount > 0): ?>
        <div style="padding: 1.5rem;">
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <?php foreach ($recentChatsList as $chat): 
                    $lastMessage = $chat['last_message'] ?: 'No messages yet';
                    if (strlen($lastMessage) > 60) $lastMessage = substr($lastMessage, 0, 60) . '...';
                    $statusColor = $chat['request_status'] === 'approved' ? 'var(--success)' : 
                                   ($chat['request_status'] === 'rejected' ? 'var(--danger)' : 'var(--warning)');
                ?>
                <a href="<?php echo $basePath; ?>/Tenant/chat.php?id=<?php echo $chat['request_id']; ?>" style="display: flex; gap: 1rem; padding: 1rem; border: 1px solid #E2E8F0; border-radius: var(--radius-sm); text-decoration: none; transition: all 0.2s;" onmouseover="this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'" onmouseout="this.style.boxShadow='none'">
                    <img src="<?php echo htmlspecialchars($chat['office_image'] ?: 'https://via.placeholder.com/80'); ?>" style="width: 80px; height: 60px; object-fit: cover; border-radius: var(--radius-sm);">
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                            <h4 style="margin: 0; font-size: 1rem;"><?php echo htmlspecialchars($chat['office_title'] ?: 'Office Tour'); ?></h4>
                            <?php if ($chat['unread_count'] > 0): ?>
                                <span style="background: var(--primary); color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem;"><?php echo $chat['unread_count']; ?> new</span>
                            <?php endif; ?>
                        </div>
                        <p style="margin: 0 0 0.5rem; color: var(--gray); font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($lastMessage); ?></p>
                        <span style="display: inline-block; padding: 2px 8px; background: <?php echo $statusColor; ?>20; color: <?php echo $statusColor; ?>; border-radius: 12px; font-size: 0.75rem; font-weight: 600;"><?php echo $chat['request_status']; ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php if ($tourChatsCount > 3): ?>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="<?php echo $basePath; ?>/Tenant/chat.php" class="btn btn-primary">
                        <i class="fas fa-comments"></i> View All <?php echo $tourChatsCount; ?> Conversations
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div style="padding: 3rem; text-align: center; color: var(--gray);">
            <i class="fas fa-comments" style="font-size: 3rem; margin-bottom: 1rem; display: block; color: var(--gray-light);"></i>
            <h4>No Conversations Yet</h4>
            <p style="margin-top: 0.5rem;">Request a tour to start chatting with admin about scheduling.</p>
            <a href="<?php echo $basePath; ?>/listings.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Offices</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>