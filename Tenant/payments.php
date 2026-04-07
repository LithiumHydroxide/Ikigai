<?php
$pageTitle = "Payment History";
require_once __DIR__ . '/../config/database.php';

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php';

$userId = $_SESSION['user_id'];

if (isset($_POST['make_payment'])) {
    $payment_id = $_POST['payment_id'];
    $transaction_ref = 'TXN-' . strtoupper(uniqid() . rand(1000, 9999));
    
    $stmt = $pdo->prepare("UPDATE payments SET status = 'paid', transaction_ref = ? WHERE id = ?");
    $stmt->execute([$transaction_ref, $payment_id]);
    
    $_SESSION['success'] = "Payment successful! Transaction Ref: {$transaction_ref}";
    header("Location: {$basePath}/Tenant/payments.php");
    exit;
}

$payments = $pdo->prepare("
    SELECT p.*, o.title as office_title 
    FROM payments p 
    JOIN leases l ON p.lease_id = l.id 
    JOIN offices o ON l.office_id = o.id 
    WHERE l.user_id = ? 
    ORDER BY p.payment_date DESC
");
$payments->execute([$userId]);
$paymentList = $payments->fetchAll();

$pendingCount = $pdo->prepare("
    SELECT COUNT(*) FROM payments p 
    JOIN leases l ON p.lease_id = l.id 
    WHERE l.user_id = ? AND p.status = 'pending'
");
$pendingCount->execute([$userId]);
$pendingTotal = $pendingCount->fetchColumn();
?>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Payments</h3>
            <p><?php echo $pendingTotal; ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
</div>

<div class="table-container animate-in">
    <div style="padding: 1.5rem; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 1.1rem;">Payment History</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Transaction Ref</th>
                <th>Office</th>
                <th>Amount</th>
                <th>Payment Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($paymentList) > 0): ?>
                <?php foreach ($paymentList as $payment): ?>
                <tr>
                    <td style="font-family: monospace; font-size: 0.85rem;">
                        <?php echo $payment['transaction_ref'] ? htmlspecialchars($payment['transaction_ref']) : '—'; ?>
                    </td>
                    <td><?php echo htmlspecialchars($payment['office_title']); ?></td>
                    <td style="font-weight: 600; color: var(--primary);">KSh <?php echo number_format($payment['amount'], 2); ?></td>
                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $payment['status']; ?>">
                            <?php echo $payment['status']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($payment['status'] === 'pending'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                <button type="submit" name="make_payment" class="btn btn-primary btn-sm">
                                    <i class="fas fa-paypal"></i> Pay Now
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="color: var(--gray); font-size: 0.85rem;">Completed</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No payment records found. Admin will generate payment records for your lease.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>