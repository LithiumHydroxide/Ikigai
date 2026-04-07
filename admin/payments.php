<?php 
$pageTitle = "Payment Tracking";
require_once __DIR__ . '/../config/database.php';

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php'; 

if (isset($_POST['update_status'])) {
    $payment_id = $_POST['payment_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE id = ?");
    $stmt->execute([$status, $payment_id]);
    header("Location: {$basePath}/admin/payments.php");
    exit;
}

if (isset($_POST['generate_payment'])) {
    $lease_id = $_POST['lease_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $transaction_ref = 'TXN-' . strtoupper(uniqid());
    
    $stmt = $pdo->prepare("INSERT INTO payments (lease_id, amount, payment_date, status, transaction_ref) VALUES (?, ?, ?, 'pending', ?)");
    $stmt->execute([$lease_id, $amount, $payment_date, $transaction_ref]);
    header("Location: {$basePath}/admin/payments.php");
    exit;
}

$payments = $pdo->query("
    SELECT p.*, l.id as lease_id, u.name as tenant_name, u.email as tenant_email, o.title as office_title 
    FROM payments p 
    JOIN leases l ON p.lease_id = l.id 
    JOIN users u ON l.user_id = u.id 
    JOIN offices o ON l.office_id = o.id 
    ORDER BY p.payment_date DESC
")->fetchAll();

$activeLeases = $pdo->query("
    SELECT l.id, u.name as tenant_name, o.title as office_title, o.price_monthly 
    FROM leases l 
    JOIN users u ON l.user_id = u.id 
    JOIN offices o ON l.office_id = o.id 
    WHERE l.status = 'active'
")->fetchAll();

$totalRevenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'paid'")->fetchColumn() ?? 0;
$pendingRevenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'pending'")->fetchColumn() ?? 0;
$failedPayments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'failed'")->fetchColumn();
?>

<div class="stats-grid animate-in">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Revenue (Paid)</h3>
            <p>KSh <?php echo number_format($totalRevenue, 2); ?></p>
        </div>
        <div class="stat-icon bg-green-light"><i class="fas fa-dollar-sign"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Revenue</h3>
            <p>KSh <?php echo number_format($pendingRevenue, 2); ?></p>
        </div>
        <div class="stat-icon bg-orange-light"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Failed Payments</h3>
            <p><?php echo $failedPayments; ?></p>
        </div>
        <div class="stat-icon bg-blue-light"><i class="fas fa-exclamation-circle"></i></div>
    </div>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
    <h3>All Payment Records</h3>
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('generatePaymentModal').style.display='flex'">
        <i class="fas fa-plus"></i> Generate Payment Record
    </button>
</div>

<div class="table-container animate-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Transaction Ref</th>
                <th>Tenant</th>
                <th>Office</th>
                <th>Amount</th>
                <th>Payment Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($payments) > 0): ?>
                <?php foreach ($payments as $payment): ?>
                <tr>
                    <td style="font-family: monospace; font-size: 0.85rem;"><?php echo htmlspecialchars($payment['transaction_ref']); ?></td>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($payment['tenant_name']); ?></div>
                        <div style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($payment['tenant_email']); ?></div>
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
                                <input type="hidden" name="status" value="paid">
                                <button type="submit" name="update_status" class="btn btn-primary btn-sm">Mark Paid</button>
                            </form>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                <input type="hidden" name="status" value="failed">
                                <button type="submit" name="update_status" class="btn btn-danger btn-sm">Mark Failed</button>
                            </form>
                        <?php else: ?>
                            <span style="color: var(--gray); font-size: 0.85rem;">Locked</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No payment records found. Generate a payment record for an active lease.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="generatePaymentModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 2rem; border-radius: var(--radius-md); width: 500px; max-width: 90%; max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem;">
            <h3>Generate Payment Record</h3>
            <span onclick="document.getElementById('generatePaymentModal').style.display='none'" style="cursor: pointer; font-size: 1.5rem;">&times;</span>
        </div>
        <form method="POST">
            <label style="font-weight: 600; font-size: 0.9rem;">Select Active Lease</label>
            <select name="lease_id" required>
                <option value="">-- Select Lease --</option>
                <?php foreach ($activeLeases as $lease): ?>
                    <option value="<?php echo $lease['id']; ?>">
                        <?php echo htmlspecialchars($lease['tenant_name']); ?> - <?php echo htmlspecialchars($lease['office_title']); ?> (KSh <?php echo number_format($lease['price_monthly']); ?>/mo)
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label style="font-weight: 600; font-size: 0.9rem;">Amount (KSh)</label>
            <input type="number" name="amount" step="0.01" placeholder="e.g., 50000.00" required>
            
            <label style="font-weight: 600; font-size: 0.9rem;">Payment Date</label>
            <input type="date" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
            
            <button type="submit" name="generate_payment" class="btn btn-primary" style="width: 100%;">Create Payment Record</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>