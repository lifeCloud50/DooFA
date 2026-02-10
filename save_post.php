<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['user_id'];
$postId = $data['post_id'] ?? 0;

if ($postId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid post']);
    exit();
}

try {
    // Check if already saved
    $stmt = $pdo->prepare("SELECT id FROM saved_posts WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$userId, $postId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Unsave
        $stmt = $pdo->prepare("DELETE FROM saved_posts WHERE id = ?");
        $stmt->execute([$existing['id']]);
        echo json_encode(['success' => true, 'saved' => false]);
    } else {
        // Save
        $stmt = $pdo->prepare("INSERT INTO saved_posts (user_id, post_id) VALUES (?, ?)");
        $stmt->execute([$userId, $postId]);
        echo json_encode(['success' => true, 'saved' => true]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>