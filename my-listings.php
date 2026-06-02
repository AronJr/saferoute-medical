<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid = (int) $_SESSION['user_id'];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $listingId = (int) ($_POST['listing_id'] ?? 0);
    $action    = $_POST['action'] ?? '';

    if ($listingId) {
        $own = $pdo->prepare('SELECT id FROM listings WHERE id = ? AND seller_id = ?');
        $own->execute([$listingId, $uid]);
        if ($own->fetch()) {
            if ($action === 'delete') {
                $pdo->prepare('DELETE FROM listings WHERE id = ? AND seller_id = ?')->execute([$listingId, $uid]);
                $flash = 'Listing deleted.';
            } elseif ($action === 'mark_sold') {
                $pdo->prepare("UPDATE listings SET status = 'sold' WHERE id = ? AND seller_id = ?")->execute([$listingId, $uid]);
                $flash = 'Listing marked as sold.';
            } elseif ($action === 'reactivate') {
                $pdo->prepare("UPDATE listings SET status = 'active' WHERE id = ? AND seller_id = ?")->execute([$listingId, $uid]);
                $flash = 'Listing reactivated.';
            }
        }
    }
}

$filter  = $_GET['filter'] ?? 'active';
$allowed = ['active','sold','expired','removed','all'];
if (!in_array($filter, $allowed)) $filter = 'active';

$where  = ['l.seller_id = ?'];
$params = [$uid];
if ($filter !== 'all') {
    $where[]  = 'l.status = ?';
    $params[] = $filter;
}
$whereClause = implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT l.*, c.name AS cat_name,
     (SELECT filename FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) AS img
     FROM listings l
     JOIN categories c ON c.id = l.category_id
     WHERE $whereClause
     ORDER BY l.created_at DESC"
);
$stmt->execute($params);
$listings = $stmt->fetchAll();

$pageTitle = 'My Listings — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= $base ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">My Listings</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="section-title mb-0">My Listings</h1>
        <a href="<?= $base ?>/sell.php" class="btn-green-sr">+ Post New Listing</a>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($flash) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex gap-2 mb-4 flex-wrap">
        <?php foreach (['active'=>'success','sold'=>'info','expired'=>'secondary','removed'=>'danger','all'=>'dark'] as $f => $c): ?>
        <a href="?filter=<?= $f ?>" class="btn btn-sm btn-outline-<?= $c ?> <?= $filter === $f ? 'active' : '' ?>"><?= ucfirst($f) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$listings): ?>
    <div class="text-center py-5 bg-white border rounded-sr">
        <i class="bi bi-box-seam text-muted" style="font-size:3rem;"></i>
        <h5 class="mt-3 text-muted">No <?= $filter !== 'all' ? $filter : '' ?> listings</h5>
        <a href="<?= $base ?>/sell.php" class="btn-green-sr mt-2 d-inline-block">Post a Listing</a>
    </div>
    <?php else: ?>
    <div class="bg-white border rounded-sr overflow-hidden">
        <table class="table table-hover mb-0 align-middle" style="font-size:.87rem;">
            <thead class="table-light">
                <tr>
                    <th style="width:56px;"></th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Views</th>
                    <th>Status</th>
                    <th>Posted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($listings as $l): ?>
            <tr>
                <td>
                    <?php $img = $l['img'] ? $base . '/uploads/listings/' . htmlspecialchars($l['img']) : 'https://placehold.co/56x40/e0f2fe/0d9488?text='; ?>
                    <img src="<?= $img ?>" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:.35rem;">
                </td>
                <td>
                    <a href="<?= $base ?>/listing.php?id=<?= $l['id'] ?>" class="text-decoration-none text-sr-teal fw-semibold" target="_blank">
                        <?= htmlspecialchars(mb_strimwidth($l['title'], 0, 48, '…')) ?>
                    </a>
                    <?php if ($l['expiration_date'] && strtotime($l['expiration_date']) < time()): ?>
                        <span class="badge bg-warning text-dark ms-1" style="font-size:.7rem;">Expired</span>
                    <?php endif; ?>
                </td>
                <td class="text-muted"><?= htmlspecialchars($l['cat_name']) ?></td>
                <td>R <?= number_format($l['price'], 2) ?></td>
                <td><?= number_format($l['views']) ?></td>
                <td>
                    <?php $sc = ['active'=>'success','sold'=>'info','expired'=>'secondary','removed'=>'danger'][$l['status']] ?? 'light'; ?>
                    <span class="badge bg-<?= $sc ?>"><?= $l['status'] ?></span>
                </td>
                <td class="text-muted"><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <a href="<?= $base ?>/edit-listing.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="listing_id" value="<?= $l['id'] ?>">
                            <?php if ($l['status'] === 'active'): ?>
                                <button name="action" value="mark_sold" class="btn btn-sm btn-outline-info">Sold</button>
                            <?php elseif (in_array($l['status'], ['sold','expired'])): ?>
                                <button name="action" value="reactivate" class="btn btn-sm btn-outline-success">Re-list</button>
                            <?php endif; ?>
                            <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this listing permanently?')">Del</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
