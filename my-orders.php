<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid   = (int) $_SESSION['user_id'];
$flash = '';
$tab   = ($_GET['tab'] ?? 'buying') === 'selling' ? 'selling' : 'buying';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $action  = $_POST['action'] ?? '';
    $allowed = ['confirmed','completed','cancelled'];

    if ($orderId && in_array($action, $allowed)) {
        if ($tab === 'selling') {
            $check = $pdo->prepare('SELECT id FROM orders WHERE id = ? AND seller_id = ?');
        } else {
            $check = $pdo->prepare('SELECT id FROM orders WHERE id = ? AND buyer_id = ?');
        }
        $check->execute([$orderId, $uid]);
        if ($check->fetch()) {
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$action, $orderId]);
            $flash = 'Order status updated.';
        }
    }
}

if ($tab === 'selling') {
    $stmt = $pdo->prepare(
        'SELECT o.*, l.title AS listing_title, u.first_name, u.last_name AS buyer_last
         FROM orders o
         JOIN listings l ON l.id = o.listing_id
         JOIN users u ON u.id = o.buyer_id
         WHERE o.seller_id = ?
         ORDER BY o.created_at DESC'
    );
} else {
    $stmt = $pdo->prepare(
        'SELECT o.*, l.title AS listing_title, u.first_name AS seller_first, u.last_name AS seller_last
         FROM orders o
         JOIN listings l ON l.id = o.listing_id
         JOIN users u ON u.id = o.seller_id
         WHERE o.buyer_id = ?
         ORDER BY o.created_at DESC'
    );
}
$stmt->execute([$uid]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= $base ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">My Orders</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <h1 class="section-title mb-3">My Orders</h1>

    <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flash) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="d-flex gap-2 mb-4">
        <a href="?tab=buying"  class="btn btn-sm <?= $tab === 'buying'  ? 'btn-primary-sr' : 'btn-outline-sr' ?>"><i class="bi bi-bag me-1"></i>Buying</a>
        <a href="?tab=selling" class="btn btn-sm <?= $tab === 'selling' ? 'btn-primary-sr' : 'btn-outline-sr' ?>"><i class="bi bi-shop me-1"></i>Selling</a>
    </div>

    <?php if (!$orders): ?>
    <div class="text-center py-5 bg-white border rounded-sr">
        <i class="bi bi-bag-check text-muted" style="font-size:3rem;"></i>
        <h5 class="mt-3 text-muted">No orders yet</h5>
        <?php if ($tab === 'buying'): ?>
            <a href="<?= $base ?>/products.php" class="btn-outline-sr">Browse Equipment</a>
        <?php else: ?>
            <a href="<?= $base ?>/sell.php" class="btn-green-sr">Post a Listing</a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="bg-white border rounded-sr overflow-hidden">
        <table class="table table-hover mb-0 align-middle" style="font-size:.87rem;">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Listing</th>
                    <th><?= $tab === 'buying' ? 'Seller' : 'Buyer' ?></th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o):
                $sc = ['pending'=>'warning','confirmed'=>'info','completed'=>'success','cancelled'=>'secondary','disputed'=>'danger'][$o['status']] ?? 'light';
            ?>
            <tr>
                <td class="text-muted"><?= $o['id'] ?></td>
                <td>
                    <a href="<?= $base ?>/listing.php?id=<?= $o['listing_id'] ?>" class="text-decoration-none text-sr-teal">
                        <?= htmlspecialchars(mb_strimwidth($o['listing_title'], 0, 40, '…')) ?>
                    </a>
                </td>
                <td>
                    <?php if ($tab === 'buying'): ?>
                        <?= htmlspecialchars($o['seller_first'] . ' ' . $o['seller_last']) ?>
                    <?php else: ?>
                        <?= htmlspecialchars($o['first_name'] . ' ' . $o['buyer_last']) ?>
                    <?php endif; ?>
                </td>
                <td>R <?= number_format($o['agreed_price'], 2) ?></td>
                <td><?= $o['quantity'] ?></td>
                <td><span class="badge bg-<?= $sc ?>"><?= $o['status'] ?></span></td>
                <td class="text-muted"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                <td>
                    <form method="post" class="d-inline-flex gap-1">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <input type="hidden" name="tab"      value="<?= $tab ?>">
                        <?php if ($o['status'] === 'pending' && $tab === 'selling'): ?>
                            <button name="action" value="confirmed"  class="btn btn-sm btn-success">Confirm</button>
                            <button name="action" value="cancelled"  class="btn btn-sm btn-outline-danger">Cancel</button>
                        <?php elseif ($o['status'] === 'confirmed'): ?>
                            <button name="action" value="completed" class="btn btn-sm btn-outline-success">Done</button>
                        <?php elseif ($o['status'] === 'completed' && $tab === 'buying'): ?>
                            <a href="<?= $base ?>/review.php?order=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary">Review</a>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
