<?php
$pageTitle = "Terminate Lease";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Tenant folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$userId = $_SESSION['user_id'];

// Get active lease for this tenant
$lease = $pdo->prepare("
    SELECT l.*, o.title as office_title, o.location, o.price_monthly
    FROM leases l 
    JOIN offices o ON l.office_id = o.id 
    WHERE l.user_id = ? AND l.status = 'active'
    LIMIT 1
");
$lease->execute([$userId]);
$activeLease = $lease->fetch();

if (!$activeLease) {
    echo "<div class='animate-in' style='max-width: 600px; margin: 0 auto;'><div class='table-container'><div style='padding: 3rem; text-align: center; color: var(--gray);'><i class='fas fa-file-contract' style='font-size: 4rem; margin-bottom: 1rem; color: var(--primary);'></i><h2>No Active Lease</h2><p>You don't have an active lease to terminate.</p><a href='{$basePath}/listings.php' class='btn btn-primary' style='margin-top: 1rem;'>Browse Offices</a></div></div></div>";
    include 'includes/footer.php';
    exit;
}

// Check if termination already requested
$terminationCheck = $pdo->prepare("SELECT id FROM lease_terminations WHERE lease_id = ? AND status = 'pending'");
$terminationCheck->execute([$activeLease['id']]);
$alreadyRequested = $terminationCheck->fetch();

// Handle Termination Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_termination'])) {
    if ($alreadyRequested) {
        $_SESSION['error'] = "You already have a pending termination request.";
        header("Location: {$basePath}/Tenant/terminate-lease.php");
        exit;
    }
    
    $reason = $_POST['reason'];
    $move_out_date = $_POST['move_out_date'];
    
    // Validate move-out date (must be at least 30 days from now or end of month)
    $today = date('Y-m-d');
    $minDate = date('Y-m-d', strtotime('+30 days'));
    
    if ($move_out_date < $minDate) {
        $_SESSION['error'] = "Move-out date must be at least 30 days from today per lease agreement.";
        header("Location: {$basePath}/Tenant/terminate-lease.php");
        exit;
    }
    
    // Create termination request
    $stmt = $pdo->prepare("INSERT INTO lease_terminations (lease_id, requested_by, reason, status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$activeLease['id'], $userId, $reason]);
    
    // Update lease with termination flag
    $pdo->prepare("UPDATE leases SET termination_requested_at = NOW(), termination_reason = ? WHERE id = ?")
        ->execute([$reason, $activeLease['id']]);
    
    $_SESSION['success'] = "Termination request submitted. Admin will review within 5 business days.";
    header("Location: {$basePath}/Tenant/terminate-lease.php");
    exit;
}

$minMoveOutDate = date('Y-m-d', strtotime('+30 days'));
?>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div style="background: #FEE2E2; color: #991B1B; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<div class="animate-in" style="max-width: 800px; margin: 0 auto;">
    <?php if ($alreadyRequested): ?>
        <div class="table-container">
            <div style="padding: 2rem; text-align: center;">
                <i class="fas fa-clock" style="font-size: 3rem; color: var(--accent); margin-bottom: 1rem;"></i>
                <h2>Termination Request Pending</h2>
                <p style="color: var(--gray); margin-bottom: 1.5rem;">Your lease termination request is under review by our admin team.</p>
                <div style="background: #FEF3C7; padding: 1rem; border-radius: var(--radius-sm); display: inline-block;">
                    <p style="color: #92400E; margin: 0;"><i class="fas fa-info-circle"></i> You will be notified via email once approved.</p>
                </div>
                <div style="margin-top: 1.5rem;">
                    <a href="<?php echo $basePath; ?>/Tenant/leases.php" class="btn btn-primary">View My Leases</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="table-container">
            <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
                <h3 style="font-size: 1.1rem;">Request Lease Termination</h3>
            </div>
            <div style="padding: 2rem;">
                <div style="background: #FEF3C7; padding: 1.5rem; border-radius: var(--radius-sm); margin-bottom: 2rem; border-left: 4px solid var(--accent);">
                    <h4 style="margin-bottom: 1rem; color: #92400E;"><i class="fas fa-exclamation-triangle"></i> Important Information</h4>
                    <ul style="color: #92400E; line-height: 1.8; margin: 0; padding-left: 1.5rem;">
                        <li>30-day notice period is required per lease agreement</li>
                        <li>Final inspection will be scheduled before move-out</li>
                        <li>Security deposit refund processed within 14 days after move-out</li>
                        <li>Outstanding payments must be cleared before termination</li>
                        <li>Office must be returned in original condition</li>
                    </ul>
                </div>

                <div style="background: #F8FAFC; padding: 1.5rem; border-radius: var(--radius-sm); margin-bottom: 2rem;">
                    <h4 style="margin-bottom: 1rem;"><?php echo htmlspecialchars($activeLease['office_title']); ?></h4>
                    <p style="color: var(--gray); margin-bottom: 0.5rem;">📍 <?php echo htmlspecialchars($activeLease['location']); ?></p>
                    <p style="font-weight: 600; color: var(--primary);">KSh <?php echo number_format($activeLease['price_monthly']); ?> / month</p>
                    <p style="font-size: 0.9rem; color: var(--gray); margin-top: 1rem;">
                        Lease Period: <?php echo date('M d, Y', strtotime($activeLease['start_date'])); ?> - <?php echo date('M d, Y', strtotime($activeLease['end_date'])); ?>
                    </p>
                </div>

                <form method="POST">
                    <label style="font-weight: 600; font-size: 0.9rem;">Reason for Termination *</label>
                    <select name="reason" required style="margin-bottom: 15px;">
                        <option value="">-- Select Reason --</option>
                        <option value="business_closure">Business Closure</option>
                        <option value="relocation">Relocating to Another Area</option>
                        <option value="downsizing">Downsizing Operations</option>
                        <option value="financial_constraints">Financial Constraints</option>
                        <option value="dissatisfaction">Dissatisfaction with Office</option>
                        <option value="other">Other (specify in message)</option>
                    </select>

                    <label style="font-weight: 600; font-size: 0.9rem;">Intended Move-Out Date *</label>
                    <input type="date" name="move_out_date" required min="<?php echo $minMoveOutDate; ?>" value="<?php echo $minMoveOutDate; ?>">
                    <small style="color: var(--gray); font-size: 0.8rem;">* Must be at least 30 days from today</small>

                    <label style="font-weight: 600; font-size: 0.9rem;">Additional Message (Optional)</label>
                    <textarea name="message" rows="4" placeholder="Any additional information you'd like to share..."></textarea>

                    <div style="background: #FEE2E2; padding: 1rem; border-radius: var(--radius-sm); margin: 1.5rem 0;">
                        <p style="color: #991B1B; font-size: 0.9rem; margin: 0;">
                            <i class="fas fa-shield-alt"></i> 
                            This action cannot be undone once approved. Ensure all company belongings are removed before move-out date.
                        </p>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" name="request_termination" class="btn btn-primary" style="flex: 1; background: #EF4444;">
                            <i class="fas fa-exclamation-circle"></i> Submit Termination Request
                        </button>
                        <a href="<?php echo $basePath; ?>/Tenant/leases.php" class="btn" style="flex: 1; background: #E2E8F0;">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>