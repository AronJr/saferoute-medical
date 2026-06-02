<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$uid = (int) $_SESSION['user_id'];

// Send a new message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $toId      = (int) ($_POST['recipient_id'] ?? 0);
    $listingId = (int) ($_POST['listing_id']   ?? 0) ?: null;
    $body      = trim($_POST['body'] ?? '');
    $attachment = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $allowed  = ['image/jpeg','image/png','image/webp','application/pdf'];
        $maxSize  = 5 * 1024 * 1024;
        $mime     = mime_content_type($_FILES['attachment']['tmp_name']);
        if (in_array($mime, $allowed) && $_FILES['attachment']['size'] <= $maxSize) {
            $exts = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
            $ext  = $exts[$mime];
            $attachment = 'msg_' . $uid . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['attachment']['tmp_name'], __DIR__ . '/uploads/messages/' . $attachment);
        }
    }

    if ($toId && $toId !== $uid && ($body !== '' || $attachment)) {
        if ($body === '') $body = '📎 Sent an attachment.';
        $pdo->prepare(
            'INSERT INTO messages (listing_id, sender_id, recipient_id, body, attachment) VALUES (?, ?, ?, ?, ?)'
        )->execute([$listingId, $uid, $toId, $body, $attachment]);
    }
    $redirectTo = $toId ? '?with=' . $toId : '';
    if ($listingId) $redirectTo .= '&listing=' . $listingId;
    header('Location: ' . BASE_URL . '/messages.php' . $redirectTo);
    exit;
}

// Mark messages as read when viewing a conversation
$withId    = (int) ($_GET['with'] ?? $_GET['to'] ?? 0);
$listingId = (int) ($_GET['listing'] ?? 0);

if ($withId) {
    $pdo->prepare('UPDATE messages SET is_read = 1 WHERE recipient_id = ? AND sender_id = ?')
        ->execute([$uid, $withId]);
}

// Get all conversations (unique people this user has messaged with)
$convoStmt = $pdo->prepare(
    'SELECT DISTINCT
        IF(m.sender_id = ?, m.recipient_id, m.sender_id) AS other_id,
        u.first_name, u.last_name, u.avatar,
        MAX(m.created_at) AS last_at,
        (SELECT body FROM messages m2
         WHERE (m2.sender_id = other_id AND m2.recipient_id = ?)
            OR (m2.sender_id = ? AND m2.recipient_id = other_id)
         ORDER BY m2.created_at DESC LIMIT 1) AS last_body,
        (SELECT COUNT(*) FROM messages m3 WHERE m3.sender_id = other_id AND m3.recipient_id = ? AND m3.is_read = 0) AS unread
     FROM messages m
     JOIN users u ON u.id = IF(m.sender_id = ?, m.recipient_id, m.sender_id)
     WHERE m.sender_id = ? OR m.recipient_id = ?
     GROUP BY other_id
     ORDER BY last_at DESC'
);
$convoStmt->execute([$uid, $uid, $uid, $uid, $uid, $uid, $uid]);
$conversations = $convoStmt->fetchAll();

// If no ?with= but conversations exist, default to first
if (!$withId && $conversations) {
    $withId = $conversations[0]['other_id'];
}

// Load the active conversation messages
$messages = [];
$otherUser = null;
if ($withId) {
    $msgStmt = $pdo->prepare(
        'SELECT m.*, l.title AS listing_title, l.id AS listing_id
         FROM messages m
         LEFT JOIN listings l ON l.id = m.listing_id
         WHERE (m.sender_id = ? AND m.recipient_id = ?)
            OR (m.sender_id = ? AND m.recipient_id = ?)
         ORDER BY m.created_at ASC'
    );
    $msgStmt->execute([$uid, $withId, $withId, $uid]);
    $messages = $msgStmt->fetchAll();

    $ou = $pdo->prepare('SELECT id, first_name, last_name, avatar FROM users WHERE id = ?');
    $ou->execute([$withId]);
    $otherUser = $ou->fetch();
}

