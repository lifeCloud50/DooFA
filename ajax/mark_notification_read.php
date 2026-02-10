<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

if (isset($_POST['notification_id'])) {
    $notificationId = (int)$_POST['notification_id'];
    $userId = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $userId]);
    
    echo json_encode(['success' => true]);
}
?>