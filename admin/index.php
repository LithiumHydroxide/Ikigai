<?php
$pageTitle = "Dashboard";
require_once __DIR__ . '/../config/database.php';
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}
include 'includes/header.php';

$totalOffices = $pdo->query("SELECT COUNT(*) FROM offices")->fetchColumn();
$availableOffices = $pdo->query("SELECT COUNT(*) FROM offices WHERE status = 'available'")->fetchColumn();
$pendingRequests = $pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'pending'")->fetchColumn();
$totalTenants = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'tenant'")->fetchColumn();

// Payment Stats
$totalRevenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'paid'")->fetchColumn();
$totalRevenue = $totalRevenue ? $totalRevenue : 0;

$pendingPayments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Offices</h3>
            <p><?php echo $totalOffices; ?></p>
        </div>
        <div class="stat-icon bg-blue-light"><i class="fas fa-building"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Available</h3>
            <p><?php echo $availableOffices; ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-check-circle"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Revenue</h3>
            <p>KSh <?php echo number_format($totalRevenue, 2); ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-dollar-sign"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Payments</h3>
            <p><?php echo $pendingPayments; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Requests</h3>
            <p><?php echo $pendingRequests; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Tenants</h3>
            <p><?php echo $totalTenants; ?></p>
        </div>
        <div class="stat-icon bg-blue-light"><i class="fas fa-users"></i></div>
    </div>
</div>

<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center;">
        <h3 style="font-size: 1.1rem;">Recent Tour Requests</h3>
        <a href="<?php echo $basePath; ?>/admin/requests.php" class="btn btn-primary btn-sm">View All</a>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Office</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt = $pdo->query("SELECT r.*, u.name, o.title FROM requests r JOIN users u ON r.user_id = u.id JOIN offices o ON r.office_id = o.id WHERE r.type = 'tour' ORDER BY r.created_at DESC LIMIT 5");
            $requests = $stmt->fetchAll();
            foreach ($requests as $req):
            ?>
            <tr>
                <td><?php echo htmlspecialchars($req['name']); ?></td>
                <td><?php echo htmlspecialchars($req['title']); ?></td>
                <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                <td><span class="status-badge status-pending"><?php echo $req['status']; ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>