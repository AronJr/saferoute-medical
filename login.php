<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare(
            'SELECT u.*, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if (!$user['is_active']) {
                $error = 'Your account has been suspended. Please contact support.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['role']       = $user['role_name'];
                $_SESSION['first_name'] = $user['first_name'];

                $redirect = BASE_URL . '/index.php';
                if ($user['role_name'] === 'admin') {
                    $redirect = BASE_URL . '/admin/index.php';
                }
                header('Location: ' . $redirect);
                exit;
            }
        } else {
            $error = 'Incorrect email or password.';
        }
    } else {
        $error = 'Please enter your email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — SafeRoute Medical</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div style="width:100%;max-width:420px;">

        <div class="text-center mb-4">
            <a href="<?= BASE_URL ?>/index.php" class="site-logo justify-content-center text-decoration-none fs-3">
                <i class="bi bi-heart-pulse-fill"></i> Safe<span>Route</span>
            </a>
            <p class="text-muted mt-1" style="font-size:.9rem;">Medical Equipment Marketplace</p>
        </div>

        <div class="auth-card">
            <h4 class="fw-bold mb-1">Welcome Back</h4>
            <p class="text-muted mb-4" style="font-size:.88rem;">Sign in to your account</p>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-1"></i>Account created! Please sign in.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Email Address</label>
                    <input type="email" name="email" class="form-control" required autofocus
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn-green-sr w-100 py-2">Sign In</button>

                <p class="text-center mt-3 mb-0" style="font-size:.87rem;">
                    Don't have an account? <a href="<?= BASE_URL ?>/register.php">Create one</a>
                </p>
            </form>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
