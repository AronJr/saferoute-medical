<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/db.php';
}
$base       = BASE_URL;
$isLoggedIn = isset($_SESSION['user_id']);
$userRole   = $_SESSION['role']   ?? '';
$userName   = $_SESSION['first_name'] ?? '';

$unreadCount = 0;
$userAvatar  = null;
if ($isLoggedIn && isset($pdo)) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0');
    $stmt->execute([$_SESSION['user_id']]);
    $unreadCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $userAvatar = $stmt->fetchColumn() ?: null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? SITE_NAME) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>
<body>

<!-- Top Bar -->
<div class="topbar d-none d-md-block">
    <div class="container-xl d-flex justify-content-between">
        <span><i class="bi bi-geo-alt-fill me-1"></i>Serving South Africa's healthcare sector</span>
        <span>
            <a href="<?= $base ?>/page.php?slug=about">About</a> &nbsp;|&nbsp;
            <a href="<?= $base ?>/page.php?slug=safety">Buyer Safety Tips</a> &nbsp;|&nbsp;
            <a href="<?= $base ?>/contact.php">Contact</a>
        </span>
    </div>
</div>

<!-- Main Header -->
<header class="site-header">
    <div class="container-xl d-flex align-items-center gap-2">

        <a href="<?= $base ?>/index.php" class="site-logo text-decoration-none me-2">
            <i class="bi bi-heart-pulse-fill"></i>
            Safe<span>Route</span>
        </a>

        <form class="search-wrapper d-none d-md-flex" action="<?= $base ?>/products.php" method="get">
            <div class="input-group">
                <input
                    type="search"
                    name="q"
                    class="form-control"
                    placeholder="Search medical equipment…"
                    value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                    autocomplete="off">
                <button class="btn-search" type="submit"><i class="bi bi-search"></i></button>
            </div>
        </form>

        <div class="header-actions ms-auto">
            <?php if ($isLoggedIn): ?>
                <a href="<?= $base ?>/messages.php" class="icon-btn" title="Messages">
                    <i class="bi bi-chat-dots"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge rounded-pill"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= $base ?>/wishlist.php" class="icon-btn" title="Wishlist">
                    <i class="bi bi-heart"></i>
                </a>
                <div class="dropdown">
                    <button class="icon-btn dropdown-toggle border-0 bg-transparent p-0" data-bs-toggle="dropdown" style="width:36px;height:36px;border-radius:50%;overflow:hidden;">
                        <?php if ($userAvatar): ?>
                            <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($userAvatar) ?>"
                                 style="width:36px;height:36px;object-fit:cover;border-radius:50%;border:2px solid var(--sr-border);" alt="avatar">
                        <?php else: ?>
                            <i class="bi bi-person-circle" style="font-size:1.5rem;"></i>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><h6 class="dropdown-header"><?= htmlspecialchars($userName) ?></h6></li>
                        <li><a class="dropdown-item" href="<?= $base ?>/dashboard.php"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
                        <li><a class="dropdown-item" href="<?= $base ?>/my-listings.php"><i class="bi bi-box-seam me-2"></i>My Listings</a></li>
                        <li><a class="dropdown-item" href="<?= $base ?>/my-orders.php"><i class="bi bi-bag-check me-2"></i>My Orders</a></li>
                        <li><a class="dropdown-item" href="<?= $base ?>/profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <?php if ($userRole === 'admin'): ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= $base ?>/admin/index.php"><i class="bi bi-shield-lock me-2"></i>Admin Panel</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= $base ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Log Out</a></li>
                    </ul>
                </div>
                <a href="<?= $base ?>/sell.php" class="btn-sell">+ Sell</a>
            <?php else: ?>
                <a href="<?= $base ?>/login.php" class="btn btn-outline-secondary btn-sm">Log In</a>
                <a href="<?= $base ?>/register.php" class="btn-sell">Register</a>
            <?php endif; ?>
        </div>

    </div>
</header>

<!-- Category Nav -->
<nav class="main-nav">
    <div class="container-xl">
        <ul class="nav flex-nowrap">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" data-bs-strategy="fixed" data-bs-offset="0,4">
                    <i class="bi bi-grid-3x3-gap me-1"></i>All Categories
                </a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=diagnostic-equipment"><i class="bi bi-heart-pulse me-2 text-sr-teal"></i>Diagnostic Equipment</a></li>
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=surgical-instruments"><i class="bi bi-scissors me-2 text-sr-teal"></i>Surgical Instruments</a></li>
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=mobility-rehabilitation"><i class="bi bi-person-wheelchair me-2 text-sr-teal"></i>Mobility & Rehabilitation</a></li>
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=hospital-beds-furniture"><i class="bi bi-hospital me-2 text-sr-teal"></i>Hospital Beds & Furniture</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=consumables-supplies"><i class="bi bi-droplet me-2 text-sr-teal"></i>Consumables & Supplies</a></li>
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=imaging-equipment"><i class="bi bi-camera me-2 text-sr-teal"></i>Imaging Equipment</a></li>
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=laboratory-equipment"><i class="bi bi-flask me-2 text-sr-teal"></i>Laboratory Equipment</a></li>
                    <li><a class="dropdown-item" href="<?= $base ?>/products.php?cat=ppe-safety"><i class="bi bi-shield-check me-2 text-sr-teal"></i>PPE & Safety</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '') ?>" href="<?= $base ?>/index.php">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>/products.php">Browse All</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>/products.php?sort=newest">New Listings</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>/products.php?condition=new">New Condition</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>/sellers.php">Verified Sellers</a></li>
        </ul>
    </div>
</nav>
