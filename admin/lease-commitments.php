<?php 
$pageTitle = "Lease Commitments";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Admin folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php'; 

// Handle Approval/Rejection
if (isset($_POST['update_status'])) {
    $lease_id = $_POST['lease_id'];
    $status = $_POST['status'];
    
    // Get lease details WITH office information to get monthly price
    $leaseStmt = $pdo->prepare("
        SELECT l.*, o.price_monthly 
        FROM leases l 
        JOIN offices o ON l.office_id = o.id 
        WHERE l.id = ?
    ");
    $leaseStmt->execute([$lease_id]);
    $lease = $leaseStmt->fetch();
    
    if ($lease) {
        if ($status === 'approved') {
            // Update lease to active
            $pdo->prepare("UPDATE leases SET status = 'active' WHERE id = ?")->execute([$lease_id]);
            
            // Update office status to rented
            $pdo->prepare("UPDATE offices SET status = 'rented' WHERE id = ?")->execute([$lease['office_id']]);
            
            // Generate first month invoice with correct amount (monthly rent)
            $transaction_ref = 'INV-' . strtoupper(uniqid());
            $pdo->prepare("INSERT INTO payments (lease_id, amount, payment_date, status, transaction_ref) VALUES (?, ?, ?, 'pending', ?)")
                ->execute([$lease_id, $lease['price_monthly'], $lease['start_date'], $transaction_ref]);
            
            $_SESSION['success'] = "Lease approved! Invoice generated for tenant.";
        } elseif ($status === 'rejected') {
            $pdo->prepare("UPDATE leases SET status = 'rejected' WHERE id = ?")->execute([$lease_id]);
            $_SESSION['success'] = "Lease commitment rejected.";
        }
        
        header("Location: {$basePath}/admin/lease-commitments.php");
        exit;
    }
}

// Fetch pending lease commitments
$commitments = $pdo->query("
    SELECT l.*, u.name as tenant_name, u.email as tenant_email, u.phone as tenant_phone, u.company as tenant_company,
           o.title as office_title, o.location, o.price_monthly
    FROM leases l
    JOIN users u ON l.user_id = u.id
    JOIN offices o ON l.office_id = o.id
    WHERE l.status = 'pending' ORDER BY l.id DESC
")->fetchAll();

// Count stats
$pendingCommitments = $pdo->query("SELECT COUNT(*) FROM leases WHERE status = 'pending'")->fetchColumn();
$activeLeases = $pdo->query("SELECT COUNT(*) FROM leases WHERE status = 'active'")->fetchColumn();
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Commitments</h3>
            <p><?php echo $pendingCommitments; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-file-contract"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Active Leases</h3>
            <p><?php echo $activeLeases; ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-check-circle"></i></div>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">Pending Lease Commitments</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Office</th>
                <th>Monthly Rent</th>
                <th>Lease Period</th>
                <th>Submitted</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($commitments) > 0): ?>
                <?php foreach ($commitments as $commitment): ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($commitment['tenant_name']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($commitment['tenant_email']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($commitment['tenant_phone'] ?? 'No phone'); ?></div>
                        <?php if (!empty($commitment['tenant_company'])): ?>
                        <div style="font-size: 0.85rem; color: var(--gray);"><i class="fas fa-building"></i> <?php echo htmlspecialchars($commitment['tenant_company']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($commitment['office_title']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($commitment['location']); ?></div>
                    </td>
                    <td style="font-weight: 600; color: var(--primary);">KSh <?php echo number_format($commitment['price_monthly'], 2); ?></td>
                    <td>
                        <div style="font-size: 0.85rem;"><?php echo date('M d, Y', strtotime($commitment['start_date'])); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);">to <?php echo date('M d, Y', strtotime($commitment['end_date'])); ?></div>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($commitment['created_at'])); ?></td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="lease_id" value="<?php echo $commitment['id']; ?>">
                            <input type="hidden" name="status" value="approved">
                            <button type="submit" name="update_status" class="btn btn-primary btn-sm" style="background: var(--secondary);">Approve & Invoice</button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="lease_id" value="<?php echo $commitment['id']; ?>">
                            <input type="hidden" name="status" value="rejected">
                            <button type="submit" name="update_status" class="btn btn-danger btn-sm" onclick="return confirm('Reject this lease commitment?')">Reject</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No pending lease commitments.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>