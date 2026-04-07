<?php
$pageTitle = "Lease Commitments";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Tenant folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$userId = $_SESSION['user_id'];

// Get all lease commitments for this tenant (Fixed: changed ORDER BY l.created_at to l.id)
$commitments = $pdo->prepare("
    SELECT l.*, o.title as office_title, o.location, o.price_monthly, o.image_url 
    FROM leases l 
    JOIN offices o ON l.office_id = o.id 
    WHERE l.user_id = ? 
    ORDER BY l.id DESC
");
$commitments->execute([$userId]);
$commitmentList = $commitments->fetchAll();
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Commitments</h3>
            <p><?php echo count(array_filter($commitmentList, fn($c) => $c['status'] === 'pending')); ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Active Leases</h3>
            <p><?php echo count(array_filter($commitmentList, fn($c) => $c['status'] === 'active')); ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-check-circle"></i></div>
    </div>
</div>

<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">My Lease Commitments</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Office</th>
                <th>Monthly Rent</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($commitmentList) > 0): ?>
                <?php foreach ($commitmentList as $commitment): ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($commitment['office_title']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($commitment['location']); ?></div>
                    </td>
                    <td style="font-weight: 600; color: var(--primary);">KSh <?php echo number_format($commitment['price_monthly'], 2); ?></td>
                    <td><?php echo date('M d, Y', strtotime($commitment['start_date'])); ?></td>
                    <td><?php echo date('M d, Y', strtotime($commitment['end_date'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $commitment['status']; ?>">
                            <?php echo $commitment['status']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($commitment['status'] === 'pending'): ?>
                            <span style="color: var(--gray); font-size: 0.85rem;">Awaiting Admin Approval</span>
                        <?php elseif ($commitment['status'] === 'active'): ?>
                            <a href="<?php echo $basePath; ?>/Tenant/payments.php" class="btn btn-primary btn-sm">View Invoices</a>
                        <?php else: ?>
                            <span style="color: var(--gray); font-size: 0.85rem;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No lease commitments found. <a href="<?php echo $basePath; ?>/listings.php" style="color: var(--primary);">Browse available offices</a>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>