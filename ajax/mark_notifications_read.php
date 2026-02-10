<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$userId]);

echo json_encode(['success' => true]);
?>