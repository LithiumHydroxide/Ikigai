# Ikigai Application - Issue Analysis

## Issue 1: Commitment Lease Payment Not Showing on Admin Side

### Problem
- When a tenant commits to an office lease via [Tenant/commit-lease.php](Tenant/commit-lease.php), a lease record is created with `status='pending'`
- The lease commitment should appear in [admin/lease-commitments.php](admin/lease-commitments.php) for admin review
- However, there appears to be a database schema issue

### Root Cause
- **Missing Field**: The `leases` table is missing a `created_at` timestamp field
- In [admin/lease-commitments.php](admin/lease-commitments.php) line ~84, the query tries to display `created_at`:
  ```sql
  SELECT r.*, ... ORDER BY l.id DESC
  ```
  Then displays: `<?php echo date('M d, Y', strtotime($commitment['created_at'])); ?>`
- But the `leases` table schema doesn't define this field, causing SQL errors or NULL values

### Solution Required
1. **Add missing `created_at` field to `leases` table**:
   ```sql
   ALTER TABLE `leases` 
   ADD COLUMN `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER `status`;
   ```

2. The code logic itself is correct - pending commitments will then properly appear on the admin dashboard

---

## Issue 2: Tour Request Status Updates - No Tenant Notification

### Problem
- When admin updates a tour request status (approved/rejected/completed) in [admin/requests.php](admin/requests.php), the tenant is never notified
- There's no email, SMS, or in-app notification system
- Tenant has no way to know if their tour was approved, date changed, or rejected

### Root Cause
- [admin/requests.php](admin/requests.php) has status update logic but no notification mechanism:
  ```php
  // Line 18-22: Updates status but doesn't notify tenant
  if (isset($_POST['update_status'])) {
      $req_id = $_POST['req_id'];
      $status = $_POST['status'];
      $stmt = $pdo->prepare("UPDATE requests SET status = ? WHERE id = ?");
      $stmt->execute([$status, $req_id]);
      // NO NOTIFICATION SENT
  }
  ```

### Solution Required
1. **Add notification logic after status update**:
   - Send email to tenant when tour is approved/rejected
   - Or create an in-app notification system
   - Retrieve tenant email from the updated request

2. **Example fix** (after status update):
   ```php
   // Get tenant details
   $userStmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
   $userStmt->execute([$requestData['user_id']]);
   $user = $userStmt->fetch();
   
   // Send notification email
   $subject = "Tour Request Status Update";
   $message = "Your tour request has been " . $status;
   mail($user['email'], $subject, $message);
   ```

---

## Issue 3: Maintenance Should Only Show When Office is Committed

### Problem
- Maintenance option appears in the tenant sidebar for any logged-in user
- It should only appear for tenants who have an active lease (committed to an office)
- A tenant without a lease shouldn't see the Maintenance menu option

### Root Cause
- [Tenant/includes/header.php](Tenant/includes/header.php) line ~24 always displays the maintenance link:
  ```php
  <li><a href="<?php echo $basePath; ?>/Tenant/maintenance.php" ...><i class="fas fa-tools"></i> Maintenance</a></li>
  ```
  It doesn't check if the tenant has an active lease

### Solution Required
1. **Add conditional check in Tenant sidebar**:
   ```php
   <?php
   // Check if tenant has active lease
   $leaseCheck = $pdo->prepare("SELECT COUNT(*) FROM leases WHERE user_id = ? AND status = 'active'");
   $leaseCheck->execute([$_SESSION['user_id']]);
   $hasActiveLease = $leaseCheck->fetchColumn() > 0;
   ?>
   
   <!-- Only show maintenance link if they have active lease -->
   <?php if ($hasActiveLease): ?>
       <li><a href="<?php echo $basePath; ?>/Tenant/maintenance.php" ...><i class="fas fa-tools"></i> Maintenance</a></li>
   <?php endif; ?>
   ```

2. **Also add permission check in [Tenant/maintenance.php](Tenant/maintenance.php)**:
   - Add at the top after requireLogin():
   ```php
   $leaseCheck = $pdo->prepare("SELECT COUNT(*) FROM leases WHERE user_id = ? AND status = 'active'");
   $leaseCheck->execute([$userId]);
   if ($leaseCheck->fetchColumn() === 0) {
       echo "<div style='padding: 3rem; text-align: center;'><h2>No Active Lease</h2><p>Maintenance requests are only available for active leases.</p></div>";
       include 'includes/footer.php';
       exit;
   }
   ```

---

## Issue 4: Tenant Automatically Logged Out When Viewing Available Offices

### Problem
- When a tenant is logged in to the Tenant Dashboard and clicks a link to available offices
- They are automatically logged out and returned to login page or lost their session
- They must login again

### Root Cause
- **Session/Redirect Mismatch**: [listings.php](listings.php) (at root level) uses [includes/header.php](includes/header.php) - the PUBLIC header
- The public header doesn't have role-based session preservation
- When a logged-in tenant accesses `/listings.php`, they're treated as a public user
- The tenant role check in their dashboard header may cause issues or session loss

### Solution
Choose one approach:

**Option A: Create a protected listings page for tenants**
- Create [Tenant/available-offices.php](Tenant/available-offices.php) 
- Use the tenant dashboard template and session preservation
- Within the Tenant/includes/header.php at the top of sidebar, add a link:
  ```php
  <li><a href="<?php echo $basePath; ?>/Tenant/available-offices.php" ...><i class="fas fa-home"></i> Browse Offices</a></li>
  ```

**Option B: Update the public listings.php to preserve tenant session**
- In [listings.php](listings.php), after the database connect but before any output:
  ```php
  // If user is logged in as tenant, keep them in dashboard context
  if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'tenant') {
      // Redirect to tenant's version
      header("Location: {$basePath}/Tenant/available-offices.php");
      exit;
  }
  ```
- Then create the protected Tenant version

**Recommended: Option A** - Creates cleaner separation and ensures tenant stays in authenticated context

---

## Summary of Fixes Required

| Issue | Type | File(s) to Modify | Priority |
|-------|------|-------------------|----------|
| Missing created_at in leases | Database | `ikigai.sql` | HIGH |
| Commitment not showing on admin | Related to #1 | Already correct once #1 is fixed | HIGH |
| No tour notification | Feature Missing | [admin/requests.php](admin/requests.php) | MEDIUM |
| Maintenance visibility | Logic | [Tenant/includes/header.php](Tenant/includes/header.php), [Tenant/maintenance.php](Tenant/maintenance.php) | MEDIUM |
| Auto logout on available offices | Session/Routing | Create [Tenant/available-offices.php](Tenant/available-offices.php) or update [listings.php](listings.php) | HIGH |

---

## Quick Implementation Guide

Start with **Issue #1** (database schema) first - it's blocking the commitment system.
Then **Issue #4** (logout issue) - it's a critical UX problem.
Then **Issue #3** (maintenance visibility).
Finally **Issue #2** (notifications) - quality of life improvement.
