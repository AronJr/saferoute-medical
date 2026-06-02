<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$errors = [];
$success = '';
$type = $_GET['type'] ?? 'individual';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName  = trim($_POST['first_name']   ?? '');
    $lastName   = trim($_POST['last_name']    ?? '');
    $email      = trim($_POST['email']        ?? '');
    $password   = $_POST['password']          ?? '';
    $confirm    = $_POST['confirm_password']  ?? '';
    $phone      = trim($_POST['phone']        ?? '');
    $province   = trim($_POST['province']     ?? '');
    $city       = trim($_POST['city']         ?? '');
    $accountType = $_POST['account_type']     ?? 'individual';

    $bizName    = trim($_POST['business_name'] ?? '');
    $bizReg     = trim($_POST['reg_number']    ?? '');

    if (!$firstName)            $errors[] = 'First name is required.';
    if (!$lastName)             $errors[] = 'Last name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if ($accountType === 'business' && !$bizName) $errors[] = 'Business name is required.';

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (!$errors) {
        $roleId = ($accountType === 'business') ? 3 : 2;
        $hash   = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $pdo->prepare(
            'INSERT INTO users (role_id, email, password_hash, first_name, last_name, phone, province, city)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$roleId, $email, $hash, $firstName, $lastName, $phone ?: null, $province ?: null, $city ?: null]);
        $userId = (int) $pdo->lastInsertId();

        if ($accountType === 'business') {
            $stmt = $pdo->prepare(
                'INSERT INTO business_profiles (user_id, business_name, registration_number) VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $bizName, $bizReg ?: null]);
        }

        $_SESSION['user_id']    = $userId;
        $_SESSION['role']       = ($accountType === 'business') ? 'business_seller' : 'individual_seller';
        $_SESSION['first_name'] = $firstName;
        session_regenerate_id(true);

        header('Location: ' . BASE_URL . '/dashboard.php?welcome=1');
        exit;
    }
}

$pageTitle = 'Create Account — SafeRoute Medical';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div style="width:100%;max-width:520px;">

        <div class="text-center mb-4">
            <a href="<?= BASE_URL ?>/index.php" class="site-logo justify-content-center text-decoration-none fs-3">
                <i class="bi bi-heart-pulse-fill"></i> Safe<span>Route</span>
            </a>
            <p class="text-muted mt-1" style="font-size:.9rem;">Medical Equipment Marketplace</p>
        </div>

        <div class="auth-card">
            <h4 class="fw-bold mb-1">Create Your Account</h4>
            <p class="text-muted mb-4" style="font-size:.88rem;">Join South Africa's medical equipment community</p>

            <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Account Type Tabs -->
            <div class="d-flex gap-2 mb-4">
                <button type="button" class="btn flex-fill account-tab <?= ($type !== 'business') ? 'btn-primary-sr' : 'btn-outline-sr' ?>" data-type="individual">
                    <i class="bi bi-person me-1"></i>Individual
                </button>
                <button type="button" class="btn flex-fill account-tab <?= ($type === 'business') ? 'btn-primary-sr' : 'btn-outline-sr' ?>" data-type="business">
                    <i class="bi bi-building me-1"></i>Business
                </button>
            </div>

            <form method="post" action="" novalidate>
                <input type="hidden" name="account_type" id="account_type_field" value="<?= htmlspecialchars($type) ?>">

                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">First Name</label>
                        <input type="text" name="first_name" class="form-control" required
                               value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">Last Name</label>
                        <input type="text" name="last_name" class="form-control" required
                               value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">Email Address</label>
                        <input type="email" name="email" class="form-control" required
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>

                    <!-- Business fields -->
                    <div class="col-12 business-only <?= ($type !== 'business') ? 'd-none' : '' ?>">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">Business Name</label>
                        <input type="text" name="business_name" class="form-control"
                               value="<?= htmlspecialchars($_POST['business_name'] ?? '') ?>">
                    </div>
                    <div class="col-12 business-only <?= ($type !== 'business') ? 'd-none' : '' ?>">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">Company Registration No. <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="reg_number" class="form-control"
                               value="<?= htmlspecialchars($_POST['reg_number'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">Province</label>
                        <select name="province" class="form-select">
                            <option value="">— Select —</option>
                            <?php
                            $provinces = ['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'];
                            $selProv = $_POST['province'] ?? '';
                            foreach ($provinces as $p) {
                                echo '<option value="' . $p . '"' . ($selProv === $p ? ' selected' : '') . '>' . $p . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">City</label>
                        <input type="text" name="city" class="form-control"
                               value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">Password</label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                        <div class="form-text">Minimum 8 characters</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.87rem;">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>

                <div class="alert-medical mt-4" style="font-size:.82rem;">
                    <i class="bi bi-info-circle me-1"></i>
                    <?php if ($type === 'business'): ?>
                        Business accounts require admin verification before you can post listings.
                    <?php else: ?>
                        Individual sellers can list personal-use medical equipment immediately after registration.
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-green-sr w-100 mt-3 py-2">
                    Create Account
                </button>

                <p class="text-center mt-3 mb-0" style="font-size:.87rem;">
                    Already have an account? <a href="<?= BASE_URL ?>/login.php">Sign in</a>
                </p>
            </form>
        </div>

    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.account-tab').forEach(function(btn){
    btn.addEventListener('click', function(){
        var type = this.dataset.type;
        document.getElementById('account_type_field').value = type;
        document.querySelectorAll('.account-tab').forEach(function(b){
            b.className = b.className.replace('btn-primary-sr','btn-outline-sr');
        });
        this.className = this.className.replace('btn-outline-sr','btn-primary-sr');
        document.querySelectorAll('.business-only').forEach(function(el){
            el.classList.toggle('d-none', type !== 'business');
        });
        document.querySelector('.alert-medical').innerHTML = type === 'business'
            ? '<i class="bi bi-info-circle me-1"></i>Business accounts require admin verification before you can post listings.'
            : '<i class="bi bi-info-circle me-1"></i>Individual sellers can list personal-use medical equipment immediately after registration.';
    });
});
</script>
</body>
</html>
