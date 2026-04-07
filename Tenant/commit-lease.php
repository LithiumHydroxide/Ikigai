<?php
$pageTitle = "Commit to Lease";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Tenant folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$userId = $_SESSION['user_id'];
$officeId = $_GET['office_id'] ?? 0;

// Get office details
$officeStmt = $pdo->prepare("SELECT * FROM offices WHERE id = ? AND status = 'available'");
$officeStmt->execute([$officeId]);
$office = $officeStmt->fetch();

if (!$office) {
    echo "<div style='padding: 3rem; text-align: center; color: var(--gray);'><h2>Office Not Available</h2><p>This office is either not found or already leased.</p><a href='{$basePath}/Tenant/index.php' class='btn btn-primary'>Back to Dashboard</a></div>";
    include 'includes/footer.php';
    exit;
}

// Check if user already has active lease
$leaseCheck = $pdo->prepare("SELECT id FROM leases WHERE user_id = ? AND status = 'active'");
$leaseCheck->execute([$userId]);
if ($leaseCheck->fetch()) {
    echo "<div style='padding: 3rem; text-align: center; color: var(--gray);'><h2>Already Have Active Lease</h2><p>You cannot commit to another office while you have an active lease.</p><a href='{$basePath}/Tenant/leases.php' class='btn btn-primary'>View My Leases</a></div>";
    include 'includes/footer.php';
    exit;
}

// Check if already has pending commitment
$commitCheck = $pdo->prepare("SELECT id FROM leases WHERE user_id = ? AND office_id = ? AND status = 'pending'");
$commitCheck->execute([$userId, $officeId]);
if ($commitCheck->fetch()) {
    $_SESSION['error'] = "You already have a pending lease commitment for this office.";
    header("Location: {$basePath}/Tenant/commitments.php");
    exit;
}

// Handle Commitment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $phone = $_POST['phone'] ?? '';
    $company = $_POST['company'] ?? '';

    // Update user phone and company if provided
    if ($phone || $company) {
        $pdo->prepare("UPDATE users SET phone = ?, company = ? WHERE id = ?")->execute([$phone, $company, $userId]);
    }

    // Create pending lease commitment
    $stmt = $pdo->prepare("INSERT INTO leases (user_id, office_id, start_date, end_date, status) VALUES (?, ?, ?, ?, 'pending')");

    if ($stmt->execute([$userId, $officeId, $start_date, $end_date])) {
        $_SESSION['success'] = "Lease commitment submitted! Admin will review and send invoice upon approval.";
        header("Location: {$basePath}/Tenant/commitments.php");
        exit;
    } else {
        $_SESSION['error'] = "Something went wrong. Please try again.";
    }
}

$today = date('Y-m-d');
$defaultEnd = date('Y-m-d', strtotime('+1 year'));
?>

<?php if (isset($_SESSION['error'])): ?>
    <div style="background: #FEE2E2; color: #991B1B; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<div class="animate-in" style="max-width: 600px; margin: 0 auto;">
    <div class="table-container">
        <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 1.1rem;">Commit to Lease</h3>
        </div>
        <div style="padding: 1.5rem;">
            <div style="background: #F8FAFC; padding: 1.5rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                <h4 style="margin-bottom: 1rem;"><?php echo htmlspecialchars($office['title']); ?></h4>
                <p style="color: var(--gray); margin-bottom: 0.5rem;">📍 <?php echo htmlspecialchars($office['location']); ?></p>
                <p style="font-size: 1.5rem; font-weight: 700; color: var(--primary);">KSh <?php echo number_format($office['price_monthly']); ?> <span style="font-size: 0.9rem; font-weight: 400; color: var(--gray);">/month</span></p>
            </div>
            
            <form method="POST">
                <label style="font-weight: 600; font-size: 0.9rem;">Company Name (Optional)</label>
                <input type="text" name="company" placeholder="Your Company Name" value="<?php echo htmlspecialchars($_SESSION['company'] ?? ''); ?>">

                <label style="font-weight: 600; font-size: 0.9rem;">Phone Number</label>
                <input type="text" name="phone" placeholder="+254 700 000 000" value="<?php echo htmlspecialchars($_SESSION['phone'] ?? ''); ?>">
                
                <label style="font-weight: 600; font-size: 0.9rem;">Lease Start Date</label>
                <input type="date" name="start_date" required min="<?php echo $today; ?>" value="<?php echo $today; ?>">
                
                <label style="font-weight: 600; font-size: 0.9rem;">Lease End Date</label>
                <input type="date" name="end_date" required min="<?php echo $today; ?>" value="<?php echo $defaultEnd; ?>">
                
                <div style="background: #FEF3C7; padding: 1rem; border-radius: var(--radius-sm); margin: 1.5rem 0; font-size: 0.9rem;">
                    <p style="color: #92400E;"><strong>⚠️ Important:</strong> By committing, you agree to the lease terms. Admin will review and send an invoice. Payment must be completed to activate the lease.</p>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1; background: var(--secondary);">Submit Commitment</button>
                    <a href="<?php echo $basePath; ?>/office.php?id=<?php echo $officeId; ?>" class="btn" style="flex: 1; background: #E2E8F0;">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>