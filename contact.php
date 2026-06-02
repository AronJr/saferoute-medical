<?php
require_once __DIR__ . '/config/db.php';

$sent   = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name)                                         $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     $errors[] = 'Valid email is required.';
    if (!$subject)                                      $errors[] = 'Subject is required.';
    if (!$message)                                      $errors[] = 'Message is required.';

    if (!$errors) {
        $sent = true;
    }
}

$pageTitle = 'Contact Us — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item active">Contact</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <div class="row g-4 justify-content-center">
        <div class="col-lg-7">
            <h1 class="section-title mb-4">Contact Us</h1>

            <?php if ($sent): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>Thank you for reaching out! We'll get back to you within 1–2 business days.
            </div>
            <?php else: ?>

            <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <div class="bg-white border rounded-sr p-4">
                <form method="post">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.87rem;">Your Name</label>
                            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.87rem;">Email</label>
                            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:.87rem;">Subject</label>
                            <input type="text" name="subject" class="form-control" required value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:.87rem;">Message</label>
                            <textarea name="message" class="form-control" rows="5" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn-green-sr mt-3">Send Message</button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="bg-sr-light border rounded-sr p-4" style="margin-top:3.5rem;">
                <h6 class="fw-bold mb-3">Get In Touch</h6>
                <ul class="list-unstyled mb-0" style="font-size:.87rem;line-height:2.2;">
                    <li><i class="bi bi-envelope-fill me-2 text-sr-teal"></i>support@saferoute.co.za</li>
                    <li><i class="bi bi-clock-fill me-2 text-sr-teal"></i>Mon–Fri, 8:00–17:00 SAST</li>
                    <li><i class="bi bi-geo-alt-fill me-2 text-sr-teal"></i>Serving all of South Africa</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
