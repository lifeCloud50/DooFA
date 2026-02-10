<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

try {
    $stories = getUserActiveStories($pdo, $userId);
    
    if (!empty($stories)) {
        echo json_encode(['success' => true, 'stories' => $stories]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No stories found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>