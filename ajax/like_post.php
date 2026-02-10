<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_id'])) {
    $postId = (int)$_POST['post_id'];
    $userId = $_SESSION['user_id'];
    
    // Check if already liked
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
    
    if ($stmt->fetch()) {
        // Unlike
        $stmt = $pdo->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$postId, $userId]);
        $liked = false;
    } else {
        // Like
        $stmt = $pdo->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)");
        $stmt->execute([$postId, $userId]);
        $liked = true;
        
        // Get post owner to send notification
        $stmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
        $stmt->execute([$postId]);
        $postOwnerId = $stmt->fetchColumn();
        
        if ($postOwnerId && $postOwnerId != $userId) {
            require_once '../helpers.php';
            // Check if helper function exists, otherwise implement inline or ignore
            if (function_exists('addNotification')) {
                addNotification($pdo, $postOwnerId, 'like', 'liked your post', $postId);
            } else {
                // Fallback notification insert
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, reference_id, created_at) VALUES (?, 'like', 'liked your post', ?, NOW())");
                $stmt->execute([$postOwnerId, $postId]);
            }
        }
    }
    
    // Get new like count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
    $stmt->execute([$postId]);
    $likeCount = $stmt->fetchColumn();
    
    echo json_encode(['success' => true, 'liked' => $liked, 'like_count' => $likeCount]);
}
?>
