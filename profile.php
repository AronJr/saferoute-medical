<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid   = (int) $_SESSION['user_id'];
$flash = '';
$errors = [];

$userStmt = $pdo->prepare(
    'SELECT u.*, r.name AS role_name, bp.id AS biz_profile_id, bp.business_name,
            bp.registration_number, bp.vat_number, bp.description AS biz_desc,
            bp.website, bp.verification_status
     FROM users u JOIN roles r ON r.id = u.role_id
     LEFT JOIN business_profiles bp ON bp.user_id = u.id
     WHERE u.id = ?'
);
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section = $_POST['section'] ?? '';

    if ($section === 'avatar') {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowed  = ['image/jpeg', 'image/png', 'image/webp'];
            $maxSize  = 3 * 1024 * 1024;
            $mime     = mime_content_type($_FILES['avatar']['tmp_name']);
            if (!in_array($mime, $allowed)) {
                $errors[] = 'Photo must be JPEG, PNG, or WebP.';
            } elseif ($_FILES['avatar']['size'] > $maxSize) {
                $errors[] = 'Photo must be under 3 MB.';
            } else {
                $ext      = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime];
                $filename = 'avatar_' . $uid . '_' . time() . '.' . $ext;
                $destDir  = __DIR__ . '/uploads/avatars/';
                // Remove old avatar file if it exists
                if ($user['avatar']) {
                    @unlink($destDir . $user['avatar']);
                }
                move_uploaded_file($_FILES['avatar']['tmp_name'], $destDir . $filename);
                $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$filename, $uid]);
                $_SESSION['avatar'] = $filename;
                $flash = 'Profile photo updated.';
                $userStmt->execute([$uid]);
                $user = $userStmt->fetch();
            }
        } elseif (isset($_POST['remove_avatar'])) {
            if ($user['avatar']) {
                @unlink(__DIR__ . '/uploads/avatars/' . $user['avatar']);
            }
            $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ?')->execute([$uid]);
            $_SESSION['avatar'] = null;
            $flash = 'Profile photo removed.';
            $userStmt->execute([$uid]);
            $user = $userStmt->fetch();
        }
    }

    if ($section === 'personal') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name']  ?? '');
        $phone     = trim($_POST['phone']      ?? '');
        $province  = trim($_POST['province']   ?? '');
        $city      = trim($_POST['city']       ?? '');

        if (!$firstName) $errors[] = 'First name is required.';
        if (!$lastName)  $errors[] = 'Last name is required.';

        if (!$errors) {
            $pdo->prepare('UPDATE users SET first_name=?, last_name=?, phone=?, province=?, city=? WHERE id=?')
                ->execute([$firstName, $lastName, $phone ?: null, $province ?: null, $city ?: null, $uid]);
            $_SESSION['first_name'] = $firstName;
            $flash = 'Profile updated.';
            $userStmt->execute([$uid]);
            $user = $userStmt->fetch();
        }
    }

    if ($section === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
        if ($new !== $confirm) $errors[] = 'New passwords do not match.';

        if (!$errors) {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $uid]);
            $flash = 'Password changed successfully.';
        }
    }

    if ($section === 'apply_business' && !$user['biz_profile_id'] && $user['role_name'] === 'individual_seller') {
        $bizName = trim($_POST['business_name']  ?? '');
        $bizReg  = trim($_POST['reg_number']     ?? '');

        if (!$bizName) $errors[] = 'Business name is required.';
        if (!$errors) {
            $pdo->prepare('INSERT INTO business_profiles (user_id, business_name, registration_number, verification_status) VALUES (?,?,?,?)')
                ->execute([$uid, $bizName, $bizReg ?: null, 'pending']);
            $bizRoleId = $pdo->query("SELECT id FROM roles WHERE name='business_seller' LIMIT 1")->fetchColumn();
            $pdo->prepare('UPDATE users SET role_id=? WHERE id=?')->execute([$bizRoleId, $uid]);
            $_SESSION['role'] = 'business_seller';
            $flash = 'Business application submitted. An admin will review it shortly.';
            $userStmt->execute([$uid]);
            $user = $userStmt->fetch();
        }
    }

    if ($section === 'business' && $user['biz_profile_id']) {
        $bizName = trim($_POST['business_name']      ?? '');
        $bizReg  = trim($_POST['reg_number']         ?? '');
        $bizVat  = trim($_POST['vat_number']         ?? '');
        $bizDesc = trim($_POST['biz_desc']           ?? '');
        $bizWeb  = trim($_POST['website']            ?? '');

        if (!$bizName) $errors[] = 'Business name is required.';
        if (!$errors) {
            $pdo->prepare('UPDATE business_profiles SET business_name=?, registration_number=?, vat_number=?, description=?, website=? WHERE user_id=?')
                ->execute([$bizName, $bizReg ?: null, $bizVat ?: null, $bizDesc ?: null, $bizWeb ?: null, $uid]);
            $flash = 'Business profile updated.';
            $userStmt->execute([$uid]);
            $user = $userStmt->fetch();
        }
    }
}

