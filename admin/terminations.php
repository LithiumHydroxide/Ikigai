<?php 
$pageTitle = "Lease Terminations";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Admin folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

// Handle Termination Approval/Rejection
if (isset($_POST['update_status'])) {
    $termination_id = $_POST['termination_id'];
    $status = $_POST['status'];
    $admin_id = $_SESSION['user_id'];
    
    // Get termination details
    $termStmt = $pdo->prepare("SELECT * FROM lease_terminations WHERE id = ?");
    $termStmt->execute([$termination_id]);
    $termination = $termStmt->fetch();
    
    if ($termination) {
        if ($status === 'approved') {
            // Update lease to terminated
            $pdo->prepare("UPDATE leases SET status = 'terminated', terminated_at = NOW(), termination_approved_by = ? WHERE id = ?")
                ->execute([$admin_id, $termination['lease_id']]);
            
            // Update office status back to available
            $leaseInfo = $pdo->prepare("SELECT office_id FROM leases WHERE id = ?");
            $leaseInfo->execute([$termination['lease_id']]);
            $lease = $leaseInfo->fetch();
            
            if ($lease) {
                $pdo->prepare("UPDATE offices SET status = 'available' WHERE id = ?")->execute([$lease['office_id']]);
            }
            
            // Generate final invoice
            $finalInvoice = 'FINAL-INV-' . strtoupper(uniqid());
            $pdo->prepare("INSERT INTO payments (lease_id, amount, payment_date, status, transaction_ref) VALUES (?, ?, CURDATE(), 'pending', ?)")
                ->execute([$termination['lease_id'], 0, $finalInvoice]);
            
            $_SESSION['success'] = "Lease termination approved. Office marked as available.";
        } elseif ($status === 'rejected') {
            // Update lease back to active (remove termination flag)
            $pdo->prepare("UPDATE leases SET termination_requested_at = NULL, termination_reason = NULL WHERE id = ?")
                ->execute([$termination['lease_id']]);
            
            $_SESSION['success'] = "Lease termination rejected.";
        }
        
        // Update termination record
        $pdo->prepare("UPDATE lease_terminations SET status = ?, processed_at = NOW(), processed_by = ? WHERE id = ?")
            ->execute([$status, $admin_id, $termination_id]);
        
        header("Location: {$basePath}/admin/terminations.php");
        exit;
    }
}

// Fetch pending terminations
$pendingTerminations = $pdo->query("
    SELECT lt.*, l.start_date, l.end_date, o.price_monthly,
           u.name as tenant_name, u.email as tenant_email, u.phone as tenant_phone,
           o.title as office_title, o.location as office_location
    FROM lease_terminations lt
    JOIN leases l ON lt.lease_id = l.id
    JOIN users u ON lt.requested_by = u.id
    JOIN offices o ON l.office_id = o.id
    WHERE lt.status = 'pending'
    ORDER BY lt.requested_at DESC
")->fetchAll();

// Fetch processed terminations
$processedTerminations = $pdo->query("
    SELECT lt.*, l.start_date, l.end_date, l.terminated_at,
           u.name as tenant_name, o.title as office_title,
           admin.name as processed_by_name
    FROM lease_terminations lt
    JOIN leases l ON lt.lease_id = l.id
    JOIN users u ON lt.requested_by = u.id
    JOIN offices o ON l.office_id = o.id
    LEFT JOIN users admin ON lt.processed_by = admin.id
    WHERE lt.status IN ('approved', 'rejected')
    ORDER BY lt.processed_at DESC
    LIMIT 20
")->fetchAll();

$pendingCount = count($pendingTerminations);
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Terminations</h3>
            <p><?php echo $pendingCount; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Approved (This Month)</h3>
            <p><?php echo $pdo->query("SELECT COUNT(*) FROM lease_terminations WHERE status = 'approved' AND MONTH(processed_at) = MONTH(CURDATE())")->fetchColumn(); ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-check-circle"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Active Leases</h3>
            <p><?php echo $pdo->query("SELECT COUNT(*) FROM leases WHERE status = 'active'")->fetchColumn(); ?></p>
        </div>
        <div class="stat-icon bg-blue-light"><i class="fas fa-file-contract"></i></div>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<!-- Pending Terminations -->
<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">Pending Termination Requests</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Office</th>
                <th>Reason</th>
                <th>Requested Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($pendingTerminations) > 0): ?>
                <?php foreach ($pendingTerminations as $term): ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($term['tenant_name']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($term['tenant_email']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($term['tenant_phone'] ?? 'No phone'); ?></div>
                    </td>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($term['office_title']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($term['office_location']); ?></div>
                    </td>
                    <td style="max-width: 200px;">
                        <span style="font-size: 0.85rem;"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $term['reason']))); ?></span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($term['requested_at'])); ?></td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="termination_id" value="<?php echo $term['id']; ?>">
                            <input type="hidden" name="status" value="approved">
                            <button type="submit" name="update_status" class="btn btn-primary btn-sm" style="background: var(--secondary);" onclick="return confirm('Approve termination? Office will be marked as available.')">
                                <i class="fas fa-check"></i> Approve
                            </button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="termination_id" value="<?php echo $term['id']; ?>">
                            <input type="hidden" name="status" value="rejected">
                            <button type="submit" name="update_status" class="btn btn-danger btn-sm" onclick="return confirm('Reject termination? Lease will remain active.')">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </form>
                        <a href="<?php echo $basePath; ?>/admin/includes/generate-terminations-pdf.php?termination_id=<?php echo $term['id']; ?>" 
                           class="btn btn-sm" style="background: #6B7280; color: white;" target="_blank">
                            <i class="fas fa-file-pdf"></i> View Details
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No pending termination requests.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Processed Terminations -->
<div class="table-container animate-in" style="margin-top: 2rem;">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">Recent Termination History</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Office</th>
                <th>Status</th>
                <th>Processed Date</th>
                <th>Processed By</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($processedTerminations) > 0): ?>
                <?php foreach ($processedTerminations as $term): ?>
                <tr>
                    <td><?php echo htmlspecialchars($term['tenant_name']); ?></td>
                    <td><?php echo htmlspecialchars($term['office_title']); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $term['status'] === 'approved' ? 'available' : 'rented'; ?>">
                            <?php echo ucfirst($term['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $term['processed_at'] ? date('M d, Y', strtotime($term['processed_at'])) : '—'; ?></td>
                    <td><?php echo htmlspecialchars($term['processed_by_name'] ?? 'System'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No termination history.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>