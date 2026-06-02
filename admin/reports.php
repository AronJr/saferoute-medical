<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportId = (int) ($_POST['report_id'] ?? 0);
    $action   = $_POST['action'] ?? '';
    if ($reportId && in_array($action, ['resolved', 'dismissed'])) {
        $pdo->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute([$action, $reportId]);
        $flash = 'Report marked as ' . $action . '.';
    }
}

$stmt = $pdo->query(
    'SELECT r.*, u.first_name AS reporter_name,
            l.title AS listing_title, l.id AS listing_id
     FROM reports r
     JOIN users u ON u.id = r.reporter_id
     LEFT JOIN listings l ON l.id = r.listing_id
     ORDER BY r.status ASC, r.created_at DESC'
);
$reports = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — SafeRoute Admin</title>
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
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/listings.php"><i class="bi bi-box-seam"></i>Listings</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/businesses.php"><i class="bi bi-building"></i>Business Verification</a></li>
        <li><a class="nav-link active" href="<?= BASE_URL ?>/admin/reports.php"><i class="bi bi-flag"></i>Reports</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/index.php"><i class="bi bi-house"></i>View Site</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i>Log Out</a></li>
    </ul>
</nav>

<div class="admin-topbar"><h5 class="mb-0 fw-bold">Reports</h5></div>

<main class="admin-main">
    <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flash) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (!$reports): ?>
        <div class="alert-medical">No reports filed.</div>
    <?php else: ?>
    <div class="bg-white border rounded-sr overflow-hidden">
        <table class="table table-hover mb-0" style="font-size:.85rem;">
            <thead class="table-light">
                <tr><th>Reporter</th><th>Listing</th><th>Reason</th><th>Status</th><th>Date</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $rpt): ?>
            <tr>
                <td><?= htmlspecialchars($rpt['reporter_name']) ?></td>
                <td>
                    <?php if ($rpt['listing_id']): ?>
                        <a href="<?= BASE_URL ?>/listing.php?id=<?= $rpt['listing_id'] ?>" target="_blank" class="text-sr-teal">
                            <?= htmlspecialchars(mb_strimwidth($rpt['listing_title'] ?? 'Deleted', 0, 35, '…')) ?>
                        </a>
                    <?php else: ?>
                        <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($rpt['reason']) ?></td>
                <td>
                    <?php $sc = ['open'=>'danger','resolved'=>'success','dismissed'=>'secondary'][$rpt['status']] ?? 'light'; ?>
                    <span class="badge bg-<?= $sc ?>"><?= $rpt['status'] ?></span>
                </td>
                <td class="text-muted"><?= date('d M Y', strtotime($rpt['created_at'])) ?></td>
                <td>
                    <?php if ($rpt['status'] === 'open'): ?>
                    <form method="post" class="d-inline-flex gap-1">
                        <input type="hidden" name="report_id" value="<?= $rpt['id'] ?>">
                        <button name="action" value="resolved"  class="btn btn-sm btn-success">Resolve</button>
                        <button name="action" value="dismissed" class="btn btn-sm btn-outline-secondary">Dismiss</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
