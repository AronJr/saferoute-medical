<?php
require_once __DIR__ . '/config/db.php';

$slug = trim($_GET['slug'] ?? '');

$pages = [
    'about' => [
        'title' => 'About SafeRoute Medical',
        'content' => '<h2 class="section-title">About Us</h2>
<p>SafeRoute Medical is South Africa\'s dedicated C2C (Consumer-to-Consumer) marketplace for pre-owned and new medical equipment. We connect individual sellers, healthcare professionals, and verified business suppliers with buyers across the country.</p>
<p>Our platform was built to solve a real problem: quality medical equipment is expensive, and much of it goes unused. By creating a trusted, transparent marketplace, we help equipment reach those who need it most — at fair prices.</p>
<h5 class="fw-bold mt-4 mb-3">Our Values</h5>
<ul>
<li><strong>Safety first</strong> — all consumables display expiry dates; listings can be reported and are admin-reviewed</li>
<li><strong>Transparency</strong> — business sellers are verified by our team before posting</li>
<li><strong>Community</strong> — buyer reviews help build trust over time</li>
</ul>
<h5 class="fw-bold mt-4 mb-3">Contact</h5>
<p>Email: <a href="mailto:support@saferoute.co.za">support@saferoute.co.za</a></p>'
    ],
    'safety' => [
        'title' => 'Buyer Safety Tips',
        'content' => '<h2 class="section-title">Buyer Safety Tips</h2>
<div class="row g-3">
<div class="col-md-6"><div class="p-3 bg-white border rounded-sr"><i class="bi bi-shield-check fs-3 text-sr-teal mb-2 d-block"></i><h6 class="fw-bold">Verify the seller</h6><p class="text-muted" style="font-size:.88rem;">Check their rating, reviews, and whether they are a verified business seller before contacting them.</p></div></div>
<div class="col-md-6"><div class="p-3 bg-white border rounded-sr"><i class="bi bi-calendar-check fs-3 text-sr-teal mb-2 d-block"></i><h6 class="fw-bold">Check expiry dates</h6><p class="text-muted" style="font-size:.88rem;">For consumables, always check the listed expiry date and physically verify it when collecting.</p></div></div>
<div class="col-md-6"><div class="p-3 bg-white border rounded-sr"><i class="bi bi-chat-dots fs-3 text-sr-teal mb-2 d-block"></i><h6 class="fw-bold">Use in-platform chat only</h6><p class="text-muted" style="font-size:.88rem;">Never share banking details or move communication off our platform. Scammers often try to take conversations to WhatsApp.</p></div></div>
<div class="col-md-6"><div class="p-3 bg-white border rounded-sr"><i class="bi bi-search fs-3 text-sr-teal mb-2 d-block"></i><h6 class="fw-bold">Inspect before paying</h6><p class="text-muted" style="font-size:.88rem;">Whenever possible, inspect the equipment in person or request a video call before completing the transaction.</p></div></div>
<div class="col-md-6"><div class="p-3 bg-white border rounded-sr"><i class="bi bi-flag fs-3 text-sr-teal mb-2 d-block"></i><h6 class="fw-bold">Report suspicious listings</h6><p class="text-muted" style="font-size:.88rem;">If something seems too good to be true, report it using the flag icon on the listing page.</p></div></div>
<div class="col-md-6"><div class="p-3 bg-white border rounded-sr"><i class="bi bi-star fs-3 text-sr-teal mb-2 d-block"></i><h6 class="fw-bold">Leave an honest review</h6><p class="text-muted" style="font-size:.88rem;">After a completed order, leave a review. This helps other buyers make informed decisions.</p></div></div>
</div>'
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'content' => '<h2 class="section-title">Privacy Policy</h2>
<p>SafeRoute Medical collects personal information (name, email, province, city) when you register. This data is used solely to operate the marketplace — matching buyers with sellers and enabling communication.</p>
<p>We do not sell or share your personal data with third parties. Your password is stored as a bcrypt hash and is never readable, even by our team.</p>
<p>For enquiries about your data, contact <a href="mailto:privacy@saferoute.co.za">privacy@saferoute.co.za</a>.</p>'
    ],
    'terms' => [
        'title' => 'Terms of Use',
        'content' => '<h2 class="section-title">Terms of Use</h2>
<p>By using SafeRoute Medical, you agree to:</p>
<ul>
<li>Only list items you legally own and are permitted to sell</li>
<li>Provide accurate descriptions and expiry dates for consumable items</li>
<li>Not attempt to conduct transactions outside the platform to evade safety features</li>
<li>Not post duplicate, spam, or fraudulent listings</li>
<li>Not sell items that are controlled substances, require special licences you do not hold, or are otherwise prohibited</li>
</ul>
<p>SafeRoute Medical reserves the right to remove listings and suspend accounts that violate these terms without notice.</p>'
    ],
];

if (!$slug || !isset($pages[$slug])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$page      = $pages[$slug];
$pageTitle = $page['title'] . ' — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($page['title']) ?></li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-5" style="max-width:860px;">
    <?= $page['content'] ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
