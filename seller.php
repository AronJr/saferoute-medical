<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$sellerId = (int) ($_GET['id'] ?? 0);
if ($sellerId < 1) { header('Location: ' . BASE_URL . '/sellers.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT u.id, u.first_name, u.last_name, u.avatar, u.province, u.city, u.created_at, u.is_active,
            r.name AS role_name,
            bp.business_name, bp.description AS biz_desc, bp.website, bp.verification_status
     FROM users u
     JOIN roles r ON r.id = u.role_id
     LEFT JOIN business_profiles bp ON bp.user_id = u.id
     WHERE u.id = ? AND u.is_active = 1'
);
$stmt->execute([$sellerId]);
$seller = $stmt->fetch();

if (!$seller || !in_array($seller['role_name'], ['individual_seller','business_seller','admin'])) {
    header('Location: ' . BASE_URL . '/sellers.php');
    exit;
}

$listingsStmt = $pdo->prepare(
    'SELECT l.*, c.name AS cat_name,
     (SELECT filename FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) AS img
     FROM listings l JOIN categories c ON c.id = l.category_id
     WHERE l.seller_id = ? AND l.status = "active"
     ORDER BY l.created_at DESC'
);
$listingsStmt->execute([$sellerId]);
$listings = $listingsStmt->fetchAll();

$ratingStmt = $pdo->prepare(
    'SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total FROM reviews WHERE reviewed_user_id = ?'
);
$ratingStmt->execute([$sellerId]);
$rating = $ratingStmt->fetch();

$reviewsStmt = $pdo->prepare(
    'SELECT rv.*, u.first_name, u.last_name, u.avatar AS reviewer_avatar
     FROM reviews rv
     JOIN users u ON u.id = rv.reviewer_id
     WHERE rv.reviewed_user_id = ?
     ORDER BY rv.created_at DESC LIMIT 10'
);
$reviewsStmt->execute([$sellerId]);
$reviews = $reviewsStmt->fetchAll();

$memberSince = date('F Y', strtotime($seller['created_at']));
$monthsActive = (int) ((time() - strtotime($seller['created_at'])) / (30 * 24 * 3600));
$activeLabel = $monthsActive < 1 ? 'Less than a month' : ($monthsActive < 12 ? $monthsActive . ' month' . ($monthsActive > 1 ? 's' : '') : round($monthsActive/12,1) . ' year' . (round($monthsActive/12,1) > 1 ? 's' : ''));

$pageTitle = htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) . ' — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= $base ?>/sellers.php">Sellers</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) ?></li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <div class="row g-4">

        <!-- Sidebar: Seller Profile Card -->
        <div class="col-lg-3">
            <div class="bg-white border rounded-sr p-4 text-center mb-3">
                <?php if ($seller['avatar']): ?>
                    <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($seller['avatar']) ?>"
                         alt="Profile photo"
                         style="width:90px;height:90px;object-fit:cover;border-radius:50%;border:3px solid var(--sr-border);margin-bottom:12px;">
                <?php else: ?>
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold mb-3"
                         style="width:90px;height:90px;background:var(--sr-teal);font-size:2rem;">
                        <?= strtoupper(substr($seller['first_name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>

                <h5 class="fw-bold mb-0"><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) ?></h5>

                <?php if ($seller['business_name']): ?>
                    <div class="text-sr-teal" style="font-size:.85rem;">
                        <i class="bi bi-building me-1"></i><?= htmlspecialchars($seller['business_name']) ?>
                        <?php if ($seller['verification_status'] === 'approved'): ?>
                            <i class="bi bi-check-circle-fill ms-1" title="Verified Business"></i>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted" style="font-size:.83rem;">Individual Seller</div>
                <?php endif; ?>

                <?php if ($rating['avg_rating']): ?>
                <div class="mt-2">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="bi bi-star<?= $s <= round($rating['avg_rating']) ? '-fill text-warning' : ' text-muted' ?>" style="font-size:.85rem;"></i>
                    <?php endfor; ?>
                    <span class="text-muted ms-1" style="font-size:.8rem;"><?= $rating['avg_rating'] ?> (<?= $rating['total'] ?> review<?= $rating['total'] != 1 ? 's' : '' ?>)</span>
                </div>
                <?php endif; ?>

                <hr class="my-3">

                <div class="text-start" style="font-size:.83rem;">
                    <?php if ($seller['city'] || $seller['province']): ?>
                    <div class="mb-2 text-muted"><i class="bi bi-geo-alt me-2 text-sr-teal"></i><?= htmlspecialchars(trim(($seller['city'] ?? '') . ', ' . ($seller['province'] ?? ''), ', ')) ?></div>
                    <?php endif; ?>
                    <div class="mb-2 text-muted"><i class="bi bi-calendar3 me-2 text-sr-teal"></i>Member since <?= $memberSince ?></div>
                    <div class="mb-2 text-muted"><i class="bi bi-clock me-2 text-sr-teal"></i>Active for <?= $activeLabel ?></div>
                    <div class="text-muted"><i class="bi bi-box-seam me-2 text-sr-teal"></i><?= count($listings) ?> active listing<?= count($listings) != 1 ? 's' : '' ?></div>
                </div>

                <?php if ($seller['website']): ?>
                <div class="mt-2" style="font-size:.82rem;">
                    <i class="bi bi-globe me-1 text-sr-teal"></i>
                    <a href="<?= htmlspecialchars($seller['website']) ?>" target="_blank" rel="noopener" class="text-sr-teal"><?= htmlspecialchars($seller['website']) ?></a>
                </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $sellerId): ?>
                <a href="<?= $base ?>/messages.php?to=<?= $sellerId ?>" class="btn-green-sr d-block mt-3">
                    <i class="bi bi-chat-dots me-1"></i>Send Message
                </a>
                <?php elseif (!isset($_SESSION['user_id'])): ?>
                <a href="<?= $base ?>/login.php" class="btn-outline-sr d-block mt-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Sign In to Message
                </a>
                <?php endif; ?>
            </div>

            <?php if ($seller['biz_desc']): ?>
            <div class="bg-white border rounded-sr p-3 mb-3">
                <h6 class="fw-bold mb-2" style="font-size:.88rem;">About</h6>
                <p class="text-muted mb-0" style="font-size:.83rem;line-height:1.65;"><?= nl2br(htmlspecialchars($seller['biz_desc'])) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Main: Listings + Reviews -->
        <div class="col-lg-9">

            <!-- Listings -->
            <h2 class="section-title mb-3">Active Listings (<?= count($listings) ?>)</h2>

            <?php if ($listings): ?>
            <div class="row g-3 mb-5">
                <?php foreach ($listings as $l): ?>
                <div class="col-6 col-md-4">
                    <a href="<?= $base ?>/listing.php?id=<?= $l['id'] ?>" class="text-decoration-none">
                        <div class="product-card">
                            <div class="card-img-wrap">
                                <?php $img = $l['img'] ? $base . '/uploads/listings/' . htmlspecialchars($l['img']) : 'https://placehold.co/300x200/e0f2fe/0d9488?text=No+Image'; ?>
                                <img src="<?= $img ?>" alt="<?= htmlspecialchars($l['title']) ?>" loading="lazy">
                                <?php
                                $st = $l['status'];
                                $sc = ['active'=>'badge-new','sold'=>'badge-good','expired'=>'badge-fair','removed'=>'badge-fair'][$st] ?? 'badge-good';
                                ?>
                                <span class="card-badge <?= $sc ?>"><?= ucfirst($st) ?></span>
                            </div>
                            <div class="card-body">
                                <div class="card-category"><?= htmlspecialchars($l['cat_name']) ?></div>
                                <div class="card-title"><?= htmlspecialchars($l['title']) ?></div>
                                <div class="card-price">R <?= number_format($l['price'], 2) ?></div>
                                <div class="card-meta"><i class="bi bi-eye me-1"></i><?= $l['views'] ?> views</div>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-4 bg-white border rounded-sr mb-5">
                <i class="bi bi-box-seam text-muted" style="font-size:2.5rem;"></i>
                <p class="mt-2 text-muted">No active listings at the moment.</p>
            </div>
            <?php endif; ?>

            <!-- Reviews -->
            <?php if ($reviews): ?>
            <h2 class="section-title mb-3">Reviews (<?= $rating['total'] ?>)</h2>
            <div class="row g-3">
                <?php foreach ($reviews as $rv): ?>
                <div class="col-md-6">
                    <div class="bg-white border rounded-sr p-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <?php if ($rv['reviewer_avatar']): ?>
                                <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($rv['reviewer_avatar']) ?>"
                                     style="width:34px;height:34px;object-fit:cover;border-radius:50%;" alt="">
                            <?php else: ?>
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold"
                                     style="width:34px;height:34px;background:var(--sr-teal);font-size:.8rem;flex-shrink:0;">
                                    <?= strtoupper(substr($rv['first_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-semibold" style="font-size:.87rem;"><?= htmlspecialchars($rv['first_name'] . ' ' . substr($rv['last_name'], 0, 1) . '.') ?></div>
                                <div>
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="bi bi-star<?= $s <= $rv['rating'] ? '-fill text-warning' : ' text-muted' ?>" style="font-size:.75rem;"></i>
                                    <?php endfor; ?>
                                    <span class="text-muted ms-1" style="font-size:.75rem;"><?= date('d M Y', strtotime($rv['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php if ($rv['comment']): ?>
                            <p class="mb-0 text-muted" style="font-size:.84rem;"><?= htmlspecialchars($rv['comment']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
