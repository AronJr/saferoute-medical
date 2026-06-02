<?php
require_once __DIR__ . '/config/db.php';

$stmt = $pdo->query(
    'SELECT u.id, u.first_name, u.last_name, u.province, u.city, u.created_at,
            r.name AS role_name,
            bp.business_name, bp.description AS biz_desc, bp.website, bp.verification_status,
            (SELECT COUNT(*) FROM listings l WHERE l.seller_id = u.id AND l.status = "active") AS active_listings,
            (SELECT ROUND(AVG(rv.rating),1) FROM reviews rv WHERE rv.reviewed_user_id = u.id) AS avg_rating,
            (SELECT COUNT(*) FROM reviews rv WHERE rv.reviewed_user_id = u.id) AS review_count
     FROM users u
     JOIN roles r ON r.id = u.role_id
     LEFT JOIN business_profiles bp ON bp.user_id = u.id
     WHERE u.is_active = 1
       AND r.name = "business_seller"
       AND bp.verification_status = "approved"
     ORDER BY avg_rating DESC, active_listings DESC
     LIMIT 40'
);
$sellers = $stmt->fetchAll();

$pageTitle = 'Verified Sellers — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item active">Verified Sellers</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <h1 class="section-title mb-4">Verified Sellers</h1>

    <?php if (!$sellers): ?>
    <div class="alert-medical">No verified business sellers yet. <a href="<?= $base ?>/<?= isset($_SESSION['user_id']) ? 'profile.php' : 'register.php' ?>">Apply for business verification</a> to be listed here.</div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($sellers as $s): ?>
        <div class="col-md-6 col-lg-4">
            <div class="bg-white border rounded-sr p-3 h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                         style="width:48px;height:48px;background:var(--sr-teal);font-size:1.1rem;">
                        <?= strtoupper(substr($s['first_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div class="fw-semibold" style="font-size:.95rem;">
                            <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>
                            <?php if ($s['verification_status'] === 'approved'): ?>
                                <i class="bi bi-check-circle-fill text-sr-teal ms-1" title="Verified Business"></i>
                            <?php endif; ?>
                        </div>
                        <?php if ($s['business_name']): ?>
                            <div class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($s['business_name']) ?></div>
                        <?php else: ?>
                            <div class="text-muted" style="font-size:.8rem;">Individual Seller</div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($s['biz_desc']): ?>
                    <p class="text-muted mb-2" style="font-size:.82rem;"><?= htmlspecialchars(mb_strimwidth($s['biz_desc'], 0, 100, '…')) ?></p>
                <?php endif; ?>

                <div class="d-flex gap-3 mb-3" style="font-size:.8rem;color:var(--sr-muted);">
                    <?php if ($s['avg_rating']): ?>
                    <span><i class="bi bi-star-fill text-warning me-1"></i><?= $s['avg_rating'] ?> (<?= $s['review_count'] ?>)</span>
                    <?php endif; ?>
                    <span><i class="bi bi-box-seam me-1"></i><?= $s['active_listings'] ?> listing<?= $s['active_listings'] != 1 ? 's' : '' ?></span>
                    <?php if ($s['province']): ?>
                    <span><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($s['city'] ?? $s['province']) ?></span>
                    <?php endif; ?>
                </div>

                <a href="<?= $base ?>/products.php?seller=<?= $s['id'] ?>" class="btn-outline-sr w-100 text-center d-block">
                    View Listings
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
