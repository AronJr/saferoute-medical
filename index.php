<?php
require_once __DIR__ . '/config/db.php';
$pageTitle = 'SafeRoute Medical — Buy & Sell Medical Equipment in South Africa';

$featuredListings = [];
$recentListings   = [];
$categories       = [];

$stmt = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM listings l WHERE l.category_id = c.id AND l.status = "active") AS listing_count
     FROM categories c ORDER BY c.name'
);
$categories = $stmt->fetchAll();

$stmt = $pdo->query(
    'SELECT l.*, c.name AS cat_name, c.slug AS cat_slug,
            u.first_name, u.last_name, u.province,
            (SELECT filename FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) AS primary_image
     FROM listings l
     JOIN categories c ON c.id = l.category_id
     JOIN users u ON u.id = l.seller_id
     WHERE l.status = "active"
     ORDER BY l.created_at DESC
     LIMIT 8'
);
$recentListings = $stmt->fetchAll();

$stmt = $pdo->query(
    'SELECT l.*, c.name AS cat_name, c.slug AS cat_slug,
            u.first_name, u.last_name, u.province,
            (SELECT filename FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) AS primary_image
     FROM listings l
     JOIN categories c ON c.id = l.category_id
     JOIN users u ON u.id = l.seller_id
     WHERE l.status = "active"
     ORDER BY l.views DESC
     LIMIT 4'
);
$featuredListings = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';

function conditionBadge(string $cond): string {
    $map = [
        'new'      => ['badge-new',      'New'],
        'like_new' => ['badge-like-new', 'Like New'],
        'good'     => ['badge-good',     'Good'],
        'fair'     => ['badge-fair',     'Fair'],
    ];
    [$class, $label] = $map[$cond] ?? ['badge-good', 'Good'];
    return '<span class="card-badge ' . $class . '">' . $label . '</span>';
}

function productCard(array $l, string $base): string {
    $img = $l['primary_image']
        ? $base . '/uploads/listings/' . htmlspecialchars($l['primary_image'])
        : 'https://placehold.co/400x280/e0f2fe/0d9488?text=No+Image';
    $price = 'R ' . number_format($l['price'], 2);
    $neg   = $l['negotiable'] ? ' <small>· Negotiable</small>' : '';
    $loc   = htmlspecialchars($l['city'] ?? $l['province'] ?? 'South Africa');
    ob_start(); ?>
    <div class="product-card">
        <div class="card-img-wrap">
            <img src="<?= $img ?>" alt="<?= htmlspecialchars($l['title']) ?>" loading="lazy">
            <?= conditionBadge($l['condition_type']) ?>
            <button class="wish-btn" data-listing-id="<?= $l['id'] ?>" title="Add to Wishlist">
                <i class="bi bi-heart"></i>
            </button>
        </div>
        <div class="card-body">
            <div class="card-category"><?= htmlspecialchars($l['cat_name']) ?></div>
            <a href="<?= $base ?>/listing.php?id=<?= $l['id'] ?>" class="text-decoration-none">
                <div class="card-title"><?= htmlspecialchars($l['title']) ?></div>
            </a>
            <div class="card-price"><?= $price ?><?= $neg ?></div>
            <div class="card-meta">
                <i class="bi bi-geo-alt"></i><?= $loc ?> &nbsp;
                <i class="bi bi-eye ms-2"></i><?= number_format($l['views']) ?>
            </div>
        </div>
    </div>
    <?php return ob_get_clean();
}
?>

<!-- Hero -->
<section class="hero-section">
    <div class="container-xl">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h1 class="mb-3">South Africa's Medical Equipment Marketplace</h1>
                <p class="mb-4">Buy and sell quality medical equipment — diagnostic tools, surgical instruments, mobility aids, consumables and more. Trusted by healthcare professionals nationwide.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= $base ?>/products.php" class="btn-hero-primary text-decoration-none">Browse Equipment</a>
                    <a href="<?= $base ?>/sell.php"     class="btn-hero-outline text-decoration-none">Sell Your Equipment</a>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-center">
                <img src="<?= $base ?>/assets/images/hero-equipment.jpg" alt="Medical Equipment" class="rounded-3" style="width:100%;max-height:320px;object-fit:cover;opacity:.92;">
            </div>
        </div>
    </div>
</section>

<!-- Trust Bar -->
<div class="trust-bar">
    <div class="container-xl">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="bi bi-shield-check"></i>
                    <div><strong>Verified Sellers</strong><br>Business profiles checked</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="bi bi-calendar-check"></i>
                    <div><strong>Expiry Tracking</strong><br>Auto-expire for consumables</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="bi bi-chat-dots"></i>
                    <div><strong>Secure Messaging</strong><br>In-platform chat only</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="trust-item">
                    <i class="bi bi-star-fill"></i>
                    <div><strong>Buyer Reviews</strong><br>Rate your transaction</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="container-xl py-4">

    <!-- Featured / Most Viewed -->
    <?php if ($featuredListings): ?>
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="section-title mb-0">Most Viewed</h2>
            <a href="<?= $base ?>/products.php?sort=views" class="section-link">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-3">
            <?php foreach ($featuredListings as $l): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <?= productCard($l, $base) ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Shop by Category -->
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="section-title mb-0">Shop by Category</h2>
            <a href="<?= $base ?>/products.php" class="section-link">All categories <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
            <div class="col-6 col-sm-4 col-md-3 col-lg-3">
                <a href="<?= $base ?>/products.php?cat=<?= htmlspecialchars($cat['slug']) ?>" class="cat-card text-decoration-none d-block">
                    <i class="bi <?= htmlspecialchars($cat['icon']) ?>"></i>
                    <div class="cat-name"><?= htmlspecialchars($cat['name']) ?></div>
                    <div class="cat-count"><?= $cat['listing_count'] ?> listing<?= $cat['listing_count'] !== 1 ? 's' : '' ?></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Recent Listings -->
    <?php if ($recentListings): ?>
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="section-title mb-0">Recently Added</h2>
            <a href="<?= $base ?>/products.php?sort=newest" class="section-link">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-3">
            <?php foreach ($recentListings as $l): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <?= productCard($l, $base) ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="alert-medical mb-5">
        <i class="bi bi-info-circle me-2"></i>
        No listings yet — <a href="<?= $base ?>/sell.php">be the first to post one!</a>
    </div>
    <?php endif; ?>

    <!-- CTA Banner -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="p-4 rounded-3 text-white d-flex align-items-center gap-3" style="background:var(--sr-teal);">
                <i class="bi bi-shop fs-1 opacity-75"></i>
                <div>
                    <h5 class="mb-1 fw-bold">Have equipment to sell?</h5>
                    <p class="mb-2 opacity-90" style="font-size:.88rem;">List it for free and reach healthcare buyers across South Africa.</p>
                    <a href="<?= $base ?>/sell.php" class="btn btn-light btn-sm fw-semibold text-sr-teal">Start Selling</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-4 rounded-3 text-white d-flex align-items-center gap-3" style="background:var(--sr-green);">
                <i class="bi bi-building-check fs-1 opacity-75"></i>
                <div>
                    <h5 class="mb-1 fw-bold">Business Seller?</h5>
                    <p class="mb-2 opacity-90" style="font-size:.88rem;">Get verified and build trust with a professional business profile.</p>
                    <a href="<?= $base ?>/register.php?type=business" class="btn btn-light btn-sm fw-semibold text-sr-green">Register Business</a>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
