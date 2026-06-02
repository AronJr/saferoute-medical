<?php
require_once __DIR__ . '/config/db.php';

$q         = trim($_GET['q']         ?? '');
$catSlug   = trim($_GET['cat']       ?? '');
$condition = trim($_GET['condition'] ?? '');
$minPrice  = (float) ($_GET['min']   ?? 0);
$maxPrice  = (float) ($_GET['max']   ?? 0);
$sellerId  = (int) ($_GET['seller']  ?? 0);
$sort      = $_GET['sort']           ?? 'newest';
$page      = max(1, (int) ($_GET['page'] ?? 1));
$perPage   = 12;
$offset    = ($page - 1) * $perPage;

$conditions = ['new', 'like_new', 'good', 'fair'];
$sortOptions = [
    'newest'    => 'l.created_at DESC',
    'oldest'    => 'l.created_at ASC',
    'price_asc' => 'l.price ASC',
    'price_desc'=> 'l.price DESC',
    'views'     => 'l.views DESC',
];

$orderBy = $sortOptions[$sort] ?? 'l.created_at DESC';

$where  = ['l.status = "active"'];
$params = [];

if ($q !== '') {
    $where[]  = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($catSlug !== '') {
    $where[]  = 'c.slug = ?';
    $params[] = $catSlug;
}
if (in_array($condition, $conditions)) {
    $where[]  = 'l.condition_type = ?';
    $params[] = $condition;
}
if ($minPrice > 0) {
    $where[]  = 'l.price >= ?';
    $params[] = $minPrice;
}
if ($maxPrice > 0) {
    $where[]  = 'l.price <= ?';
    $params[] = $maxPrice;
}
if ($sellerId > 0) {
    $where[]  = 'l.seller_id = ?';
    $params[] = $sellerId;
}

$whereClause = implode(' AND ', $where);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM listings l
     JOIN categories c ON c.id = l.category_id
     WHERE $whereClause"
);
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));

$listingsStmt = $pdo->prepare(
    "SELECT l.*, c.name AS cat_name, c.slug AS cat_slug,
            u.first_name, u.last_name, u.province, u.city AS user_city,
            (SELECT filename FROM listing_images li WHERE li.listing_id = l.id AND li.is_primary = 1 LIMIT 1) AS primary_image
     FROM listings l
     JOIN categories c ON c.id = l.category_id
     JOIN users u ON u.id = l.seller_id
     WHERE $whereClause
     ORDER BY $orderBy
     LIMIT $perPage OFFSET $offset"
);
$listingsStmt->execute($params);
$listings = $listingsStmt->fetchAll();

$catStmt = $pdo->query('SELECT * FROM categories ORDER BY name');
$categories = $catStmt->fetchAll();

$activeCat = null;
if ($catSlug) {
    foreach ($categories as $c) {
        if ($c['slug'] === $catSlug) { $activeCat = $c; break; }
    }
}

$pageTitle = ($q ? "Search: \"$q\"" : ($activeCat ? $activeCat['name'] : 'Browse Equipment')) . ' — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb -->
<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
                <?php if ($activeCat): ?>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($activeCat['name']) ?></li>
                <?php elseif ($q): ?>
                    <li class="breadcrumb-item active">Search: "<?= htmlspecialchars($q) ?>"</li>
                <?php else: ?>
                    <li class="breadcrumb-item active">All Equipment</li>
                <?php endif; ?>
            </ol>
        </nav>
    </div>
</div>

