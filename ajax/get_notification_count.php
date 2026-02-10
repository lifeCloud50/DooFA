<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit();
}

$userId = $_SESSION['user_id'];
$count = getUnreadNotificationCount($pdo, $userId);

echo json_encode(['count' => $count]);
?>