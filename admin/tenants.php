<?php 
$pageTitle = "Tenants";
require_once __DIR__ . '/../config/database.php';

// Calculate basePath for Admin folder
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

include 'includes/header.php'; 

// Handle Add Tenant
if (isset($_POST['add_tenant'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $phone = $_POST['phone'] ?? NULL;
    
    // Check if email already exists
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->execute([$email]);
    
    if ($checkStmt->fetch()) {
        $_SESSION['error'] = "Email already registered.";
        header("Location: {$basePath}/admin/tenants.php");
        exit;
    }
    
    // Create tenant account
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'tenant')");
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone]);
    
    $newTenantId = $pdo->lastInsertId();
    
    // Optionally create a lease if office selected
    if (!empty($_POST['office_id'])) {
        $office_id = $_POST['office_id'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        
        $leaseStmt = $pdo->prepare("INSERT INTO leases (user_id, office_id, start_date, end_date, status) VALUES (?, ?, ?, ?, 'active')");
        $leaseStmt->execute([$newTenantId, $office_id, $start_date, $end_date]);
        
        // Update office status to rented
        $pdo->prepare("UPDATE offices SET status = 'rented' WHERE id = ?")->execute([$office_id]);
    }
    
    $_SESSION['success'] = "Tenant account created successfully!";
    header("Location: {$basePath}/admin/tenants.php");
    exit;
}

// Handle Delete Tenant
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'tenant'");
    $stmt->execute([$_GET['delete']]);
    header("Location: {$basePath}/admin/tenants.php");
    exit;
}

$tenants = $pdo->query("SELECT * FROM users WHERE role = 'tenant' ORDER BY created_at DESC")->fetchAll();

// Get available offices for lease assignment
$availableOffices = $pdo->query("SELECT id, title, price_monthly FROM offices WHERE status = 'available'")->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
    <h3>All Tenants</h3>
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('addTenantModal').style.display='flex'">
        <i class="fas fa-plus"></i> Add Tenant
    </button>
</div>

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

<div class="table-container animate-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Active Lease</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tenants as $tenant): ?>
            <tr>
                <td><?php echo htmlspecialchars($tenant['name']); ?></td>
                <td><?php echo htmlspecialchars($tenant['email']); ?></td>
                <td><?php echo htmlspecialchars($tenant['phone'] ?? '—'); ?></td>
                <td>
                    <?php 
                    $leaseStmt = $pdo->prepare("SELECT o.title FROM leases l JOIN offices o ON l.office_id = o.id WHERE l.user_id = ? AND l.status = 'active' LIMIT 1");
                    $leaseStmt->execute([$tenant['id']]);
                    $activeLease = $leaseStmt->fetch();
                    echo $activeLease ? htmlspecialchars($activeLease['title']) : '<span style="color: var(--gray);">None</span>';
                    ?>
                </td>
                <td><?php echo date('M d, Y', strtotime($tenant['created_at'])); ?></td>
                <td>
                    <a href="?delete=<?php echo $tenant['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure? This will delete all associated data.')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Tenant Modal -->
<div id="addTenantModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 2rem; border-radius: var(--radius-md); width: 600px; max-width: 90%; max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem;">
            <h3>Add New Tenant</h3>
            <span onclick="document.getElementById('addTenantModal').style.display='none'" style="cursor: pointer; font-size: 1.5rem;">&times;</span>
        </div>
        <form method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label style="font-weight: 600; font-size: 0.9rem;">Full Name *</label>
                    <input type="text" name="name" required placeholder="John Doe">
                </div>
                <div>
                    <label style="font-weight: 600; font-size: 0.9rem;">Email Address *</label>
                    <input type="email" name="email" required placeholder="john@company.com">
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label style="font-weight: 600; font-size: 0.9rem;">Password *</label>
                    <input type="password" name="password" required placeholder="Minimum 6 characters" minlength="6">
                </div>
                <div>
                    <label style="font-weight: 600; font-size: 0.9rem;">Phone Number</label>
                    <input type="text" name="phone" placeholder="+254 700 000 000">
                </div>
            </div>
            
            <hr style="margin: 20px 0; border: none; border-top: 1px solid #E2E8F0;">
            
            <h4 style="margin-bottom: 15px; color: var(--primary);">Optional: Assign Office Lease</h4>
            <p style="font-size: 0.85rem; color: var(--gray); margin-bottom: 15px;">Leave blank to create account without lease. Can be added later.</p>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label style="font-weight: 600; font-size: 0.9rem;">Select Office</label>
                    <select name="office_id" id="officeSelect" onchange="toggleLeaseFields()">
                        <option value="">-- No Office --</option>
                        <?php foreach ($availableOffices as $office): ?>
                            <option value="<?php echo $office['id']; ?>" data-price="<?php echo $office['price_monthly']; ?>">
                                <?php echo htmlspecialchars($office['title']); ?> (KSh <?php echo number_format($office['price_monthly']); ?>/mo)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="font-weight: 600; font-size: 0.9rem;">Monthly Rent</label>
                    <input type="text" id="rentDisplay" readonly placeholder="Auto-filled" style="background: #F1F5F9;">
                </div>
            </div>
            
            <div id="leaseFields" style="display: none; margin-top: 15px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label style="font-weight: 600; font-size: 0.9rem;">Lease Start Date *</label>
                        <input type="date" name="start_date" id="startDate">
                    </div>
                    <div>
                        <label style="font-weight: 600; font-size: 0.9rem;">Lease End Date *</label>
                        <input type="date" name="end_date" id="endDate">
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="add_tenant" class="btn btn-primary" style="flex: 1;">Create Tenant Account</button>
                <button type="button" onclick="document.getElementById('addTenantModal').style.display='none'" class="btn" style="flex: 1; background: #E2E8F0;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleLeaseFields() {
    const officeSelect = document.getElementById('officeSelect');
    const leaseFields = document.getElementById('leaseFields');
    const rentDisplay = document.getElementById('rentDisplay');
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');
    
    if (officeSelect.value) {
        leaseFields.style.display = 'grid';
        const selectedOption = officeSelect.options[officeSelect.selectedIndex];
        rentDisplay.value = 'KSh ' + selectedOption.getAttribute('data-price');
        
        // Set minimum start date to today
        const today = new Date().toISOString().split('T')[0];
        startDate.setAttribute('min', today);
        startDate.value = today;
        
        // Set end date to 1 year from start
        const nextYear = new Date();
        nextYear.setFullYear(nextYear.getFullYear() + 1);
        endDate.setAttribute('min', today);
        endDate.value = nextYear.toISOString().split('T')[0];
    } else {
        leaseFields.style.display = 'none';
        rentDisplay.value = '';
    }
}

// Set minimum dates on load
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');
    
    if (startDate) startDate.setAttribute('min', today);
    if (endDate) endDate.setAttribute('min', today);
});
</script>

<?php include 'includes/footer.php'; ?>