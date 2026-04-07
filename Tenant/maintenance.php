<?php
$pageTitle = "Maintenance Requests";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Tenant folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$userId = $_SESSION['user_id'];

// Handle New Maintenance Request
if (isset($_POST['submit_maintenance'])) {
    $office_id = $_POST['office_id'] ?: NULL;
    $message = $_POST['message'];
    
    $stmt = $pdo->prepare("INSERT INTO requests (user_id, office_id, type, message, status) VALUES (?, ?, 'maintenance', ?, 'pending')");
    $stmt->execute([$userId, $office_id, $message]);
    
    $_SESSION['success'] = "Maintenance request submitted successfully!";
    header("Location: {$basePath}/Tenant/maintenance.php");
    exit;
}

// Get tenant's maintenance requests
$requests = $pdo->prepare("
    SELECT r.*, o.title as office_title 
    FROM requests r 
    LEFT JOIN offices o ON r.office_id = o.id 
    WHERE r.user_id = ? AND r.type = 'maintenance' 
    ORDER BY r.created_at DESC
");
$requests->execute([$userId]);
$requestList = $requests->fetchAll();

// Get tenant's active leases for office selection
$leases = $pdo->prepare("
    SELECT l.id, o.title, o.id as office_id 
    FROM leases l 
    JOIN offices o ON l.office_id = o.id 
    WHERE l.user_id = ? AND l.status = 'active'
");
$leases->execute([$userId]);
$leaseList = $leases->fetchAll();

// Count stats
$pendingRequests = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE user_id = ? AND type = 'maintenance' AND status = 'pending'");
$pendingRequests->execute([$userId]);
$pendingCount = $pendingRequests->fetchColumn();
?>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Requests</h3>
            <p><?php echo $pendingCount; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; margin-bottom: 2rem;">
    <!-- Submit Request Form -->
    <div class="table-container animate-in">
        <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 1.1rem;">Submit Request</h3>
        </div>
        <form method="POST" style="padding: 1.5rem;">
            <label style="font-weight: 600; font-size: 0.9rem;">Office (Optional)</label>
            <select name="office_id">
                <option value="">-- General / All Offices --</option>
                <?php foreach ($leaseList as $lease): ?>
                    <option value="<?php echo $lease['office_id']; ?>"><?php echo htmlspecialchars($lease['title']); ?></option>
                <?php endforeach; ?>
            </select>
            
            <label style="font-weight: 600; font-size: 0.9rem;">Describe the Issue</label>
            <textarea name="message" rows="5" placeholder="Please describe the maintenance issue in detail..." required></textarea>
            
            <button type="submit" name="submit_maintenance" class="btn btn-primary" style="width: 100%;">Submit Request</button>
        </form>
    </div>

    <!-- Request History -->
    <div class="table-container animate-in">
        <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 1.1rem;">Request History</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Office</th>
                    <th>Issue</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($requestList) > 0): ?>
                    <?php foreach ($requestList as $req): ?>
                    <tr>
                        <td><?php echo $req['office_title'] ? htmlspecialchars($req['office_title']) : 'General'; ?></td>
                        <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($req['message']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $req['status']; ?>">
                                <?php echo $req['status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 2rem; color: var(--gray);">
                            No maintenance requests found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>