<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid       = (int) $_SESSION['user_id'];
$listingId = (int) ($_GET['id'] ?? 0);

if ($listingId < 1) { header('Location: ' . BASE_URL . '/my-listings.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT l.*, c.is_consumable FROM listings l
     JOIN categories c ON c.id = l.category_id
     WHERE l.id = ? AND l.seller_id = ?'
);
$stmt->execute([$listingId, $uid]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: ' . BASE_URL . '/my-listings.php');
    exit;
}

$cats   = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$images = $pdo->prepare('SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, sort_order ASC');
$images->execute([$listingId]);
$existingImages = $images->fetchAll();

$errors = [];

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

    if (!$title)  $errors[] = 'Title is required.';
    if (!$catId)  $errors[] = 'Category is required.';
    if (!in_array($condition, ['new','like_new','good','fair'])) $errors[] = 'Condition is required.';
    if ($price <= 0) $errors[] = 'Price must be greater than zero.';

    $catRow = null;
    if ($catId) {
        $cs = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $cs->execute([$catId]);
        $catRow = $cs->fetch();
    }
    if ($catRow && $catRow['is_consumable'] && !$expiryDate) {
        $errors[] = 'Expiry date is required for consumable items.';
    }

    // Delete removed images
    $removeIds = array_filter(array_map('intval', (array) ($_POST['remove_images'] ?? [])));
    foreach ($removeIds as $imgId) {
        $ri = $pdo->prepare('SELECT filename FROM listing_images WHERE id = ? AND listing_id = ?');
        $ri->execute([$imgId, $listingId]);
        $row = $ri->fetch();
        if ($row) {
            @unlink(UPLOAD_DIR . $row['filename']);
            $pdo->prepare('DELETE FROM listing_images WHERE id = ?')->execute([$imgId]);
        }
    }

    // Upload new images
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $allowed = ['image/jpeg','image/png','image/webp'];
        $maxSize = 5 * 1024 * 1024;
        $remaining = MAX_IMAGES_PER_LISTING - count($existingImages) + count($removeIds);
        for ($i = 0; $i < min(count($_FILES['images']['name']), $remaining); $i++) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
            if ($_FILES['images']['size'][$i] > $maxSize) continue;
            $mime = mime_content_type($_FILES['images']['tmp_name'][$i]);
            if (!in_array($mime, $allowed)) continue;
            $ext      = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime];
            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
            move_uploaded_file($_FILES['images']['tmp_name'][$i], UPLOAD_DIR . $filename);
            $pdo->prepare('INSERT INTO listing_images (listing_id, filename, is_primary, sort_order) VALUES (?, ?, 0, 99)')
                ->execute([$listingId, $filename]);
        }
    }

    if (!$errors) {
        $pdo->prepare(
            'UPDATE listings SET category_id=?, title=?, description=?, condition_type=?, price=?,
             negotiable=?, quantity=?, province=?, city=?, expiration_date=? WHERE id=? AND seller_id=?'
        )->execute([
            $catId, $title, $description, $condition, $price, $negotiable, $quantity,
            $province ?: null, $city ?: null, $expiryDate ?: null,
            $listingId, $uid
        ]);

        header('Location: ' . BASE_URL . '/listing.php?id=' . $listingId . '&updated=1');
        exit;
    }

    $listing = array_merge($listing, compact('title','description','catId','condition','price','negotiable','quantity','province','city','expiryDate'));
}

$provinces = ['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'];
$pageTitle = 'Edit Listing — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= $base ?>/my-listings.php">My Listings</a></li>
            <li class="breadcrumb-item active">Edit Listing</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4" style="max-width:780px;">
    <h1 class="section-title mb-4">Edit Listing</h1>

    <?php if ($errors): ?>
    <div class="alert alert-danger alert-dismissible fade show"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" novalidate>
        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Listing Details</h6>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.87rem;">Title</label>
                <input type="text" name="title" class="form-control" required maxlength="200" value="<?= htmlspecialchars($listing['title']) ?>">
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Category</label>
                    <select name="category_id" id="category_id" class="form-select" required>
                        <?php foreach ($cats as $cat): ?>
                        <option value="<?= $cat['id'] ?>" data-consumable="<?= $cat['is_consumable'] ?>"
                            <?= $cat['id'] == $listing['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?> <?= $cat['is_consumable'] ? '(Consumable)' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Condition</label>
                    <select name="condition_type" class="form-select" required>
                        <?php foreach (['new'=>'New','like_new'=>'Like New','good'=>'Good','fair'=>'Fair'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $listing['condition_type'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3 <?= !$listing['is_consumable'] ? 'd-none' : '' ?>" id="expiry-row">
                <label class="form-label fw-semibold" style="font-size:.87rem;"><i class="bi bi-calendar-check me-1 text-sr-teal"></i>Expiry Date</label>
                <input type="date" name="expiration_date" class="form-control"
                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                       value="<?= htmlspecialchars($listing['expiration_date'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.87rem;">Description</label>
                <textarea name="description" class="form-control" rows="5" required><?= htmlspecialchars($listing['description']) ?></textarea>
            </div>
        </div>

        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Pricing & Quantity</h6>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Price (ZAR)</label>
                    <div class="input-group"><span class="input-group-text">R</span>
                    <input type="number" name="price" class="form-control" min="1" step="0.01" value="<?= $listing['price'] ?>"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="1" value="<?= $listing['quantity'] ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="negotiable" id="negotiable" <?= $listing['negotiable'] ? 'checked' : '' ?>>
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
                        <?php foreach ($provinces as $p): ?>
                        <option value="<?= $p ?>" <?= ($listing['province'] ?? '') === $p ? 'selected' : '' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.87rem;">City</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($listing['city'] ?? '') ?>">
                </div>
            </div>
        </div>

        <?php if ($existingImages): ?>
        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Current Photos</h6>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($existingImages as $img): ?>
                <div class="position-relative">
                    <img src="<?= $base ?>/uploads/listings/<?= htmlspecialchars($img['filename']) ?>"
                         style="width:90px;height:70px;object-fit:cover;border-radius:.4rem;border:1px solid #e2e8f0;" alt="">
                    <div class="form-check position-absolute" style="bottom:4px;left:6px;">
                        <input class="form-check-input" type="checkbox" name="remove_images[]"
                               value="<?= $img['id'] ?>" id="rm_<?= $img['id'] ?>">
                        <label class="form-check-label text-white" for="rm_<?= $img['id'] ?>" style="font-size:.72rem;text-shadow:0 1px 2px #000;">Remove</label>
                    </div>
                    <?php if ($img['is_primary']): ?>
                        <span class="position-absolute top-0 start-0 badge bg-success" style="font-size:.65rem;margin:.3rem;">Cover</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="bg-white border rounded-sr p-4 mb-4">
            <h6 class="fw-bold mb-3">Add New Photos</h6>
            <input type="file" name="images[]" id="listing_images" class="form-control mb-2" accept="image/jpeg,image/png,image/webp" multiple>
            <div id="image-preview" class="d-flex flex-wrap mt-2"></div>
        </div>

        <div class="d-flex gap-3">
            <button type="submit" class="btn-green-sr px-4 py-2">Save Changes</button>
            <a href="<?= $base ?>/listing.php?id=<?= $listingId ?>" class="btn-outline-sr px-4 py-2">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
