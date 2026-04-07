<?php 
$pageTitle = "Reports & Analytics";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Admin folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php'; 

// Revenue by Month (Last 6 months)
$revenueByMonth = $pdo->query("
    SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as total 
    FROM payments 
    WHERE status = 'paid' 
    GROUP BY month 
    ORDER BY month DESC 
    LIMIT 6
")->fetchAll();

// Office Occupancy Rate
$totalOffices = $pdo->query("SELECT COUNT(*) FROM offices")->fetchColumn();
$rentedOffices = $pdo->query("SELECT COUNT(*) FROM offices WHERE status = 'rented'")->fetchColumn();
$occupancyRate = $totalOffices > 0 ? round(($rentedOffices / $totalOffices) * 100, 1) : 0;

// Tour Request Conversion
$totalTours = $pdo->query("SELECT COUNT(*) FROM requests WHERE type = 'tour'")->fetchColumn();
$approvedTours = $pdo->query("SELECT COUNT(*) FROM requests WHERE type = 'tour' AND status = 'approved'")->fetchColumn();
$conversionRate = $totalTours > 0 ? round(($approvedTours / $totalTours) * 100, 1) : 0;

// Tenant Growth (Last 6 months)
$tenantGrowth = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total 
    FROM users 
    WHERE role = 'tenant' 
    GROUP BY month 
    ORDER BY month DESC 
    LIMIT 6
")->fetchAll();

// Recent Activity
$recentActivity = $pdo->query("
    (SELECT 'payment' as type, transaction_ref as title, payment_date as date, status FROM payments ORDER BY payment_date DESC LIMIT 5)
    UNION
    (SELECT 'tour' as type, CONCAT('Tour: ', o.title) as title, r.created_at as date, r.status FROM requests r JOIN offices o ON r.office_id = o.id WHERE r.type = 'tour' ORDER BY r.created_at DESC LIMIT 5)
    ORDER BY date DESC LIMIT 10
")->fetchAll();
?>

<div class="stats-grid animate-in">
   <div class="stat-card">
    <div class="stat-info">
        <h3>Occupancy Rate</h3>
        <p><?php echo $occupancyRate; ?>%</p>
    </div>
    <div class="stat-icon bg-blue-light"><i class="fas fa-chart-pie"></i></div>
</div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Tour Conversion</h3>
            <p><?php echo $conversionRate; ?>%</p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-percentage"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Offices</h3>
            <p><?php echo $totalOffices; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-building"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Rented Offices</h3>
            <p><?php echo $rentedOffices; ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-check-circle"></i></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
    <!-- Revenue Chart Placeholder -->
    <div class="table-container animate-in">
        <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 1.1rem;">Revenue Trend (Last 6 Months)</h3>
        </div>
        <div style="padding: 1.5rem;">
            <div style="display: flex; align-items: flex-end; gap: 10px; height: 200px;">
                <?php 
                $maxRevenue = max(array_column($revenueByMonth, 'total')) ?: 1;
                foreach (array_reverse($revenueByMonth) as $month): 
                    $height = ($month['total'] / $maxRevenue) * 150;
                ?>
                <div style="flex: 1; display: flex; flex-direction: column; align-items: center;">
                    <div style="width: 40px; height: <?php echo $height; ?>px; background: var(--primary); border-radius: 4px 4px 0 0; transition: height 0.3s;"></div>
                    <span style="font-size: 0.75rem; color: var(--gray); margin-top: 5px;"><?php echo date('M', strtotime($month['month'] . '-01')); ?></span>
                    <span style="font-size: 0.7rem; color: var(--gray);">KSh <?php echo number_format($month['total'] ?? 0, 0); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="table-container animate-in">
        <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 1.1rem;">Recent Activity</h3>
        </div>
        <div style="padding: 1.5rem;">
            <ul style="list-style: none;">
                <?php foreach ($recentActivity as $activity): ?>
                <li style="padding: 10px 0; border-bottom: 1px solid #F1F5F9; font-size: 0.9rem;">
                    <span style="color: var(--primary); font-weight: 600;">
                        <?php echo ucfirst($activity['type']); ?>
                    </span>
                    <span style="color: var(--dark);"> - <?php echo htmlspecialchars($activity['title']); ?></span>
                    <div style="color: var(--gray); font-size: 0.8rem;"><?php echo date('M d, Y', strtotime($activity['date'])); ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">Tenant Growth (Last 6 Months)</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Month</th>
                <th>New Tenants</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_reverse($tenantGrowth) as $growth): ?>
            <tr>
                <td><?php echo date('F Y', strtotime($growth['month'] . '-01')); ?></td>
                <td style="font-weight: 600;">+<?php echo $growth['total']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>