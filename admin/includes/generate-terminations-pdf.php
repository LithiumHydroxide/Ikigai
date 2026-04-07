<?php
require_once __DIR__ . '/../../config/database.php';

// Calculate basePath
$basePath = rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')))), '/');
if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

$terminationId = $_GET['termination_id'] ?? 0;

// Get termination details
$termStmt = $pdo->prepare("
    SELECT lt.*, l.start_date, l.end_date, l.terminated_at, o.price_monthly,
           u.name as tenant_name, u.email as tenant_email, u.phone as tenant_phone,
           o.title as office_title, o.location as office_location, o.description as office_description,
           admin.name as processed_by_name
    FROM lease_terminations lt
    JOIN leases l ON lt.lease_id = l.id
    JOIN users u ON lt.requested_by = u.id
    JOIN offices o ON l.office_id = o.id
    LEFT JOIN users admin ON lt.processed_by = admin.id
    WHERE lt.id = ?
");
$termStmt->execute([$terminationId]);
$termination = $termStmt->fetch();

if (!$termination) {
    die("<div style='text-align: center; padding: 50px; font-family: system-ui;'><h2 style='color: #EF4444;'>Termination Record Not Found</h2><a href='{$basePath}/admin/terminations.php' style='color: #2563EB;'>Back to Terminations</a></div>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lease Termination Notice - <?php echo htmlspecialchars($termination['office_title']); ?></title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/variable.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/global.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #F1F5F9;
            font-family: var(--font-main);
            padding: 2rem;
            line-height: 1.6;
        }
        
        .termination-container {
            max-width: 800px;
            margin: 0 auto;
            background: var(--white);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }
        
        .termination-header {
            background: linear-gradient(135deg, var(--dark) 0%, #1e293b 100%);
            color: var(--white);
            padding: 2rem;
            text-align: center;
        }
        
        .termination-header h1 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            color: var(--white);
        }
        
        .termination-header .reference {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .termination-body {
            padding: 2rem;
        }
        
        .info-section {
            border: 1px solid #E2E8F0;
            border-radius: var(--radius-sm);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }
        
        .info-section-header {
            background: var(--primary);
            color: var(--white);
            padding: 0.75rem 1rem;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .info-section-body {
            padding: 1rem;
            background: #F8FAFC;
        }
        
        .info-section-body p {
            margin: 0.5rem 0;
            color: var(--dark);
        }
        
        .info-section-body strong {
            color: var(--dark);
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--white);
        }
        
        .data-table td {
            border: 1px solid #E2E8F0;
            padding: 0.75rem;
        }
        
        .data-table tr:nth-child(even) {
            background: #F8FAFC;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-approved { background: #D1FAE5; color: #065F46; }
        .status-rejected { background: #FEE2E2; color: #991B1B; }
        
        .terms-list {
            margin: 0;
            padding-left: 1.5rem;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .terms-list li {
            margin-bottom: 0.5rem;
        }
        
        .signature-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #E2E8F0;
        }
        
        .signature-box {
            text-align: center;
            padding: 1rem;
        }
        
        .signature-line {
            border-bottom: 2px solid var(--dark);
            width: 80%;
            margin: 0 auto 1rem auto;
            height: 40px;
        }
        
        .signature-box p {
            margin: 0.25rem 0;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .signature-box strong {
            color: var(--dark);
            font-size: 1rem;
        }
        
        .action-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--white);
            padding: 1rem;
            box-shadow: 0 -4px 6px -1px rgba(0, 0, 0, 0.1);
            text-align: center;
            z-index: 1000;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: var(--transition);
        }
        
        .btn-primary {
            background: var(--primary);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: #E2E8F0;
            color: var(--dark);
            margin-left: 0.5rem;
        }
        
        .btn-secondary:hover {
            background: #CBD5E1;
        }
        
        .footer-note {
            text-align: center;
            padding: 1.5rem;
            color: var(--gray);
            font-size: 0.85rem;
            font-style: italic;
            border-top: 1px solid #E2E8F0;
            background: #F8FAFC;
        }
        
        @media print {
            body {
                background: var(--white);
                padding: 0;
            }
            
            .termination-container {
                box-shadow: none;
                border-radius: 0;
            }
            
            .action-bar {
                display: none;
            }
            
            .btn {
                display: none;
            }
            
            .info-section-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .termination-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        .content-wrapper {
            padding-bottom: 100px;
        }
    </style>
</head>
<body>
    <div class="termination-container">
        <!-- Header -->
        <div class="termination-header">
            <h1><i class="fas fa-file-contract"></i> LEASE TERMINATION NOTICE</h1>
            <p class="reference">
                Notice Date: <?php echo date('F d, Y', strtotime($termination['requested_at'])); ?> | 
                Reference: TERM-<?php echo str_pad($termination['id'], 6, '0', STR_PAD_LEFT); ?>
            </p>
        </div>
        
        <!-- Body -->
        <div class="termination-body content-wrapper">
            <!-- Tenant Information -->
            <div class="info-section">
                <div class="info-section-header">
                    <i class="fas fa-user"></i> 1. TENANT INFORMATION
                </div>
                <div class="info-section-body">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($termination['tenant_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($termination['tenant_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($termination['tenant_phone'] ?? 'Not provided'); ?></p>
                </div>
            </div>
            
            <!-- Property Information -->
            <div class="info-section">
                <div class="info-section-header">
                    <i class="fas fa-building"></i> 2. PROPERTY INFORMATION
                </div>
                <div class="info-section-body">
                    <p><strong>Office:</strong> <?php echo htmlspecialchars($termination['office_title']); ?></p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($termination['office_location']); ?></p>
                    <p><strong>Monthly Rent:</strong> <span style="color: var(--primary); font-weight: 600;">KSh <?php echo number_format($termination['price_monthly'], 2); ?></span></p>
                </div>
            </div>
            
            <!-- Lease Period -->
            <div class="info-section">
                <div class="info-section-header">
                    <i class="fas fa-calendar-alt"></i> 3. LEASE PERIOD
                </div>
                <div class="info-section-body" style="padding: 0;">
                    <table class="data-table">
                        <tr>
                            <td style="width: 40%;"><strong>Original Start Date</strong></td>
                            <td><?php echo date('F d, Y', strtotime($termination['start_date'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Original End Date</strong></td>
                            <td><?php echo date('F d, Y', strtotime($termination['end_date'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Termination Request Date</strong></td>
                            <td><?php echo date('F d, Y', strtotime($termination['requested_at'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Termination Status</strong></td>
                            <td>
                                <span class="status-badge status-<?php echo $termination['status']; ?>">
                                    <?php echo strtoupper($termination['status']); ?>
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Termination Reason -->
            <div class="info-section">
                <div class="info-section-header">
                    <i class="fas fa-comment-alt"></i> 4. TERMINATION REASON
                </div>
                <div class="info-section-body">
                    <p><?php echo ucfirst(str_replace('_', ' ', $termination['reason'])); ?></p>
                </div>
            </div>
            
            <!-- Terms & Conditions -->
            <div class="info-section">
                <div class="info-section-header">
                    <i class="fas fa-list-check"></i> 5. TERMINATION TERMS
                </div>
                <div class="info-section-body">
                    <ol class="terms-list">
                        <li>Tenant must vacate the premises by the approved move-out date.</li>
                        <li>Final inspection will be conducted within 3 days of move-out.</li>
                        <li>All outstanding payments must be cleared before termination is finalized.</li>
                        <li>Security deposit will be refunded within 14 days after final inspection, minus any damages.</li>
                        <li>Tenant is responsible for restoring the office to original condition.</li>
                        <li>All keys, access cards, and company property must be returned.</li>
                        <li>Utilities will be disconnected on the move-out date.</li>
                        <li>This termination is binding once approved by both parties.</li>
                    </ol>
                </div>
            </div>
            
            <!-- Acknowledgement / Signatures -->
            <div class="info-section">
                <div class="info-section-header">
                    <i class="fas fa-pen-fancy"></i> 6. ACKNOWLEDGEMENT
                </div>
                <div class="info-section-body">
                    <div class="signature-section">
                        <div class="signature-box">
                            <div class="signature-line"></div>
                            <p><strong>TENANT</strong></p>
                            <p><?php echo htmlspecialchars($termination['tenant_name']); ?></p>
                            <p>Date: _______________</p>
                        </div>
                        <div class="signature-box">
                            <div class="signature-line"></div>
                            <p><strong>LANDLORD</strong></p>
                            <p><?php echo htmlspecialchars($termination['processed_by_name'] ?? 'Ikigai Admin'); ?></p>
                            <p>Date: <?php echo $termination['processed_at'] ? date('F d, Y', strtotime($termination['processed_at'])) : '_______________'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer Note -->
            <div class="footer-note">
                <p><i class="fas fa-shield-alt"></i> This termination notice is legally binding once signed by both parties.</p>
                <p style="margin-top: 0.5rem;">Generated by Ikigai Office Rental System on <?php echo date('F d, Y h:i A'); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Action Bar (Hidden on Print) -->
    <div class="action-bar">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print / Save as PDF
        </button>
        <a href="<?php echo $basePath; ?>/admin/terminations.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Terminations
        </a>
    </div>
</body>
</html>