<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $listingId = (int) ($_POST['listing_id'] ?? 0);
    $action    = $_POST['action'] ?? '';

    if ($listingId) {
        if ($action === 'remove') {
            $pdo->prepare("UPDATE listings SET status = 'removed' WHERE id = ?")->execute([$listingId]);
            $flash = 'Listing removed.';
        } elseif ($action === 'restore') {
            $pdo->prepare("UPDATE listings SET status = 'active' WHERE id = ?")->execute([$listingId]);
            $flash = 'Listing restored.';
        }
    }
}

$search  = trim($_GET['q']      ?? '');
$status  = $_GET['status']      ?? 'active';
$allowed = ['active', 'sold', 'expired', 'removed', 'all'];
if (!in_array($status, $allowed)) $status = 'active';

$where  = $status !== 'all' ? ['l.status = ?'] : [];
$params = $status !== 'all' ? [$status] : [];

if ($search) {
    $where[]  = '(l.title LIKE ? OR u.email LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT l.*, u.first_name, u.last_name, u.email, c.name AS cat_name
     FROM listings l
     JOIN users u ON u.id = l.seller_id
     JOIN categories c ON c.id = l.category_id
     $whereClause
     ORDER BY l.created_at DESC
     LIMIT 50"
);
$stmt->execute($params);
$listings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listings — SafeRoute Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="admin-sidebar">
    <div class="admin-logo"><i class="bi bi-heart-pulse-fill me-2 text-sr-teal"></i>SafeRoute Admin</div>
    <ul class="nav flex-column">
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/users.php"><i class="bi bi-people"></i>Users</a></li>
        <li><a class="nav-link active" href="<?= BASE_URL ?>/admin/listings.php"><i class="bi bi-box-seam"></i>Listings</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/businesses.php"><i class="bi bi-building"></i>Business Verification</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/reports.php"><i class="bi bi-flag"></i>Reports</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/index.php"><i class="bi bi-house"></i>View Site</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i>Log Out</a></li>
    </ul>
</nav>

<div class="admin-topbar"><h5 class="mb-0 fw-bold">Listings</h5></div>

<main class="admin-main">
    <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flash) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <form method="get" class="d-flex gap-2">
            <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
            <input type="search" name="q" class="form-control form-control-sm" placeholder="Search title or email…" value="<?= htmlspecialchars($search) ?>" style="width:240px;">
            <button class="btn-primary-sr px-3">Go</button>
        </form>
        <div class="d-flex gap-1">
            <?php foreach (['active' => 'success', 'removed' => 'danger', 'expired' => 'secondary', 'all' => 'dark'] as $s => $c): ?>
            <a href="?status=<?= $s ?>" class="btn btn-sm btn-outline-<?= $c ?> <?= $status === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="bg-white border rounded-sr overflow-hidden">
        <table class="table table-hover mb-0" style="font-size:.85rem;">
            <thead class="table-light">
                <tr><th>Title</th><th>Seller</th><th>Category</th><th>Price</th><th>Status</th><th>Date</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php if (!$listings): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No listings found.</td></tr>
            <?php endif; ?>
            <?php foreach ($listings as $l): ?>
            <tr>
                <td>
                    <a href="<?= BASE_URL ?>/listing.php?id=<?= $l['id'] ?>" target="_blank" class="text-decoration-none text-sr-teal">
                        <?= htmlspecialchars(mb_strimwidth($l['title'], 0, 40, '…')) ?>
                    </a>
                </td>
                <td><?= htmlspecialchars($l['first_name'] . ' ' . substr($l['last_name'], 0, 1) . '.') ?></td>
                <td class="text-muted"><?= htmlspecialchars($l['cat_name']) ?></td>
                <td>R <?= number_format($l['price'], 2) ?></td>
                <td>
                    <?php $sc = ['active'=>'success','removed'=>'danger','expired'=>'secondary','sold'=>'info'][$l['status']] ?? 'light'; ?>
                    <span class="badge bg-<?= $sc ?>"><?= $l['status'] ?></span>
                </td>
                <td class="text-muted"><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                <td>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="listing_id" value="<?= $l['id'] ?>">
                        <?php if ($l['status'] === 'active'): ?>
                            <button name="action" value="remove" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this listing?')">Remove</button>
                        <?php elseif ($l['status'] === 'removed'): ?>
                            <button name="action" value="restore" class="btn btn-sm btn-outline-success">Restore</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
