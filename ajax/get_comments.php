<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to view comments']);
    exit();
}

if (!isset($_GET['post_id'])) {
    echo json_encode(['success' => false, 'message' => 'Post ID required']);
    exit();
}

$postId = (int)$_GET['post_id'];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

try {
    // Get comments with user info
    $stmt = $pdo->prepare("
        SELECT c.*, 
               u.full_name, 
               u.username, 
               u.profile_pic, 
               u.is_verified,
               TIMESTAMPDIFF(SECOND, c.created_at, NOW()) as seconds_ago
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.post_id = ?
        ORDER BY c.created_at ASC
        LIMIT ? OFFSET ?
    ");
    
    $stmt->bindValue(1, $postId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format comments
    $formattedComments = [];
    foreach ($comments as $comment) {
        // Format time ago
        $timeAgo = formatTimeAgo($comment['seconds_ago']);
        
        $formattedComments[] = [
            'id' => $comment['id'],
            'content' => $comment['content'],
            'full_name' => $comment['full_name'],
            'username' => $comment['username'],
            'profile_pic' => $comment['profile_pic'],
            'is_verified' => (bool)$comment['is_verified'],
            'time_ago' => $timeAgo,
            'created_at' => $comment['created_at']
        ];
    }
    
    // Get total comment count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM comments WHERE post_id = ?");
    $stmt->execute([$postId]);
    $total = $stmt->fetch()['total'];
    
    echo json_encode([
        'success' => true,
        'comments' => $formattedComments,
        'total' => $total,
        'has_more' => ($offset + count($comments)) < $total
    ]);
    
} catch (Exception $e) {
    error_log("Get comments error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}

function formatTimeAgo($seconds) {
    if ($seconds < 60) {
        return 'Just now';
    } elseif ($seconds < 3600) {
        $minutes = floor($seconds / 60);
        return $minutes . ' min' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($seconds < 86400) {
        $hours = floor($seconds / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($seconds < 604800) {
        $days = floor($seconds / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        $weeks = floor($seconds / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    }
}
?>