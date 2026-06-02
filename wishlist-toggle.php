<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'login']);
    exit;
}

$listingId = (int) ($_POST['listing_id'] ?? 0);
if ($listingId < 1) {
    echo json_encode(['status' => 'error']);
    exit;
}

$uid = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT 1 FROM wishlist WHERE user_id = ? AND listing_id = ?');
$stmt->execute([$uid, $listingId]);
$exists = $stmt->fetch();

if ($exists) {
    $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND listing_id = ?')->execute([$uid, $listingId]);
    echo json_encode(['status' => 'removed']);
} else {
    $pdo->prepare('INSERT IGNORE INTO wishlist (user_id, listing_id) VALUES (?, ?)')->execute([$uid, $listingId]);
    echo json_encode(['status' => 'added']);
}
