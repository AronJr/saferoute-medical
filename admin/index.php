<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$stats = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM users)              AS total_users,
        (SELECT COUNT(*) FROM listings WHERE status = "active") AS active_listings,
        (SELECT COUNT(*) FROM listings)           AS total_listings,
        (SELECT COUNT(*) FROM business_profiles WHERE verification_status = "pending") AS pending_biz,
        (SELECT COUNT(*) FROM reports WHERE status = "open")    AS open_reports,
        (SELECT COUNT(*) FROM orders WHERE status = "completed") AS completed_orders'
)->fetch();

$recentUsers = $pdo->query(
    'SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.created_at DESC LIMIT 5'
)->fetchAll();

$recentListings = $pdo->query(
    'SELECT l.*, u.first_name, u.last_name, c.name AS cat_name
     FROM listings l JOIN users u ON u.id = l.seller_id JOIN categories c ON c.id = l.category_id
     ORDER BY l.created_at DESC LIMIT 5'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — SafeRoute Medical</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Sidebar -->
<nav class="admin-sidebar">
    <div class="admin-logo"><i class="bi bi-heart-pulse-fill me-2 text-sr-teal"></i>SafeRoute Admin</div>
    <ul class="nav flex-column">
        <li><a class="nav-link active" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/users.php"><i class="bi bi-people"></i>Users</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/listings.php"><i class="bi bi-box-seam"></i>Listings</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/businesses.php"><i class="bi bi-building"></i>Business Verification
            <?php if ($stats['pending_biz'] > 0): ?>
                <span class="badge bg-warning text-dark ms-1"><?= $stats['pending_biz'] ?></span>
            <?php endif; ?>
        </a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/reports.php"><i class="bi bi-flag"></i>Reports
            <?php if ($stats['open_reports'] > 0): ?>
                <span class="badge bg-danger ms-1"><?= $stats['open_reports'] ?></span>
            <?php endif; ?>
        </a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/categories.php"><i class="bi bi-tags"></i>Categories</a></li>
        <li class="mt-auto"><hr style="border-color:rgba(255,255,255,.15);margin:.5rem 1rem;"></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/index.php"><i class="bi bi-house"></i>View Site</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i>Log Out</a></li>
    </ul>
</nav>

<!-- Top Bar -->
<div class="admin-topbar d-flex justify-content-between align-items-center">
    <h5 class="mb-0 fw-bold">Dashboard</h5>
    <span class="text-muted" style="font-size:.85rem;">Welcome, <?= htmlspecialchars($_SESSION['first_name']) ?> · <?= date('d M Y') ?></span>
</div>

<!-- Main -->
<main class="admin-main">

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon mb-2" style="background:#e0f2fe;"><i class="bi bi-people-fill" style="color:#0284c7;"></i></div>
                <div class="stat-value"><?= number_format($stats['total_users']) ?></div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon mb-2" style="background:#d1fae5;"><i class="bi bi-box-seam-fill" style="color:var(--sr-green);"></i></div>
                <div class="stat-value"><?= number_format($stats['active_listings']) ?></div>
                <div class="stat-label">Active Listings</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon mb-2" style="background:#fef3c7;"><i class="bi bi-building-fill" style="color:var(--sr-warning);"></i></div>
                <div class="stat-value"><?= number_format($stats['pending_biz']) ?></div>
                <div class="stat-label">Pending Biz</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon mb-2" style="background:#fee2e2;"><i class="bi bi-flag-fill" style="color:var(--sr-danger);"></i></div>
                <div class="stat-value"><?= number_format($stats['open_reports']) ?></div>
                <div class="stat-label">Open Reports</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon mb-2" style="background:#f3e8ff;"><i class="bi bi-bag-check-fill" style="color:#7c3aed;"></i></div>
                <div class="stat-value"><?= number_format($stats['completed_orders']) ?></div>
                <div class="stat-label">Completed Orders</div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon mb-2" style="background:#e0f2fe;"><i class="bi bi-list-ul" style="color:var(--sr-teal);"></i></div>
                <div class="stat-value"><?= number_format($stats['total_listings']) ?></div>
                <div class="stat-label">Total Listings</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Recent Users -->
        <div class="col-lg-6">
            <div class="bg-white border rounded-sr p-3">
                <div class="d-flex justify-content-between mb-3">
                    <h6 class="fw-bold mb-0">Recent Users</h6>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="section-link">View all</a>
                </div>
                <table class="table table-sm table-hover mb-0" style="font-size:.85rem;">
                    <thead><tr><th>Name</th><th>Role</th><th>Joined</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentUsers as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
                        <td><span class="badge text-bg-light"><?= str_replace('_', ' ', $u['role_name']) ?></span></td>
                        <td class="text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Listings -->
        <div class="col-lg-6">
            <div class="bg-white border rounded-sr p-3">
                <div class="d-flex justify-content-between mb-3">
                    <h6 class="fw-bold mb-0">Recent Listings</h6>
                    <a href="<?= BASE_URL ?>/admin/listings.php" class="section-link">View all</a>
                </div>
                <table class="table table-sm table-hover mb-0" style="font-size:.85rem;">
                    <thead><tr><th>Title</th><th>Seller</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentListings as $l): ?>
                    <tr>
                        <td>
                            <a href="<?= BASE_URL ?>/listing.php?id=<?= $l['id'] ?>" target="_blank" class="text-decoration-none text-sr-teal">
                                <?= htmlspecialchars(mb_strimwidth($l['title'], 0, 35, '…')) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($l['first_name']) ?></td>
                        <td>
                            <span class="badge <?= $l['status'] === 'active' ? 'bg-success' : 'text-bg-secondary' ?>">
                                <?= $l['status'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
