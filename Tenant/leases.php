<?php
$pageTitle = "My Leases";
require_once __DIR__ . '/../config/database.php';

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$userId = $_SESSION['user_id'];

$leases = $pdo->prepare("
    SELECT l.*, o.title, o.location, o.price_monthly, o.image_url 
    FROM leases l 
    JOIN offices o ON l.office_id = o.id 
    WHERE l.user_id = ? 
    ORDER BY l.id DESC
");
$leases->execute([$userId]);
$leaseList = $leases->fetchAll();
?>

<div class="table-container animate-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Office</th>
                <th>Location</th>
                <th>Monthly Rent</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($leaseList) > 0): ?>
                <?php foreach ($leaseList as $lease): ?>
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <img src="<?php echo htmlspecialchars($lease['image_url']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($lease['title']); ?></span>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($lease['location']); ?></td>
                    <td style="font-weight: 600; color: var(--primary);">KSh <?php echo number_format($lease['price_monthly'], 2); ?></td>
                    <td><?php echo date('M d, Y', strtotime($lease['start_date'])); ?></td>
                    <td><?php echo date('M d, Y', strtotime($lease['end_date'])); ?></td>
                    <td><span class="status-badge status-<?php echo $lease['status']; ?>"><?php echo $lease['status']; ?></span></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No lease records found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>