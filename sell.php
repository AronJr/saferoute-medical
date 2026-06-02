<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SESSION['role'] === 'business_seller') {
    $stmt = $pdo->prepare('SELECT verification_status FROM business_profiles WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $biz = $stmt->fetch();
    if (!$biz || $biz['verification_status'] !== 'approved') {
        require_once __DIR__ . '/includes/header.php';
        echo '<div class="container-xl py-5"><div class="alert-medical"><i class="bi bi-clock me-2"></i>Your business account is pending admin verification. You can post listings once approved.</div></div>';
        require_once __DIR__ . '/includes/footer.php';
        exit;
    }
}

$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']          ?? '');
    $description = trim($_POST['description']    ?? '');
    $catId       = (int) ($_POST['category_id']  ?? 0);
    $condition   = $_POST['condition_type']       ?? '';
    $price       = (float) ($_POST['price']       ?? 0);
    $negotiable  = isset($_POST['negotiable']) ? 1 : 0;
    $quantity    = max(1, (int) ($_POST['quantity'] ?? 1));
    $province    = trim($_POST['province']        ?? '');
    $city        = trim($_POST['city']            ?? '');
    $expiryDate  = trim($_POST['expiration_date'] ?? '');

    if (!$title)                                $errors[] = 'Title is required.';
    if (strlen($title) > 200)                   $errors[] = 'Title must be under 200 characters.';
    if (!$description)                          $errors[] = 'Description is required.';
    if (!$catId)                                $errors[] = 'Category is required.';
    if (!in_array($condition, ['new','like_new','good','fair'])) $errors[] = 'Condition is required.';
    if ($price <= 0)                            $errors[] = 'Price must be greater than zero.';

    $catRow = null;
    if ($catId) {
        $cs = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $cs->execute([$catId]);
        $catRow = $cs->fetch();
    }
    if ($catRow && $catRow['is_consumable'] && !$expiryDate) {
        $errors[] = 'Expiry date is required for consumable items.';
    }
    if ($expiryDate && strtotime($expiryDate) <= time()) {
        $errors[] = 'Expiry date must be in the future.';
    }

    $savedImages = [];
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 5 * 1024 * 1024;
        $fileCount = count($_FILES['images']['name']);

        for ($i = 0; $i < min($fileCount, MAX_IMAGES_PER_LISTING); $i++) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
            if ($_FILES['images']['size'][$i] > $maxSize) {
                $errors[] = 'Image ' . ($i + 1) . ' exceeds the 5 MB size limit.';
                continue;
            }
            $tmpFile = $_FILES['images']['tmp_name'][$i];
            $mime    = mime_content_type($tmpFile);
            if (!in_array($mime, $allowed)) {
                $errors[] = 'Image ' . ($i + 1) . ' must be JPEG, PNG, or WebP.';
                continue;
            }
            $ext      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
            move_uploaded_file($tmpFile, UPLOAD_DIR . $filename);
            $savedImages[] = $filename;
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO listings (seller_id, category_id, title, description, condition_type, price, negotiable, quantity, province, city, expiration_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'], $catId, $title, $description, $condition,
            $price, $negotiable, $quantity,
            $province ?: null, $city ?: null,
            $expiryDate ?: null
        ]);
        $listingId = (int) $pdo->lastInsertId();

        foreach ($savedImages as $idx => $fname) {
            $is = $pdo->prepare('INSERT INTO listing_images (listing_id, filename, is_primary, sort_order) VALUES (?, ?, ?, ?)');
            $is->execute([$listingId, $fname, $idx === 0 ? 1 : 0, $idx]);
        }

        header('Location: ' . BASE_URL . '/listing.php?id=' . $listingId . '&posted=1');
        exit;
    }
}

$pageTitle = 'Post a Listing — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item active">Post a Listing</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4" style="max-width:780px;">
    <h1 class="section-title mb-4">Post Your Equipment</h1>

    <?php if ($errors): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="post" action="" enctype="multipart/form-data" novalidate>
        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Listing Details</h6>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.87rem;">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" maxlength="200" required
                       placeholder="e.g. Philips IntelliVue MX450 Patient Monitor"
                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Category <span class="text-danger">*</span></label>
                    <select name="category_id" id="category_id" class="form-select" required>
                        <option value="">— Select Category —</option>
                        <?php foreach ($cats as $cat): ?>
                        <option value="<?= $cat['id'] ?>"
                                data-consumable="<?= $cat['is_consumable'] ?>"
                                <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?> <?= $cat['is_consumable'] ? '(Consumable)' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Condition <span class="text-danger">*</span></label>
                    <select name="condition_type" class="form-select" required>
                        <option value="">— Select —</option>
                        <option value="new"      <?= (($_POST['condition_type'] ?? '') === 'new')      ? 'selected' : '' ?>>New</option>
                        <option value="like_new" <?= (($_POST['condition_type'] ?? '') === 'like_new') ? 'selected' : '' ?>>Like New</option>
                        <option value="good"     <?= (($_POST['condition_type'] ?? '') === 'good')     ? 'selected' : '' ?>>Good</option>
                        <option value="fair"     <?= (($_POST['condition_type'] ?? '') === 'fair')     ? 'selected' : '' ?>>Fair</option>
                    </select>
                </div>
            </div>

            <!-- Expiry date (shown only for consumable categories) -->
            <div class="mb-3 <?= empty($_POST['expiration_date']) ? 'd-none' : '' ?>" id="expiry-row">
                <label class="form-label fw-semibold" style="font-size:.87rem;">
                    <i class="bi bi-calendar-check me-1 text-sr-teal"></i>
                    Expiry Date <span class="text-danger">*</span>
                </label>
                <input type="date" name="expiration_date" class="form-control"
                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                       value="<?= htmlspecialchars($_POST['expiration_date'] ?? '') ?>">
                <div class="form-text">Required for consumable/perishable items.</div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.87rem;">Description <span class="text-danger">*</span></label>
                <textarea name="description" class="form-control" rows="5" required
                          placeholder="Describe the equipment, its history, specifications, included accessories, reason for selling…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Pricing & Quantity</h6>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Price (ZAR) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">R</span>
                        <input type="number" name="price" class="form-control" min="1" step="0.01" required
                               value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="1" value="<?= (int) ($_POST['quantity'] ?? 1) ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="negotiable" id="negotiable"
                               <?= isset($_POST['negotiable']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="negotiable" style="font-size:.87rem;">Negotiable</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Location</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Province</label>
                    <select name="province" class="form-select">
                        <option value="">— Select —</option>
                        <?php
                        $provinces = ['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'];
                        $selProv = $_POST['province'] ?? '';
                        foreach ($provinces as $p) echo '<option value="' . $p . '"' . ($selProv === $p ? ' selected' : '') . '>' . $p . '</option>';
                        ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">City</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Photos <span class="text-muted fw-normal">(up to 5, max 5 MB each)</span></h6>
            <input type="file" name="images[]" id="listing_images" class="form-control mb-2"
                   accept="image/jpeg,image/png,image/webp" multiple>
            <div id="image-preview" class="d-flex flex-wrap mt-2"></div>
            <div class="form-text">First image will be the main/cover photo. JPEG, PNG, or WebP only.</div>
        </div>

        <div class="d-flex gap-3">
            <button type="submit" class="btn-green-sr px-4 py-2">Publish Listing</button>
            <a href="<?= $base ?>/index.php" class="btn-outline-sr px-4 py-2">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
