<?php
require_once __DIR__ . '/config/database.php';

// Calculate basePath for root-level files
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM offices WHERE id = ?");
$stmt->execute([$id]);
$office = $stmt->fetch();

if (!$office) {
    echo "<div class='container' style='padding: 100px 0; text-align: center;'><h1>Office Not Found</h1><a href='{$basePath}/listings.php' class='btn btn-primary'>Back to Listings</a></div>";
    include 'includes/footer.php';
    exit;
}

$today = date('Y-m-d');

// Check if logged in tenant already has active lease on this office
$hasActiveLease = false;
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'tenant') {
    $leaseCheck = $pdo->prepare("SELECT id FROM leases WHERE user_id = ? AND office_id = ? AND status = 'active'");
    $leaseCheck->execute([$_SESSION['user_id'], $office['id']]);
    $hasActiveLease = $leaseCheck->fetch();
}
?>

<div class="container office-detail-container">
    <div class="detail-content animate-in">
        <img src="<?php echo htmlspecialchars($office['image_url']); ?>" 
             alt="<?php echo htmlspecialchars($office['title']); ?>" 
             class="detail-image"
             onerror="this.src='https://via.placeholder.com/800x600?text=Image+Not+Found'">
        
        <div style="margin-top: 2rem;">
            <h1><?php echo htmlspecialchars($office['title']); ?></h1>
            <div class="card-location" style="font-size: 1.1rem;">📍 <?php echo htmlspecialchars($office['location']); ?></div>
            
            <div class="detail-features">
                <div class="feature-item">💰 KSh <?php echo number_format($office['price_monthly']); ?> / month</div>
                <div class="feature-item">📐 <?php echo $office['sq_ft']; ?> Sq Ft</div>
                <div class="feature-item">👥 Capacity: <?php echo $office['capacity']; ?> People</div>
                <div class="feature-item">🏷️ Status: <?php echo ucfirst($office['status']); ?></div>
            </div>

            <h3 style="margin: 2rem 0 1rem 0;">Description</h3>
            <p style="color: var(--gray); line-height: 1.8;"><?php echo nl2br(htmlspecialchars($office['description'])); ?></p>
        </div>
    </div>

    <div class="animate-in">
        <div class="booking-sidebar">
            <h3 style="margin-bottom: 1.5rem;">Request a Tour</h3>
            <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1.5rem;">Interested in this space? Schedule a visit with our team.</p>
            
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div style="background: #FEF3C7; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1rem; text-align: center;">
                    <p style="color: #92400E; font-size: 0.9rem; margin-bottom: 0.5rem;">🔐 Login required to request a tour</p>
                    <a href="<?php echo $basePath; ?>/Tenant/login.php" class="btn btn-primary btn-sm">Login</a>
                    <a href="<?php echo $basePath; ?>/register.php" class="btn btn-sm" style="background: #E2E8F0; margin-left: 5px;">Register</a>
                </div>
            <?php elseif ($hasActiveLease): ?>
                <div style="background: #D1FAE5; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1rem; text-align: center;">
                    <p style="color: #065F46; font-size: 0.9rem;">✅ You are currently leasing this office</p>
                </div>
            <?php else: ?>
                <form action="<?php echo $basePath; ?>/process-tour.php" method="POST" onsubmit="return validateTourDate()">
                    <input type="hidden" name="office_id" value="<?php echo $office['id']; ?>">
                    <input type="hidden" name="office_title" value="<?php echo htmlspecialchars($office['title']); ?>">
                    
                    <label style="font-size: 0.9rem; font-weight: 600; margin-bottom: 5px; display: block;">Preferred Date</label>
                    <input type="date" name="date" required min="<?php echo $today; ?>" id="tourDate">
                    <small style="color: var(--gray); font-size: 0.8rem;">* Tours cannot be scheduled for past dates</small>
                    
                    <label style="font-size: 0.9rem; font-weight: 600; margin-bottom: 5px; display: block;">Message (Optional)</label>
                    <textarea name="message" rows="3" placeholder="Any specific requirements?"></textarea>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Tour Request</button>
                </form>
                
                <?php if ($office['status'] === 'available'): ?>
                    <hr style="margin: 1.5rem 0; border: none; border-top: 1px solid #E2E8F0;">
                    <h4 style="margin-bottom: 1rem; font-size: 1rem;">Ready to Lease?</h4>
                    <a href="<?php echo $basePath; ?>/Tenant/commit-lease.php?office_id=<?php echo $office['id']; ?>" class="btn btn-primary" style="width: 100%; background: var(--secondary);">
                        <i class="fas fa-file-contract"></i> Commit to Lease
                    </a>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'tenant'): ?>
                <a href="<?php echo $basePath; ?>/Tenant/maintenance.php" class="btn btn-primary" style="width: 100%; margin-top: 1rem; background: var(--secondary);">
                    <i class="fas fa-tools"></i> Request Maintenance
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function validateTourDate() {
    const selectedDate = document.getElementById('tourDate').value;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    const tourDate = new Date(selectedDate);
    
    if (tourDate < today) {
        alert('Cannot schedule a tour for a past date. Please select a future date.');
        return false;
    }
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.getElementById('tourDate');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.setAttribute('min', today);
    }
});
</script>

<?php include 'includes/footer.php'; ?>