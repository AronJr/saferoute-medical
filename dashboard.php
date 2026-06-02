<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid = (int) $_SESSION['user_id'];

$userStmt = $pdo->prepare(
    'SELECT u.*, r.name AS role_name, bp.business_name, bp.verification_status
     FROM users u JOIN roles r ON r.id = u.role_id
     LEFT JOIN business_profiles bp ON bp.user_id = u.id
     WHERE u.id = ?'
);
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

$myListings = $pdo->prepare(
    'SELECT l.*, c.name AS cat_name,
     (SELECT filename FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) AS img
     FROM listings l JOIN categories c ON c.id = l.category_id
     WHERE l.seller_id = ? ORDER BY l.created_at DESC LIMIT 6'
);
$myListings->execute([$uid]);
$listings = $myListings->fetchAll();

$unread = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0');
$unread->execute([$uid]);
$unreadCount = (int) $unread->fetchColumn();

$pageTitle = 'Dashboard — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4">
    <?php if (isset($_GET['welcome'])): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4">
        <i class="bi bi-check-circle me-2"></i>Welcome to SafeRoute Medical, <?= htmlspecialchars($user['first_name']) ?>! Your account is ready.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($user['role_name'] === 'business_seller' && $user['verification_status'] === 'pending'): ?>
    <div class="alert-medical mb-4">
        <i class="bi bi-clock me-2"></i>
        <strong>Business verification pending.</strong> An admin will review your business profile. You can post listings once approved.
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="bg-white border rounded-sr p-3 text-center mb-3">
                <?php if ($user['avatar']): ?>
                    <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>"
                         alt="Profile photo"
                         class="mb-2"
                         style="width:72px;height:72px;object-fit:cover;border-radius:50%;border:3px solid var(--sr-border);">
                <?php else: ?>
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold mb-2"
                         style="width:72px;height:72px;background:var(--sr-teal);font-size:1.75rem;">
                        <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <h6 class="fw-bold mb-0"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h6>
                <div class="text-muted" style="font-size:.8rem;"><?= str_replace('_', ' ', ucfirst($user['role_name'])) ?></div>
                <?php if ($user['business_name']): ?>
                    <div class="text-sr-teal" style="font-size:.82rem;">
                        <i class="bi bi-building me-1"></i><?= htmlspecialchars($user['business_name']) ?>
                        <?php if ($user['verification_status'] === 'approved'): ?>
                            <i class="bi bi-check-circle-fill ms-1"></i>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <a href="<?= $base ?>/profile.php" class="btn-outline-sr d-block mt-3">Edit Profile</a>
            </div>

            <ul class="list-group list-group-flush border rounded-sr bg-white" style="font-size:.88rem;">
                <li class="list-group-item"><a href="<?= $base ?>/dashboard.php" class="text-decoration-none text-sr-teal"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
                <li class="list-group-item"><a href="<?= $base ?>/sell.php" class="text-decoration-none text-sr-teal"><i class="bi bi-plus-circle me-2"></i>Post Listing</a></li>
                <li class="list-group-item"><a href="<?= $base ?>/my-listings.php" class="text-decoration-none text-sr-teal"><i class="bi bi-box-seam me-2"></i>My Listings</a></li>
                <li class="list-group-item"><a href="<?= $base ?>/my-orders.php" class="text-decoration-none text-sr-teal"><i class="bi bi-bag-check me-2"></i>My Orders</a></li>
                <li class="list-group-item">
                    <a href="<?= $base ?>/messages.php" class="text-decoration-none text-sr-teal">
                        <i class="bi bi-chat-dots me-2"></i>Messages
                        <?php if ($unreadCount > 0): ?><span class="badge bg-danger ms-1"><?= $unreadCount ?></span><?php endif; ?>
                    </a>
                </li>
                <li class="list-group-item"><a href="<?= $base ?>/wishlist.php" class="text-decoration-none text-sr-teal"><i class="bi bi-heart me-2"></i>Wishlist</a></li>
            </ul>
        </div>

        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="section-title mb-0">My Recent Listings</h2>
                <a href="<?= $base ?>/sell.php" class="btn-green-sr">+ Post New</a>
            </div>

            <?php if ($listings): ?>
            <div class="row g-3">
                <?php foreach ($listings as $l): ?>
                <div class="col-6 col-md-4">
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
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-5 bg-white border rounded-sr">
                <i class="bi bi-box-seam text-muted" style="font-size:3rem;"></i>
                <h5 class="mt-3 text-muted">No listings yet</h5>
                <a href="<?= $base ?>/sell.php" class="btn-green-sr mt-2 d-inline-block">Post Your First Listing</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
