<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid     = (int) $_SESSION['user_id'];
$orderId = (int) ($_GET['order'] ?? 0);

if ($orderId < 1) { header('Location: ' . BASE_URL . '/my-orders.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT o.*, l.title AS listing_title, u.first_name AS seller_first, u.last_name AS seller_last
     FROM orders o
     JOIN listings l ON l.id = o.listing_id
     JOIN users u ON u.id = o.seller_id
     WHERE o.id = ? AND o.buyer_id = ? AND o.status = "completed"'
);
$stmt->execute([$orderId, $uid]);
$order = $stmt->fetch();

if (!$order) { header('Location: ' . BASE_URL . '/my-orders.php'); exit; }

$existing = $pdo->prepare('SELECT id FROM reviews WHERE order_id = ?');
$existing->execute([$orderId]);
if ($existing->fetch()) {
    header('Location: ' . BASE_URL . '/my-orders.php?tab=buying');
    exit;
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating  = (int) ($_POST['rating']  ?? 0);
    $comment = trim($_POST['comment']   ?? '');

    if ($rating < 1 || $rating > 5) $errors[] = 'Please select a rating from 1 to 5.';

    if (!$errors) {
        $pdo->prepare(
            'INSERT INTO reviews (order_id, reviewer_id, reviewed_user_id, rating, comment) VALUES (?, ?, ?, ?, ?)'
        )->execute([$orderId, $uid, $order['seller_id'], $rating, $comment ?: null]);
        $success = true;
    }
}

$pageTitle = 'Leave a Review — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-xl py-4" style="max-width:520px;">
    <h1 class="section-title mb-1">Leave a Review</h1>
    <p class="text-muted mb-4" style="font-size:.88rem;">
        For: <strong><?= htmlspecialchars($order['listing_title']) ?></strong><br>
        Seller: <?= htmlspecialchars($order['seller_first'] . ' ' . $order['seller_last']) ?>
    </p>

    <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle me-2"></i>Review submitted — thank you!
        <a href="<?= $base ?>/my-orders.php?tab=buying" class="d-block mt-2">← Back to orders</a>
    </div>
    <?php else: ?>

    <?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="bg-white border rounded-sr p-4">
        <form method="post">
            <div class="mb-4">
                <label class="form-label fw-semibold mb-2" style="font-size:.87rem;">Rating <span class="text-danger">*</span></label>
                <div class="d-flex gap-2" id="star-picker">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                    <label style="cursor:pointer;font-size:1.8rem;color:#d1d5db;" class="star-label" data-val="<?= $s ?>">
                        <i class="bi bi-star"></i>
                        <input type="radio" name="rating" value="<?= $s ?>" style="display:none;" required
                               <?= (($_POST['rating'] ?? 0) == $s) ? 'checked' : '' ?>>
                    </label>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold" style="font-size:.87rem;">Comment <span class="text-muted fw-normal">(optional)</span></label>
                <textarea name="comment" class="form-control" rows="4" placeholder="Describe your experience with this seller…"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
            </div>
            <div class="d-flex gap-3">
                <button type="submit" class="btn-green-sr px-4 py-2">Submit Review</button>
                <a href="<?= $base ?>/my-orders.php?tab=buying" class="btn-outline-sr px-4 py-2">Cancel</a>
            </div>
        </form>
    </div>

    <script>
    document.querySelectorAll('.star-label').forEach(function(lbl){
        lbl.addEventListener('click', function(){
            var val = parseInt(this.dataset.val);
            document.querySelectorAll('.star-label').forEach(function(l, i){
                var icon = l.querySelector('i');
                if (i < val) {
                    icon.className = 'bi bi-star-fill';
                    l.style.color = '#f59e0b';
                } else {
                    icon.className = 'bi bi-star';
                    l.style.color = '#d1d5db';
                }
            });
        });
    });
    </script>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