<div class="container-xl py-4">
    <div class="row g-4">

        <!-- Sidebar Filters -->
        <div class="col-lg-3">
            <div class="filter-sidebar">
                <form method="get" action="">
                    <?php if ($q): ?><input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>"><?php endif; ?>

                    <h6>Category</h6>
                    <div class="mb-3">
                        <a href="<?= $base ?>/products.php<?= $q ? '?q=' . urlencode($q) : '' ?>"
                           class="d-block text-decoration-none mb-1 <?= !$catSlug ? 'fw-semibold text-sr-teal' : 'text-muted' ?>"
                           style="font-size:.87rem;">All Categories</a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="<?= $base ?>/products.php?cat=<?= $cat['slug'] ?><?= $q ? '&q=' . urlencode($q) : '' ?>"
                               class="d-block text-decoration-none mb-1 <?= $catSlug === $cat['slug'] ? 'fw-semibold text-sr-teal' : 'text-muted' ?>"
                               style="font-size:.87rem;">
                               <i class="bi <?= htmlspecialchars($cat['icon']) ?> me-1"></i><?= htmlspecialchars($cat['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <h6>Condition</h6>
                    <div class="mb-3">
                        <?php
                        $condLabels = ['new' => 'New', 'like_new' => 'Like New', 'good' => 'Good', 'fair' => 'Fair'];
                        foreach ($condLabels as $val => $label):
                        ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="condition"
                                   id="cond_<?= $val ?>" value="<?= $val ?>"
                                   <?= $condition === $val ? 'checked' : '' ?>>
                            <label class="form-check-label" for="cond_<?= $val ?>"><?= $label ?></label>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($condition): ?>
                            <a href="?" style="font-size:.8rem;" class="text-muted">Clear</a>
                        <?php endif; ?>
                    </div>

                    <h6>Price Range (ZAR)</h6>
                    <div class="price-range mb-3">
                        <input type="number" name="min" class="form-control form-control-sm"
                               placeholder="Min" min="0" value="<?= $minPrice > 0 ? $minPrice : '' ?>">
                        <span class="text-muted">–</span>
                        <input type="number" name="max" class="form-control form-control-sm"
                               placeholder="Max" min="0" value="<?= $maxPrice > 0 ? $maxPrice : '' ?>">
                    </div>

                    <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= htmlspecialchars($catSlug) ?>"><?php endif; ?>
                    <button type="submit" class="btn-primary-sr w-100 py-2">Apply Filters</button>
                </form>
            </div>
        </div>

        <!-- Listings Grid -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h1 class="section-title mb-0" style="font-size:1.1rem;">
                        <?= $activeCat ? htmlspecialchars($activeCat['name']) : ($q ? 'Search results for "' . htmlspecialchars($q) . '"' : 'All Equipment') ?>
                    </h1>
                    <small class="text-muted"><?= number_format($totalItems) ?> listing<?= $totalItems !== 1 ? 's' : '' ?> found</small>
                </div>
                <form method="get" action="" class="d-flex align-items-center gap-2">
                    <?php if ($q):       ?><input type="hidden" name="q"         value="<?= htmlspecialchars($q) ?>"><?php endif; ?>
                    <?php if ($catSlug): ?><input type="hidden" name="cat"       value="<?= htmlspecialchars($catSlug) ?>"><?php endif; ?>
                    <?php if ($condition): ?><input type="hidden" name="condition" value="<?= htmlspecialchars($condition) ?>"><?php endif; ?>
                    <label class="text-muted" style="font-size:.85rem; white-space:nowrap;">Sort by:</label>
                    <select name="sort" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                        <option value="newest"     <?= $sort === 'newest'     ? 'selected' : '' ?>>Newest</option>
                        <option value="price_asc"  <?= $sort === 'price_asc'  ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="views"      <?= $sort === 'views'      ? 'selected' : '' ?>>Most Viewed</option>
                    </select>
                </form>
            </div>

            <?php if ($listings): ?>
            <div class="row g-3">
                <?php foreach ($listings as $l):
                    $img = $l['primary_image']
                        ? $base . '/uploads/listings/' . htmlspecialchars($l['primary_image'])
                        : 'https://placehold.co/400x280/e0f2fe/0d9488?text=No+Image';
                ?>
                <div class="col-6 col-md-4">
                    <div class="product-card">
                        <div class="card-img-wrap">
                            <img src="<?= $img ?>" alt="<?= htmlspecialchars($l['title']) ?>" loading="lazy">
                            <?php
                            $condMap = ['new'=>['badge-new','New'],'like_new'=>['badge-like-new','Like New'],'good'=>['badge-good','Good'],'fair'=>['badge-fair','Fair']];
                            [$cls,$lbl] = $condMap[$l['condition_type']] ?? ['badge-good','Good'];
                            ?>
                            <span class="card-badge <?= $cls ?>"><?= $lbl ?></span>
                            <button class="wish-btn" data-listing-id="<?= $l['id'] ?>"><i class="bi bi-heart"></i></button>
                        </div>
                        <div class="card-body">
                            <div class="card-category"><?= htmlspecialchars($l['cat_name']) ?></div>
                            <a href="<?= $base ?>/listing.php?id=<?= $l['id'] ?>" class="text-decoration-none">
                                <div class="card-title"><?= htmlspecialchars($l['title']) ?></div>
                            </a>
                            <div class="card-price">R <?= number_format($l['price'], 2) ?><?= $l['negotiable'] ? ' <small>· Neg.</small>' : '' ?></div>
                            <div class="card-meta">
                                <i class="bi bi-geo-alt"></i><?= htmlspecialchars($l['city'] ?? $l['province'] ?? 'SA') ?>
                                <i class="bi bi-eye ms-2"></i><?= number_format($l['views']) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($p = 1; $p <= $totalPages; $p++):
                        $link = '?' . http_build_query(array_merge($_GET, ['page' => $p]));
                    ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($link) ?>"><?= $p ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>

            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-search text-muted" style="font-size:3rem;"></i>
                <h5 class="mt-3 text-muted">No listings found</h5>
                <p class="text-muted">Try adjusting your search or filters.</p>
                <a href="<?= $base ?>/products.php" class="btn-outline-sr">Clear All Filters</a>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
