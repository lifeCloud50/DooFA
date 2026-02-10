<?php
require_once '../config/database.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to save posts']);
    exit();
}

// Get post ID
$postId = $_POST['post_id'] ?? 0;
$userId = $_SESSION['user_id'];

if ($postId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid post']);
    exit();
}

try {
    // Check if post exists
    $stmt = $pdo->prepare("SELECT id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Check if already saved
    $stmt = $pdo->prepare("SELECT id FROM saved_posts WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$userId, $postId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Unsave
        $stmt = $pdo->prepare("DELETE FROM saved_posts WHERE id = ?");
        $stmt->execute([$existing['id']]);
        echo json_encode(['success' => true, 'saved' => false, 'message' => 'Post removed from saved']);
    } else {
        // Save
        $stmt = $pdo->prepare("INSERT INTO saved_posts (user_id, post_id) VALUES (?, ?)");
        $stmt->execute([$userId, $postId]);
        echo json_encode(['success' => true, 'saved' => true, 'message' => 'Post saved successfully']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>