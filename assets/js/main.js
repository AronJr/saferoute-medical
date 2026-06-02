document.addEventListener('DOMContentLoaded', function () {

    // ── Wishlist toggle (AJAX) ─────────────────────────────────────────
    document.querySelectorAll('.wish-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var listingId = this.dataset.listingId;
            var self = this;
            fetch('/wishlist-toggle.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'listing_id=' + listingId
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.status === 'added') {
                    self.classList.add('active');
                    self.title = 'Remove from Wishlist';
                } else if (data.status === 'removed') {
                    self.classList.remove('active');
                    self.title = 'Add to Wishlist';
                } else if (data.status === 'login') {
                    window.location.href = '/login.php';
                }
            });
        });
    });

    // ── Image gallery thumbnail switcher ──────────────────────────────
    document.querySelectorAll('.thumb').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            var mainImg = document.querySelector('.main-img');
            if (mainImg) {
                mainImg.src = this.src.replace('/thumb/', '/full/');
                document.querySelectorAll('.thumb').forEach(function (t) { t.classList.remove('active'); });
                this.classList.add('active');
            }
        });
    });

    // ── Auto-dismiss flash alerts ──────────────────────────────────────
    setTimeout(function () {
        document.querySelectorAll('.alert-dismissible').forEach(function (el) {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            bsAlert.close();
        });
    }, 5000);

    // ── Consumable expiry date field toggle on sell form ─────────────
    var catSelect = document.getElementById('category_id');
    var expiryRow = document.getElementById('expiry-row');
    if (catSelect && expiryRow) {
        function toggleExpiry() {
            var opt = catSelect.options[catSelect.selectedIndex];
            if (opt && opt.dataset.consumable === '1') {
                expiryRow.classList.remove('d-none');
                expiryRow.querySelector('input').required = true;
            } else {
                expiryRow.classList.add('d-none');
                expiryRow.querySelector('input').required = false;
            }
        }
        catSelect.addEventListener('change', toggleExpiry);
        toggleExpiry();
    }

    // ── Image preview on sell form ────────────────────────────────────
    var fileInput = document.getElementById('listing_images');
    var preview   = document.getElementById('image-preview');
    if (fileInput && preview) {
        fileInput.addEventListener('change', function () {
            preview.innerHTML = '';
            Array.from(this.files).slice(0, 5).forEach(function (file) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    var img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'rounded border me-2 mb-2';
                    img.style.cssText = 'width:80px;height:80px;object-fit:cover;';
                    preview.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    }

});
