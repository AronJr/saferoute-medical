<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = (int) ($_POST['user_id'] ?? 0);
    $action   = $_POST['action'] ?? '';

    if ($targetId && $targetId !== (int) $_SESSION['user_id']) {
        if ($action === 'suspend') {
            $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$targetId]);
            $flash = 'User suspended.';
        } elseif ($action === 'activate') {
            $pdo->prepare('UPDATE users SET is_active = 1 WHERE id = ?')->execute([$targetId]);
            $flash = 'User activated.';
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
            $flash = 'User deleted.';
        } elseif ($action === 'make_admin') {
            $pdo->prepare("UPDATE users SET role_id = (SELECT id FROM roles WHERE name = 'admin') WHERE id = ?")->execute([$targetId]);
            $flash = 'User promoted to admin.';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($search) {
    $where = 'WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?';
    $params = ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%'];
}

$stmt = $pdo->prepare(
    "SELECT u.*, r.name AS role_name FROM users u
     JOIN roles r ON r.id = u.role_id
     $where
     ORDER BY u.created_at DESC"
);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — SafeRoute Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="admin-sidebar">
    <div class="admin-logo"><i class="bi bi-heart-pulse-fill me-2 text-sr-teal"></i>SafeRoute Admin</div>
    <ul class="nav flex-column">
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
        <li><a class="nav-link active" href="<?= BASE_URL ?>/admin/users.php"><i class="bi bi-people"></i>Users</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/listings.php"><i class="bi bi-box-seam"></i>Listings</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/businesses.php"><i class="bi bi-building"></i>Business Verification</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/admin/reports.php"><i class="bi bi-flag"></i>Reports</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/index.php"><i class="bi bi-house"></i>View Site</a></li>
        <li><a class="nav-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i>Log Out</a></li>
    </ul>
</nav>

<div class="admin-topbar d-flex justify-content-between align-items-center">
    <h5 class="mb-0 fw-bold">Users</h5>
</div>

<main class="admin-main">
    <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flash) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <form method="get" class="d-flex gap-2 mb-3" style="max-width:400px;">
        <input type="search" name="q" class="form-control form-control-sm" placeholder="Search by name or email…" value="<?= htmlspecialchars($search) ?>">
        <button class="btn-primary-sr px-3">Search</button>
    </form>

    <div class="bg-white border rounded-sr overflow-hidden">
        <table class="table table-hover mb-0" style="font-size:.87rem;">
            <thead class="table-light">
                <tr>
                    <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td class="text-muted"><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
                <td class="text-muted"><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge text-bg-light"><?= str_replace('_', ' ', $u['role_name']) ?></span></td>
                <td class="text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <?php if ($u['is_active']): ?>
                        <span class="badge bg-success">Active</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Suspended</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                    <form method="post" class="d-inline-flex gap-1">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <?php if ($u['is_active']): ?>
                            <button name="action" value="suspend" class="btn btn-sm btn-outline-warning" onclick="return confirm('Suspend this user?')">Suspend</button>
                        <?php else: ?>
                            <button name="action" value="activate" class="btn btn-sm btn-outline-success">Activate</button>
                        <?php endif; ?>
                        <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete this user and all their data?')">Delete</button>
                    </form>
                    <?php else: ?>
                        <span class="text-muted" style="font-size:.78rem;">You</span>
                    <?php endif; ?>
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
