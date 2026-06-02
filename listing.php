<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) { header('Location: ' . BASE_URL . '/products.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT l.*, c.name AS cat_name, c.slug AS cat_slug, c.is_consumable,
            u.id AS seller_uid, u.first_name, u.last_name, u.province, u.city AS seller_city,
            u.avatar, u.created_at AS member_since,
            r.name AS seller_role,
            bp.business_name, bp.verification_status
     FROM listings l
     JOIN categories c ON c.id = l.category_id
     JOIN users u ON u.id = l.seller_id
     JOIN roles r ON r.id = u.role_id
     LEFT JOIN business_profiles bp ON bp.user_id = u.id
     WHERE l.id = ? AND l.status = "active"'
);
$stmt->execute([$id]);
$listing = $stmt->fetch();

if (!$listing) {
    http_response_code(404);
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container-xl py-5 text-center"><h4 class="text-muted">Listing not found or no longer available.</h4><a href="' . $base . '/products.php" class="btn-outline-sr mt-3 d-inline-block">Back to Browse</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pdo->prepare('UPDATE listings SET views = views + 1 WHERE id = ?')->execute([$id]);

$imgStmt = $pdo->prepare('SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, sort_order ASC');
$imgStmt->execute([$id]);
$images = $imgStmt->fetchAll();

$inWishlist = false;
if (isset($_SESSION['user_id'])) {
    $ws = $pdo->prepare('SELECT 1 FROM wishlist WHERE user_id = ? AND listing_id = ?');
    $ws->execute([$_SESSION['user_id'], $id]);
    $inWishlist = (bool) $ws->fetch();
}

$reviewStmt = $pdo->prepare(
    'SELECT rv.*, u.first_name, u.last_name FROM reviews rv
     JOIN users u ON u.id = rv.reviewer_id
     WHERE rv.reviewed_user_id = ?
     ORDER BY rv.created_at DESC LIMIT 5'
);
$reviewStmt->execute([$listing['seller_uid']]);
$reviews = $reviewStmt->fetchAll();

$avgStmt = $pdo->prepare('SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM reviews WHERE reviewed_user_id = ?');
$avgStmt->execute([$listing['seller_uid']]);
$ratingInfo = $avgStmt->fetch();

$pageTitle = htmlspecialchars($listing['title']) . ' — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb -->
<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= $base ?>/products.php?cat=<?= htmlspecialchars($listing['cat_slug']) ?>"><?= htmlspecialchars($listing['cat_name']) ?></a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars(mb_strimwidth($listing['title'], 0, 45, '…')) ?></li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <div class="row g-4">

        <!-- Gallery -->
        <div class="col-lg-6">
            <div class="listing-gallery">
                <?php
                $primaryImg = $images ? $images[0]['filename'] : null;
                $mainSrc = $primaryImg
                    ? $base . '/uploads/listings/' . htmlspecialchars($primaryImg)
                    : 'https://placehold.co/600x400/e0f2fe/0d9488?text=No+Image';
                ?>
                <img src="<?= $mainSrc ?>" alt="<?= htmlspecialchars($listing['title']) ?>" class="main-img" id="main-img">
                <?php if (count($images) > 1): ?>
                <div class="thumb-strip">
                    <?php foreach ($images as $i => $img): ?>
                    <img src="<?= $base ?>/uploads/listings/<?= htmlspecialchars($img['filename']) ?>"
                         class="thumb <?= $i === 0 ? 'active' : '' ?>"
                         onclick="document.getElementById('main-img').src=this.src; document.querySelectorAll('.thumb').forEach(t=>t.classList.remove('active')); this.classList.add('active');"
                         alt="">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Details -->
        <div class="col-lg-6">
            <div class="mb-1">
                <a href="<?= $base ?>/products.php?cat=<?= htmlspecialchars($listing['cat_slug']) ?>" class="badge rounded-pill text-bg-light text-sr-teal text-decoration-none" style="font-size:.78rem;"><?= htmlspecialchars($listing['cat_name']) ?></a>
            </div>
            <h1 style="font-size:1.4rem; font-weight:700;" class="mb-2"><?= htmlspecialchars($listing['title']) ?></h1>

            <?php
            $condLabels = ['new'=>'New','like_new'=>'Like New','good'=>'Good','fair'=>'Fair'];
            $condLabel  = $condLabels[$listing['condition_type']] ?? 'Unknown';
            ?>
            <span class="badge text-bg-secondary me-1"><?= $condLabel ?></span>
            <?php if ($listing['negotiable']): ?>
                <span class="badge" style="background:var(--sr-teal);">Negotiable</span>
            <?php endif; ?>

            <?php if ($listing['is_consumable'] && $listing['expiration_date']): ?>
            <div class="alert-medical mt-2" style="font-size:.82rem;">
                <i class="bi bi-calendar-check me-1"></i>
                Expiry Date: <strong><?= date('d M Y', strtotime($listing['expiration_date'])) ?></strong>
                <?php if (strtotime($listing['expiration_date']) < strtotime('+30 days')): ?>
                    &nbsp;<span class="badge bg-warning text-dark">Expires Soon</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="price-box mt-3">
                <div class="big-price">R <?= number_format($listing['price'], 2) ?></div>
                <div class="text-muted" style="font-size:.85rem;">
                    <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($listing['seller_city'] ?? $listing['province'] ?? 'South Africa') ?>
                    &nbsp;·&nbsp;
                    <i class="bi bi-eye me-1"></i><?= number_format($listing['views']) ?> views
                </div>
                <div class="d-flex gap-2 mt-3">
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] !== $listing['seller_uid']): ?>
                        <a href="<?= $base ?>/messages.php?listing=<?= $id ?>&to=<?= $listing['seller_uid'] ?>" class="btn-green-sr flex-fill text-center py-2">
                            <i class="bi bi-chat-dots me-1"></i>Contact Seller
                        </a>
                        <button class="wish-btn-detail <?= $inWishlist ? 'active' : '' ?> btn-outline-sr px-3" data-listing-id="<?= $id ?>">
                            <i class="bi bi-heart<?= $inWishlist ? '-fill' : '' ?>"></i>
                        </button>
                    <?php elseif (!isset($_SESSION['user_id'])): ?>
                        <a href="<?= $base ?>/login.php" class="btn-primary-sr flex-fill text-center py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Sign In to Contact
                        </a>
                    <?php else: ?>
                        <span class="text-muted" style="font-size:.87rem;"><i class="bi bi-info-circle me-1"></i>This is your listing</span>
                        <a href="<?= $base ?>/edit-listing.php?id=<?= $id ?>" class="btn-outline-sr">Edit</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-4">
                <h6 class="fw-bold mb-2">Description</h6>
                <div style="font-size:.92rem; line-height:1.7; white-space:pre-wrap;"><?= htmlspecialchars($listing['description']) ?></div>
            </div>

            <div class="mt-4 p-3 bg-sr-light rounded-sr">
                <h6 class="fw-bold mb-2">Seller Info</h6>
                <a href="<?= $base ?>/seller.php?id=<?= $listing['seller_uid'] ?>" class="text-decoration-none text-dark">
                <div class="d-flex align-items-center gap-3">
                    <?php if ($listing['avatar']): ?>
                        <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($listing['avatar']) ?>"
                             style="width:44px;height:44px;object-fit:cover;border-radius:50%;flex-shrink:0;border:2px solid var(--sr-border);" alt="">
                    <?php else: ?>
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold"
                         style="width:44px;height:44px;background:var(--sr-teal);font-size:1.1rem;flex-shrink:0;">
                        <?= strtoupper(substr($listing['first_name'], 0, 1)) ?>
                    </div>
                    <?php endif; ?>
                    <div>
                        <div class="fw-semibold">
                            <?= htmlspecialchars($listing['first_name'] . ' ' . $listing['last_name']) ?>
                            <?php if ($listing['business_name'] && $listing['verification_status'] === 'approved'): ?>
                                <span class="badge ms-1" style="background:var(--sr-teal);font-size:.7rem;"><i class="bi bi-check-circle me-1"></i>Verified Business</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($listing['business_name']): ?>
                            <div class="text-muted" style="font-size:.82rem;"><?= htmlspecialchars($listing['business_name']) ?></div>
                        <?php endif; ?>
                        <div class="text-muted" style="font-size:.78rem;">
                            Member since <?= date('M Y', strtotime($listing['member_since'])) ?>
                            <?php if ($ratingInfo['total'] > 0): ?>
                                &nbsp;·&nbsp;
                                <i class="bi bi-star-fill text-warning"></i>
                                <?= number_format($ratingInfo['avg_rating'], 1) ?> (<?= $ratingInfo['total'] ?> review<?= $ratingInfo['total'] !== 1 ? 's' : '' ?>)
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                </a>
            </div>

            <div class="mt-2">
                <a href="<?= $base ?>/report.php?listing=<?= $id ?>" class="text-muted" style="font-size:.78rem;">
                    <i class="bi bi-flag me-1"></i>Report this listing
                </a>
            </div>
        </div>
    </div>

    <!-- Seller Reviews -->
    <?php if ($reviews): ?>
    <div class="mt-5">
        <h2 class="section-title">Seller Reviews</h2>
        <div class="row g-3">
            <?php foreach ($reviews as $rv): ?>
            <div class="col-md-6">
                <div class="p-3 bg-white border rounded-sr" style="border-color:#e8f5e9 !important;">
                    <div class="d-flex justify-content-between mb-1">
                        <strong style="font-size:.9rem;"><?= htmlspecialchars($rv['first_name'] . ' ' . substr($rv['last_name'], 0, 1) . '.') ?></strong>
                        <span>
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi bi-star<?= $s <= $rv['rating'] ? '-fill text-warning' : ' text-muted' ?>"></i>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <p style="font-size:.85rem;" class="mb-0 text-muted"><?= htmlspecialchars($rv['comment'] ?? '') ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
