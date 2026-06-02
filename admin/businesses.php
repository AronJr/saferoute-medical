<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bizId  = (int) ($_POST['biz_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($bizId && in_array($action, ['approve', 'reject'])) {
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        $stmt = $pdo->prepare(
            'UPDATE business_profiles SET verification_status = ?, verified_at = NOW(), verified_by = ? WHERE id = ?'
        );
        $stmt->execute([$status, $_SESSION['user_id'], $bizId]);

        if ($action === 'approve') {
            $stmt = $pdo->prepare(
                'UPDATE users SET role_id = (SELECT id FROM roles WHERE name = "business_seller")
                 WHERE id = (SELECT user_id FROM business_profiles WHERE id = ?)'
            );
            $stmt->execute([$bizId]);
        }
        $flash = 'Business ' . $status . '.';
    }
}

$filter = $_GET['filter'] ?? 'pending';
$allowed = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

$where = $filter !== 'all' ? 'WHERE bp.verification_status = ?' : '';
$params = $filter !== 'all' ? [$filter] : [];

$stmt = $pdo->prepare(
    "SELECT bp.*, u.first_name, u.last_name, u.email, u.created_at AS member_since
     FROM business_profiles bp
     JOIN users u ON u.id = bp.user_id
     $where
     ORDER BY bp.created_at DESC"
);
$stmt->execute($params);
$businesses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Verification — SafeRoute Admin</title>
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
        <li><a class="nav-link active" href="<?= BASE_URL ?>/admin/businesses.php"><i class="bi bi-building"></i>Business Verification</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/reports.php"><i class="bi bi-flag"></i>Reports</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/index.php"><i class="bi bi-house"></i>View Site</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i>Log Out</a></li>
    </ul>
</nav>

<div class="admin-topbar d-flex justify-content-between align-items-center">
    <h5 class="mb-0 fw-bold">Business Verification</h5>
</div>

<main class="admin-main">
    <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flash) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="d-flex gap-2 mb-3">
        <?php foreach (['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'all' => 'secondary'] as $f => $color): ?>
        <a href="?filter=<?= $f ?>" class="btn btn-sm btn-outline-<?= $color ?> <?= $filter === $f ? 'active' : '' ?>">
            <?= ucfirst($f) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (!$businesses): ?>
    <div class="alert-medical">No <?= $filter ?> business applications.</div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($businesses as $biz): ?>
        <div class="col-lg-6">
            <div class="bg-white border rounded-sr p-3">
                <div class="d-flex justify-content-between mb-2">
                    <h6 class="fw-bold mb-0"><?= htmlspecialchars($biz['business_name']) ?></h6>
                    <?php
                    $badgeMap = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
                    $bc = $badgeMap[$biz['verification_status']] ?? 'secondary';
                    ?>
                    <span class="badge bg-<?= $bc ?>"><?= $biz['verification_status'] ?></span>
                </div>
                <p class="text-muted mb-2" style="font-size:.83rem;">
                    <i class="bi bi-person me-1"></i><?= htmlspecialchars($biz['first_name'] . ' ' . $biz['last_name']) ?><br>
                    <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($biz['email']) ?><br>
                    <?php if ($biz['registration_number']): ?>
                        <i class="bi bi-file-text me-1"></i>Reg No: <?= htmlspecialchars($biz['registration_number']) ?>
                    <?php endif; ?>
                </p>
                <?php if ($biz['description']): ?>
                    <p style="font-size:.83rem;" class="mb-2"><?= htmlspecialchars(mb_strimwidth($biz['description'], 0, 160, '…')) ?></p>
                <?php endif; ?>
                <?php if ($biz['verification_status'] === 'pending'): ?>
                <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="biz_id" value="<?= $biz['id'] ?>">
                    <button name="action" value="approve" class="btn btn-success btn-sm">
                        <i class="bi bi-check-circle me-1"></i>Approve
                    </button>
                    <button name="action" value="reject" class="btn btn-danger btn-sm" onclick="return confirm('Reject this business?')">
                        <i class="bi bi-x-circle me-1"></i>Reject
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
