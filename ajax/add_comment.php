<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to comment']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['post_id']) || !isset($_POST['content'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$postId = (int)$_POST['post_id'];
$content = trim($_POST['content']);
$userId = $_SESSION['user_id'];

// Validate content
if (empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
    exit();
}

if (strlen($content) > 1000) {
    echo json_encode(['success' => false, 'message' => 'Comment is too long (max 1000 characters)']);
    exit();
}

try {
    // Check if post exists
    $stmt = $pdo->prepare("SELECT id, user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Sanitize content (prevent XSS)
    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    
    // Add comment
    $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$postId, $userId, $content]);
    
    $commentId = $pdo->lastInsertId();
    
    // Get updated comment count
    $stmt = $pdo->prepare("SELECT COUNT(*) as comment_count FROM comments WHERE post_id = ?");
    $stmt->execute([$postId]);
    $commentCount = $stmt->fetch()['comment_count'];
    
    // Get commenter info for response
    $stmt = $pdo->prepare("SELECT u.full_name, u.username, u.profile_pic, u.is_verified FROM users u WHERE u.id = ?");
    $stmt->execute([$userId]);
    $commenter = $stmt->fetch();
    
    // Format created time
    $currentTime = date('Y-m-d H:i:s');
    $timeAgo = 'Just now';
    
    // Add notification if not commenting on own post
    if ($post['user_id'] != $userId) {
        // Create notification message
        $message = "💬 " . htmlspecialchars($commenter['full_name']) . " commented on your post";
        
        // Add notification
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, reference_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$post['user_id'], 'comment', $message, $postId]);
        
        // Update user's notification count
        $stmt = $pdo->prepare("UPDATE users SET notification_count = notification_count + 1 WHERE id = ?");
        $stmt->execute([$post['user_id']]);
    }
    
    // Also notify users mentioned in comment
    preg_match_all('/@([a-zA-Z0-9_]+)/', $content, $mentions);
    if (!empty($mentions[1])) {
        foreach ($mentions[1] as $mentionedUsername) {
            // Get mentioned user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$mentionedUsername, $userId]);
            $mentionedUser = $stmt->fetch();
            
            if ($mentionedUser) {
                $message = "📌 " . htmlspecialchars($commenter['full_name']) . " mentioned you in a comment";
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, reference_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$mentionedUser['id'], 'mention', $message, $postId]);
                
                // Update mentioned user's notification count
                $stmt = $pdo->prepare("UPDATE users SET notification_count = notification_count + 1 WHERE id = ?");
                $stmt->execute([$mentionedUser['id']]);
            }
        }
    }
    
    // Return success with comment data
    echo json_encode([
        'success' => true,
        'comment' => [
            'id' => $commentId,
            'content' => $content,
            'full_name' => $commenter['full_name'],
            'username' => $commenter['username'],
            'profile_pic' => $commenter['profile_pic'],
            'is_verified' => (bool)$commenter['is_verified'],
            'time_ago' => $timeAgo
        ],
        'comment_count' => $commentCount,
        'message' => 'Comment added successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Add comment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>