<?php
$pageTitle = "Tour Requests";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Admin folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

// Handle Status Update
if (isset($_POST['update_status'])) {
    $req_id = $_POST['req_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE requests SET status = ? WHERE id = ?");
    $stmt->execute([$status, $req_id]);
    header("Location: {$basePath}/admin/requests.php");
    exit;
}

// Fetch ONLY tour requests (Fixed: added WHERE r.type = 'tour')
$requests = $pdo->query("
    SELECT r.*, u.name, u.email, o.title 
    FROM requests r 
    JOIN users u ON r.user_id = u.id 
    LEFT JOIN offices o ON r.office_id = o.id 
    WHERE r.type = 'tour' 
    ORDER BY r.created_at DESC
")->fetchAll();

// Count tour request stats
$pendingTours = $pdo->query("SELECT COUNT(*) FROM requests WHERE type = 'tour' AND status = 'pending'")->fetchColumn();
$approvedTours = $pdo->query("SELECT COUNT(*) FROM requests WHERE type = 'tour' AND status = 'approved'")->fetchColumn();
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Tours</h3>
            <p><?php echo $pendingTours; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Approved Tours</h3>
            <p><?php echo $approvedTours; ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-check-circle"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Tour Requests</h3>
            <p><?php echo count($requests); ?></p>
        </div>
        <div class="stat-icon bg-blue-light"><i class="fas fa-calendar-check"></i></div>
    </div>
</div>

<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">All Tour Requests</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Office</th>
                <th>Message</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($requests) > 0): ?>
                <?php foreach ($requests as $req): ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($req['name']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($req['email']); ?></div>
                    </td>
                    <td><?php echo $req['title'] ? htmlspecialchars($req['title']) : 'General Inquiry'; ?></td>
                    <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($req['message']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $req['status']; ?>">
                            <?php echo $req['status']; ?>
                        </span>
                    </td>
                    <td>
                        <a href="chat.php?id=<?php echo $req['id']; ?>" class="btn btn-secondary btn-sm" style="margin-right: 0.5rem;">
                            <i class="fas fa-comments"></i> Chat
                        </a>
                        <?php if ($req['status'] === 'pending'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" name="update_status" class="btn btn-primary btn-sm">Approve</button>
                            </form>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" name="update_status" class="btn btn-danger btn-sm">Reject</button>
                            </form>
                        <?php else: ?>
                            <span style="color: var(--gray); font-size: 0.9rem;">Completed</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No tour requests found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>