$pageTitle = 'Messages — SafeRoute Medical';
require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb-bar">
    <div class="container-xl">
        <nav><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $base ?>/index.php">Home</a></li>
            <li class="breadcrumb-item active">Messages</li>
        </ol></nav>
    </div>
</div>

<div class="container-xl py-4">
    <h1 class="section-title mb-3">Messages</h1>

    <div class="alert-medical mb-3" style="font-size:.83rem;">
        <i class="bi bi-shield-check me-2"></i>
        <strong>Safe Trading:</strong> Never share banking details privately. All transactions must be conducted through the SafeRoute Medical platform. Always send your <strong>Proof of Payment (POP)</strong> here in the chat — not via WhatsApp, email, or any other channel.
    </div>

    <?php if (!$conversations && !$withId && !isset($_GET['to'])): ?>
    <div class="text-center py-5 bg-white border rounded-sr">
        <i class="bi bi-chat-dots text-muted" style="font-size:3rem;"></i>
        <h5 class="mt-3 text-muted">No messages yet</h5>
        <p class="text-muted">Contact a seller from any listing page to start a conversation.</p>
        <a href="<?= $base ?>/products.php" class="btn-outline-sr">Browse Listings</a>
    </div>
    <?php else: ?>
    <div class="row g-0 border rounded-sr overflow-hidden bg-white" style="min-height:520px;">

        <!-- Conversation List -->
        <div class="col-md-4 border-end" style="overflow-y:auto;max-height:580px;">
            <?php if (!$conversations): ?>
                <div class="p-3 text-muted" style="font-size:.85rem;">No conversations yet.</div>
            <?php endif; ?>
            <?php foreach ($conversations as $c): ?>
            <a href="<?= $base ?>/messages.php?with=<?= $c['other_id'] ?>"
               class="d-flex align-items-center gap-3 p-3 text-decoration-none border-bottom <?= (int)$c['other_id'] === $withId ? 'bg-sr-light' : '' ?>"
               style="transition:background .15s;">
                <?php if ($c['avatar']): ?>
                    <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($c['avatar']) ?>"
                         style="width:40px;height:40px;object-fit:cover;border-radius:50%;flex-shrink:0;" alt="">
                <?php else: ?>
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                     style="width:40px;height:40px;background:var(--sr-teal);font-size:.95rem;">
                    <?= strtoupper(substr($c['first_name'], 0, 1)) ?>
                </div>
                <?php endif; ?>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="d-flex justify-content-between">
                        <span class="fw-semibold" style="font-size:.88rem;"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></span>
                        <?php if ($c['unread'] > 0): ?>
                            <span class="badge rounded-pill bg-danger"><?= $c['unread'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted text-truncate" style="font-size:.78rem;"><?= htmlspecialchars(mb_strimwidth($c['last_body'] ?? '', 0, 45, '…')) ?></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Message Thread -->
        <div class="col-md-8 d-flex flex-column">
            <?php if ($otherUser): ?>
            <div class="p-3 border-bottom d-flex align-items-center gap-2" style="background:#fafafa;">
                <?php if ($otherUser['avatar']): ?>
                    <img src="<?= $base ?>/uploads/avatars/<?= htmlspecialchars($otherUser['avatar']) ?>"
                         style="width:36px;height:36px;object-fit:cover;border-radius:50%;" alt="">
                <?php else: ?>
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold"
                     style="width:36px;height:36px;background:var(--sr-teal);font-size:.88rem;">
                    <?= strtoupper(substr($otherUser['first_name'], 0, 1)) ?>
                </div>
                <?php endif; ?>
                <span class="fw-semibold"><?= htmlspecialchars($otherUser['first_name'] . ' ' . $otherUser['last_name']) ?></span>
            </div>

            <div class="flex-grow-1 p-3" style="overflow-y:auto;max-height:420px;display:flex;flex-direction:column;gap:.6rem;" id="msg-thread">
                <?php if (!$messages): ?>
                    <div class="text-center text-muted py-4" style="font-size:.85rem;">
                        Start the conversation below.
                    </div>
                <?php endif; ?>
                <?php foreach ($messages as $msg): ?>
                <?php $isMine = (int)$msg['sender_id'] === $uid; ?>
                <div class="d-flex <?= $isMine ? 'justify-content-end' : 'justify-content-start' ?>">
                    <div style="max-width:70%;">
                        <?php if ($msg['listing_title'] && $msg === $messages[0]): ?>
                        <div class="mb-1" style="font-size:.75rem;">
                            <i class="bi bi-box-seam me-1 text-sr-teal"></i>
                            Re: <a href="<?= $base ?>/listing.php?id=<?= $msg['listing_id'] ?>" class="text-sr-teal"><?= htmlspecialchars($msg['listing_title']) ?></a>
                        </div>
                        <?php endif; ?>
                        <div class="p-2 rounded-3" style="font-size:.88rem;background:<?= $isMine ? 'var(--sr-teal)' : '#f1f5f9' ?>;color:<?= $isMine ? '#fff' : 'var(--sr-text)' ?>;">
                            <?= nl2br(htmlspecialchars($msg['body'])) ?>
                            <?php if (!empty($msg['attachment'])): ?>
                                <?php
                                $attFile = $msg['attachment'];
                                $attUrl  = $base . '/uploads/messages/' . htmlspecialchars($attFile);
                                $isPdf   = str_ends_with(strtolower($attFile), '.pdf');
                                ?>
                                <div class="mt-2">
                                <?php if ($isPdf): ?>
                                    <a href="<?= $attUrl ?>" target="_blank" class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded" style="background:rgba(255,255,255,.2);color:inherit;text-decoration:none;font-size:.8rem;">
                                        <i class="bi bi-file-earmark-pdf"></i> View PDF
                                    </a>
                                <?php else: ?>
                                    <a href="<?= $attUrl ?>" target="_blank">
                                        <img src="<?= $attUrl ?>" alt="attachment" style="max-width:200px;max-height:200px;border-radius:6px;display:block;margin-top:4px;">
                                    </a>
                                <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted mt-1" style="font-size:.72rem;text-align:<?= $isMine ? 'right' : 'left' ?>;">
                            <?= date('d M, H:i', strtotime($msg['created_at'])) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <form method="post" enctype="multipart/form-data" class="p-3 border-top" style="background:#fafafa;">
                <input type="hidden" name="recipient_id" value="<?= $withId ?>">
                <input type="hidden" name="listing_id"   value="<?= $listingId ?>">
                <div class="d-flex gap-2 mb-2">
                    <textarea name="body" class="form-control" rows="2" placeholder="Type a message…" style="resize:none;font-size:.9rem;"></textarea>
                    <button type="submit" class="btn-green-sr px-3 align-self-end"><i class="bi bi-send"></i></button>
                </div>
                <div class="d-flex align-items-center gap-2" style="font-size:.8rem;">
                    <label class="d-flex align-items-center gap-1 text-muted mb-0" style="cursor:pointer;">
                        <i class="bi bi-paperclip text-sr-teal" style="font-size:1rem;"></i>
                        <span>Attach POP or image</span>
                        <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf" style="display:none;" onchange="document.getElementById('att-name').textContent = this.files[0]?.name ?? ''">
                    </label>
                    <span id="att-name" class="text-muted fst-italic"></span>
                </div>
                <div class="text-muted mt-1" style="font-size:.75rem;">Accepted: JPEG, PNG, WebP, PDF · Max 5 MB</div>
            </form>

            <script>
                var thread = document.getElementById('msg-thread');
                if (thread) thread.scrollTop = thread.scrollHeight;
            </script>

            <?php else: ?>
            <div class="flex-grow-1 d-flex align-items-center justify-content-center text-muted">
                <div class="text-center">
                    <i class="bi bi-chat-left-dots" style="font-size:2.5rem;opacity:.35;"></i>
                    <p class="mt-2" style="font-size:.9rem;">Select a conversation</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
