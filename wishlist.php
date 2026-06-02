<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT l.*, c.name AS cat_name, c.slug AS cat_slug,
            u.first_name, u.province, u.city AS seller_city,
            (SELECT filename FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) AS img,
            w.created_at AS wishlisted_at
     FROM wishlist w
     JOIN listings l ON l.id = w.listing_id
     JOIN categories c ON c.id = l.category_id
     JOIN users u ON u.id = l.seller_id
     WHERE w.user_id = ?
     ORDER BY w.created_at DESC'
);
$stmt->execute([$uid]);
$wishlist = $stmt->fetchAll();

$pageTitle = 'Wishlist — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item active">Wishlist</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <h1 class="section-title mb-4">My Wishlist <small class="text-muted fw-normal" style="font-size:.75em;">(<?= count($wishlist) ?> items)</small></h1>

    <?php if (!$wishlist): ?>
    <div class="text-center py-5 bg-white border rounded-sr">
        <i class="bi bi-heart text-muted" style="font-size:3rem;"></i>
        <h5 class="mt-3 text-muted">Your wishlist is empty</h5>
        <p class="text-muted">Tap the heart on any listing to save it here.</p>
        <a href="<?= $base ?>/products.php" class="btn-outline-sr">Browse Equipment</a>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($wishlist as $l): ?>
        <?php $img = $l['img'] ? $base . '/uploads/listings/' . htmlspecialchars($l['img']) : 'https://placehold.co/400x280/e0f2fe/0d9488?text=No+Image'; ?>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="product-card">
                <div class="card-img-wrap">
                    <img src="<?= $img ?>" alt="<?= htmlspecialchars($l['title']) ?>" loading="lazy">
                    <?php if ($l['status'] !== 'active'): ?>
                        <span class="card-badge badge-fair"><?= ucfirst($l['status']) ?></span>
                    <?php endif; ?>
                    <button class="wish-btn active" data-listing-id="<?= $l['id'] ?>" title="Remove from Wishlist">
                        <i class="bi bi-heart-fill"></i>
                    </button>
                </div>
                <div class="card-body">
                    <div class="card-category"><?= htmlspecialchars($l['cat_name']) ?></div>
                    <a href="<?= $base ?>/listing.php?id=<?= $l['id'] ?>" class="text-decoration-none">
                        <div class="card-title"><?= htmlspecialchars($l['title']) ?></div>
                    </a>
                    <div class="card-price">R <?= number_format($l['price'], 2) ?></div>
                    <div class="card-meta">
                        <i class="bi bi-geo-alt"></i><?= htmlspecialchars($l['seller_city'] ?? $l['province'] ?? 'SA') ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
