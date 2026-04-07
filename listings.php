<?php include 'includes/header.php'; ?>

<div class="container">
    <div style="padding: 4rem 0 2rem 0; text-align: center;">
        <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">Available Offices</h1>
        <p style="color: var(--gray); max-width: 600px; margin: 0 auto;">Explore our full range of workspaces. From private pods to executive suites.</p>
    </div>

    <div class="listings-grid">
        <?php
        $stmt = $pdo->query("SELECT * FROM offices WHERE status = 'available' ORDER BY price_monthly ASC");
        $offices = $stmt->fetchAll();

        if (count($offices) > 0):
            foreach ($offices as $office):
        ?>
            <div class="card office-card animate-in">
               <img src="<?php echo htmlspecialchars($office['image_url']); ?>" 
     alt="<?php echo htmlspecialchars($office['title']); ?>"
     onerror="this.src='https://via.placeholder.com/800x600?text=Image+Not+Found'">
                <div class="card-content">
                    <div class="card-price">KSh <?php echo number_format($office['price_monthly']); ?><span style="font-size: 0.9rem; color: var(--gray); font-weight: 400;">/mo</span></div>
                    <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($office['title']); ?></h3>
                    <div class="card-location">📍 <?php echo htmlspecialchars($office['location']); ?></div>
                    <div class="card-meta">
                        <span>📐 <?php echo $office['sq_ft']; ?> sqft</span>
                        <span>👥 Up to <?php echo $office['capacity']; ?></span>
                    </div>
                    <a href="<?php echo $basePath; ?>/office.php?id=<?php echo $office['id']; ?>" class="btn btn-primary" style="margin-top: 1.5rem; text-align: center;">View Details</a>
                </div>
            </div>
        <?php 
            endforeach; 
        else: 
        ?>
            <p style="grid-column: 1/-1; text-align: center; color: var(--gray);">No offices currently available.</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>