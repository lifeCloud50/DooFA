<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to view stories']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['story_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$storyId = (int)$_POST['story_id'];
$viewerId = $_SESSION['user_id'];

try {
    // Check if story exists and hasn't expired
    $stmt = $pdo->prepare("
        SELECT s.*, u.full_name, u.username, u.profile_pic, u.is_verified
        FROM stories s
        JOIN users u ON s.user_id = u.id
        WHERE s.id = ? AND s.expires_at > NOW()
    ");
    $stmt->execute([$storyId]);
    $story = $stmt->fetch();
    
    if (!$story) {
        echo json_encode(['success' => false, 'message' => 'Story not found or has expired']);
        exit();
    }
    
    // Check if viewer is allowed to view (following or own story)
    if ($story['user_id'] != $viewerId) {
        $stmt = $pdo->prepare("
            SELECT 1 FROM follows 
            WHERE follower_id = ? AND following_id = ?
        ");
        $stmt->execute([$viewerId, $story['user_id']]);
        $isFollowing = $stmt->fetch();
        
        if (!$isFollowing) {
            echo json_encode(['success' => false, 'message' => 'You need to follow this user to view their story']);
            exit();
        }
    }
    
    // Check if already viewed
    $stmt = $pdo->prepare("
        SELECT id FROM story_views 
        WHERE story_id = ? AND viewer_id = ?
    ");
    $stmt->execute([$storyId, $viewerId]);
    $existingView = $stmt->fetch();
    
    if (!$existingView) {
        // Add view
        $stmt = $pdo->prepare("
            INSERT INTO story_views (story_id, viewer_id) 
            VALUES (?, ?)
        ");
        $stmt->execute([$storyId, $viewerId]);
        
        // Send notification if viewer is not the story owner
        if ($story['user_id'] != $viewerId) {
            $message = "👁️ " . $currentUser['full_name'] . " viewed your story";
            addNotification($pdo, $story['user_id'], 'story_view', $message, $storyId);
        }
    }
    
    // Get updated view count
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_views,
            GROUP_CONCAT(CONCAT(u.full_name) SEPARATOR ', ') as recent_viewers
        FROM story_views sv
        JOIN users u ON sv.viewer_id = u.id
        WHERE sv.story_id = ?
        ORDER BY sv.viewed_at DESC
        LIMIT 5
    ");
    $stmt->execute([$storyId]);
    $viewsData = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'story' => [
            'id' => $story['id'],
            'image' => $story['image'],
            'created_at' => $story['created_at'],
            'time_ago' => getTimeAgo($story['created_at']),
            'expires_in' => strtotime($story['expires_at']) - time(),
            'user' => [
                'id' => $story['user_id'],
                'full_name' => $story['full_name'],
                'username' => $story['username'],
                'profile_pic' => $story['profile_pic'],
                'is_verified' => $story['is_verified']
            ],
            'views' => [
                'total' => $viewsData['total_views'],
                'recent_viewers' => $viewsData['recent_viewers'] ? explode(', ', $viewsData['recent_viewers']) : []
            ],
            'has_viewed' => true
        ],
        'message' => 'Story viewed'
    ]);
    
} catch (Exception $e) {
    error_log("View story error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>