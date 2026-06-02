<?php $base = defined('BASE_URL') ? BASE_URL : ''; ?>

<footer class="site-footer">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand"><i class="bi bi-heart-pulse-fill me-2"></i>SafeRoute Medical</div>
                <p class="mb-3" style="font-size:.85rem;">South Africa's trusted C2C marketplace for medical equipment. Buy and sell diagnostic tools, surgical instruments, mobility aids, and more — safely.</p>
                <div class="d-flex gap-3">
                    <a href="#" aria-label="Facebook"><i class="bi bi-facebook fs-5"></i></a>
                    <a href="#" aria-label="Twitter"><i class="bi bi-twitter-x fs-5"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="bi bi-linkedin fs-5"></i></a>
                    <a href="#" aria-label="WhatsApp"><i class="bi bi-whatsapp fs-5"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <h6>Marketplace</h6>
                <ul class="list-unstyled mb-0" style="line-height:2;">
                    <li><a href="<?= $base ?>/products.php">Browse Listings</a></li>
                    <li><a href="<?= $base ?>/sell.php">Sell Equipment</a></li>
                    <li><a href="<?= $base ?>/sellers.php">Verified Sellers</a></li>
                    <li><a href="<?= $base ?>/products.php?sort=newest">New Arrivals</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <h6>Categories</h6>
                <ul class="list-unstyled mb-0" style="line-height:2;">
                    <li><a href="<?= $base ?>/products.php?cat=diagnostic-equipment">Diagnostics</a></li>
                    <li><a href="<?= $base ?>/products.php?cat=surgical-instruments">Surgical</a></li>
                    <li><a href="<?= $base ?>/products.php?cat=mobility-rehabilitation">Mobility</a></li>
                    <li><a href="<?= $base ?>/products.php?cat=consumables-supplies">Consumables</a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-12">
                <h6>Safe Trading Tips</h6>
                <ul class="list-unstyled mb-0" style="line-height:2; font-size:.83rem;">
                    <li><i class="bi bi-check-circle-fill me-2 text-sr-teal"></i>Always verify the seller's credentials</li>
                    <li><i class="bi bi-check-circle-fill me-2 text-sr-teal"></i>Inspect equipment before completing payment</li>
                    <li><i class="bi bi-check-circle-fill me-2 text-sr-teal"></i>Check expiry dates on consumables</li>
                    <li><i class="bi bi-check-circle-fill me-2 text-sr-teal"></i>Use our secure messaging — never share banking details in chat</li>
                    <li><i class="bi bi-check-circle-fill me-2 text-sr-teal"></i>Report suspicious listings immediately</li>
                </ul>
            </div>
        </div>

        <div class="footer-divider"></div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 footer-bottom">
            <span>&copy; <?= date('Y') ?> SafeRoute Medical. All rights reserved. ITECA3-12 Project.</span>
            <span>
                <a href="<?= $base ?>/page.php?slug=privacy" class="me-3">Privacy Policy</a>
                <a href="<?= $base ?>/page.php?slug=terms">Terms of Use</a>
            </span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>/assets/js/main.js"></script>
</body>
</html>