$provinces = ['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'];
$pageTitle = 'My Profile — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= $base ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">My Profile</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4" style="max-width:760px;">
    <h1 class="section-title mb-4">My Profile</h1>

    <!-- Avatar Card -->
    <div class="bg-white border rounded-sr p-4 mb-4">
        <h6 class="fw-bold mb-3">Profile Photo</h6>
        <div class="d-flex align-items-center gap-4 flex-wrap">
            <!-- Current avatar display -->
            <?php if ($user['avatar']): ?>
                <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>"
                     alt="Profile photo"
                     id="avatar-preview"
                     style="width:90px;height:90px;object-fit:cover;border-radius:50%;border:3px solid var(--sr-border);">
            <?php else: ?>
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold"
                     id="avatar-initials"
                     style="width:90px;height:90px;background:var(--sr-teal);font-size:2rem;flex-shrink:0;">
                    <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
                </div>
                <img src="" id="avatar-preview" style="width:90px;height:90px;object-fit:cover;border-radius:50%;border:3px solid var(--sr-border);display:none;">
            <?php endif; ?>

            <div class="flex-grow-1">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="section" value="avatar">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Upload New Photo</label>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <input type="file" name="avatar" id="avatar-input" class="form-control form-control-sm"
                               accept="image/jpeg,image/png,image/webp" style="max-width:280px;">
                        <button type="submit" class="btn-primary-sr px-3" style="white-space:nowrap;">Save Photo</button>
                    </div>
                    <div class="form-text">JPEG, PNG or WebP · Max 3 MB</div>
                </form>

                <?php if ($user['avatar']): ?>
                <form method="post" class="mt-2">
                    <input type="hidden" name="section" value="avatar">
                    <input type="hidden" name="remove_avatar" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-danger"
                            onclick="return confirm('Remove your profile photo?')">Remove Photo</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flash) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($errors): ?>
    <div class="alert alert-danger alert-dismissible fade show"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- Personal Info -->
    <div class="bg-white border rounded-sr p-4 mb-4">
        <h6 class="fw-bold mb-3">Personal Information</h6>
        <form method="post">
            <input type="hidden" name="section" value="personal">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">First Name</label>
                    <input type="text" name="first_name" class="form-control" required value="<?= htmlspecialchars($user['first_name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Last Name</label>
                    <input type="text" name="last_name" class="form-control" required value="<?= htmlspecialchars($user['last_name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Email</label>
                    <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                    <div class="form-text">Email cannot be changed.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Phone</label>
                    <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Province</label>
                    <select name="province" class="form-select">
                        <option value="">— Select —</option>
                        <?php foreach ($provinces as $p): ?>
                        <option value="<?= $p ?>" <?= ($user['province'] ?? '') === $p ? 'selected' : '' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">City</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn-primary-sr mt-3">Save Changes</button>
        </form>
    </div>

    <!-- Business Profile (only for business sellers) -->
    <?php if ($user['biz_profile_id']): ?>
    <div class="bg-white border rounded-sr p-4 mb-4">
        <div class="d-flex justify-content-between mb-3">
            <h6 class="fw-bold mb-0">Business Profile</h6>
            <?php $vs = $user['verification_status']; $vc = ['pending'=>'warning','approved'=>'success','rejected'=>'danger'][$vs] ?? 'secondary'; ?>
            <span class="badge bg-<?= $vc ?>"><?= ucfirst($vs) ?></span>
        </div>
        <?php if ($vs === 'pending'): ?>
        <div class="alert-medical mb-3" style="font-size:.82rem;"><i class="bi bi-clock me-1"></i>Your business is pending admin review. You can post listings once approved.</div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="section" value="business">
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Business Name</label>
                    <input type="text" name="business_name" class="form-control" required value="<?= htmlspecialchars($user['business_name'] ?? '') ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Registration Number</label>
                    <input type="text" name="reg_number" class="form-control" value="<?= htmlspecialchars($user['registration_number'] ?? '') ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">VAT Number</label>
                    <input type="text" name="vat_number" class="form-control" value="<?= htmlspecialchars($user['vat_number'] ?? '') ?>">
                </div>
                <div class="col-md-7">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Website</label>
                    <input type="url" name="website" class="form-control" placeholder="https://" value="<?= htmlspecialchars($user['website'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Business Description</label>
                    <textarea name="biz_desc" class="form-control" rows="3"><?= htmlspecialchars($user['biz_desc'] ?? '') ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn-primary-sr mt-3">Update Business Profile</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Apply for Business Verification (individual sellers only) -->
    <?php if ($user['role_name'] === 'individual_seller' && !$user['biz_profile_id']): ?>
    <div class="bg-white border rounded-sr p-4 mb-4">
        <h6 class="fw-bold mb-1">Apply for Business Verification</h6>
        <p class="text-muted mb-3" style="font-size:.85rem;">Upgrade to a verified business seller to get a verification badge and appear on the Verified Sellers page. An admin will review your application.</p>
        <form method="post">
            <input type="hidden" name="section" value="apply_business">
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Business Name <span class="text-danger">*</span></label>
                    <input type="text" name="business_name" class="form-control" required placeholder="e.g. Simbine Medical Supplies">
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Registration Number</label>
                    <input type="text" name="reg_number" class="form-control" placeholder="Optional">
                </div>
            </div>
            <button type="submit" class="btn-primary-sr mt-3">Submit Application</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Change Password -->
    <div class="bg-white border rounded-sr p-4 mb-4">
        <h6 class="fw-bold mb-3">Change Password</h6>
        <form method="post">
            <input type="hidden" name="section" value="password">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">New Password</label>
                    <input type="password" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn-primary-sr mt-3">Change Password</button>
        </form>
    </div>

    <!-- Account Info (read-only) -->
    <div class="bg-white border rounded-sr p-4">
        <h6 class="fw-bold mb-3">Account Details</h6>
        <div class="row g-2" style="font-size:.87rem;">
            <div class="col-6 text-muted">Account Type</div>
            <div class="col-6"><?= ucwords(str_replace('_', ' ', $user['role_name'])) ?></div>
            <div class="col-6 text-muted">Member Since</div>
            <div class="col-6"><?= date('d F Y', strtotime($user['created_at'])) ?></div>
            <div class="col-6 text-muted">Account Status</div>
            <div class="col-6"><span class="badge bg-<?= $user['is_active'] ? 'success' : 'danger' ?>"><?= $user['is_active'] ? 'Active' : 'Suspended' ?></span></div>
        </div>
    </div>
</div>

<script>
document.getElementById('avatar-input').addEventListener('change', function () {
    var file = this.files[0];
    if (!file) return;
    var preview  = document.getElementById('avatar-preview');
    var initials = document.getElementById('avatar-initials');
    var reader   = new FileReader();
    reader.onload = function (e) {
        preview.src = e.target.result;
        preview.style.display = 'block';
        if (initials) initials.style.display = 'none';
    };
    reader.readAsDataURL(file);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
