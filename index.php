<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero">
    <div class="container animate-in">
        <h1>Find Your Workspace <br> Find Your Purpose.</h1>
        <p>Discover premium office spaces designed to inspire productivity and creativity. Flexible leases, modern amenities.</p>
        <a href="<?php echo $basePath; ?>/listings.php" class="btn btn-primary">Browse Available Offices</a>
    </div>
</section>

<!-- Featured Listings -->
<section class="container">
    <div style="padding: 4rem 0 2rem 0;">
        <h2 style="font-size: 2rem; margin-bottom: 0.5rem;">Featured Spaces</h2>
        <p style="color: var(--gray);">Handpicked offices ready for immediate move-in.</p>
    </div>

    <div class="listings-grid">
        <?php
        // Fetch 3 available offices
        $stmt = $pdo->query("SELECT * FROM offices WHERE status = 'available' ORDER BY created_at DESC LIMIT 3");
        $offices = $stmt->fetchAll();

        foreach ($offices as $office):
        ?>
            <div class="card office-card animate-in">
                <img src="<?php echo htmlspecialchars($office['image_url']); ?>" alt="<?php echo htmlspecialchars($office['title']); ?>">
                <div class="card-content">
                    <div class="card-price">Ksh <?php echo number_format($office['price_monthly']); ?><span style="font-size: 0.9rem; color: var(--gray); font-weight: 400;">/mo</span></div>
                    <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($office['title']); ?></h3>
                    <div class="card-location">📍 <?php echo htmlspecialchars($office['location']); ?></div>
                    <div class="card-meta">
                        <span>📐 <?php echo $office['sq_ft']; ?> sqft</span>
                        <span>👥 Up to <?php echo $office['capacity']; ?></span>
                    </div>
                    <a href="<?php echo $basePath; ?>/office.php?id=<?php echo $office['id']; ?>" class="btn btn-primary" style="margin-top: 1.5rem; text-align: center;">View Details</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
