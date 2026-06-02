<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid       = (int) $_SESSION['user_id'];
$listingId = (int) ($_GET['listing'] ?? 0);
$listing   = null;

if ($listingId) {
    $stmt = $pdo->prepare('SELECT l.id, l.title, l.seller_id FROM listings l WHERE l.id = ? AND l.status = "active"');
    $stmt->execute([$listingId]);
    $listing = $stmt->fetch();
}

if (!$listing) {
    header('Location: ' . BASE_URL . '/products.php');
    exit;
}

if ($listing['seller_id'] === $uid) {
    header('Location: ' . BASE_URL . '/listing.php?id=' . $listingId);
    exit;
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason  = trim($_POST['reason']  ?? '');
    $details = trim($_POST['details'] ?? '');

    if (!$reason) $errors[] = 'Please select a reason.';

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO reports (reporter_id, listing_id, reported_user_id, reason, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$uid, $listingId, $listing['seller_id'], $reason, $details ?: null]);
        $success = true;
    }
}

$reasons = [
    'Expired/unsafe consumable' => 'Expired or unsafe consumable being sold',
    'Counterfeit/fake item'     => 'Suspected counterfeit or fake medical device',
    'Misleading description'    => 'Description does not match the actual product',
    'Prohibited item'           => 'Item is prohibited or requires a special licence',
    'Spam or duplicate'         => 'Spam listing or duplicate post',
    'Fraud/scam'                => 'Suspected fraudulent listing or scam attempt',
    'Other'                     => 'Other (please describe below)',
];

$pageTitle = 'Report Listing — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= $base ?>/listing.php?id=<?= $listingId ?>">Listing</a></li>
            <li class="breadcrumb-item active">Report</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4" style="max-width:580px;">
    <h1 class="section-title mb-1">Report a Listing</h1>
    <p class="text-muted mb-4" style="font-size:.88rem;">
        Reporting: <strong><?= htmlspecialchars($listing['title']) ?></strong>
    </p>

    <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle me-2"></i>
        Thank you — your report has been submitted. Our admin team will review it within 24 hours.
        <a href="<?= $base ?>/listing.php?id=<?= $listingId ?>" class="d-block mt-2">← Back to listing</a>
    </div>
    <?php else: ?>

    <?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="bg-white border rounded-sr p-4">
        <form method="post">
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.87rem;">Reason for Report <span class="text-danger">*</span></label>
                <?php foreach ($reasons as $val => $label): ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="reason" id="r_<?= md5($val) ?>"
                           value="<?= htmlspecialchars($val) ?>" <?= (($_POST['reason'] ?? '') === $val) ? 'checked' : '' ?> required>
                    <label class="form-check-label" for="r_<?= md5($val) ?>" style="font-size:.87rem;"><?= htmlspecialchars($label) ?></label>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold" style="font-size:.87rem;">Additional Details <span class="text-muted fw-normal">(optional)</span></label>
                <textarea name="details" class="form-control" rows="4" placeholder="Describe what you observed…"><?= htmlspecialchars($_POST['details'] ?? '') ?></textarea>
            </div>
            <div class="d-flex gap-3">
                <button type="submit" class="btn-primary-sr">Submit Report</button>
                <a href="<?= $base ?>/listing.php?id=<?= $listingId ?>" class="btn-outline-sr">Cancel</a>
            </div>
        </form>
    </div>

    <div class="alert-medical mt-3" style="font-size:.82rem;">
        <i class="bi bi-shield-check me-1"></i>
        Reports are reviewed by SafeRoute Medical admins. False reports may result in account action.
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
