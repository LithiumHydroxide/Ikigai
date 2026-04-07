<?php 
$pageTitle = "Maintenance Requests";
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
    header("Location: {$basePath}/admin/maintenance.php");
    exit;
}

// Fetch maintenance requests
$maintenance = $pdo->query("
    SELECT r.*, u.name as tenant_name, u.email as tenant_email, o.title as office_title 
    FROM requests r 
    JOIN users u ON r.user_id = u.id 
    LEFT JOIN offices o ON r.office_id = o.id 
    WHERE r.type = 'maintenance' 
    ORDER BY 
        CASE r.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2 
            WHEN 'completed' THEN 3 
            WHEN 'rejected' THEN 4 
        END,
        r.created_at DESC
")->fetchAll();

// Count stats
$pendingMaintenance = $pdo->query("SELECT COUNT(*) FROM requests WHERE type = 'maintenance' AND status = 'pending'")->fetchColumn();
$completedMaintenance = $pdo->query("SELECT COUNT(*) FROM requests WHERE type = 'maintenance' AND status = 'completed'")->fetchColumn();
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Maintenance</h3>
            <p><?php echo $pendingMaintenance; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-tools"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Completed</h3>
            <p><?php echo $completedMaintenance; ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-check-circle"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Requests</h3>
            <p><?php echo count($maintenance); ?></p>
        </div>
        <div class="stat-icon bg-blue-light"><i class="fas fa-clipboard-list"></i></div>
    </div>
</div>

<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">All Maintenance Requests</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Office</th>
                <th>Issue</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($maintenance) > 0): ?>
                <?php foreach ($maintenance as $req): ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($req['tenant_name']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($req['tenant_email']); ?></div>
                    </td>
                    <td><?php echo $req['office_title'] ? htmlspecialchars($req['office_title']) : 'General'; ?></td>
                    <td style="max-width: 250px;"><?php echo htmlspecialchars($req['message']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $req['status']; ?>">
                            <?php echo $req['status']; ?>
                        </span>
                    </td>
                    <td>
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
                        <?php elseif ($req['status'] === 'approved'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" name="update_status" class="btn btn-primary btn-sm" style="background: var(--secondary);">Mark Complete</button>
                            </form>
                        <?php else: ?>
                            <span style="color: var(--gray); font-size: 0.85rem;">Closed</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No maintenance requests found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>