<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to follow users']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$followingId = (int)$_POST['user_id'];
$followerId = $_SESSION['user_id'];

try {
    // Prevent user from following themselves
    if ($followerId === $followingId) {
        echo json_encode(['success' => false, 'message' => 'You cannot follow yourself']);
        exit();
    }
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, username, full_name FROM users WHERE id = ?");
    $stmt->execute([$followingId]);
    $userToFollow = $stmt->fetch();
    
    if (!$userToFollow) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }
    
    // Check if already following
    $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$followerId, $followingId]);
    $existingFollow = $stmt->fetch();
    
    if ($existingFollow) {
        // Unfollow - remove the follow
        $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$followerId, $followingId]);
        
        // Get updated follower count
        $stmt = $pdo->prepare("SELECT COUNT(*) as follower_count FROM follows WHERE following_id = ?");
        $stmt->execute([$followingId]);
        $followerCount = $stmt->fetch()['follower_count'];
        
        // Get updated following count for current user
        $stmt = $pdo->prepare("SELECT COUNT(*) as following_count FROM follows WHERE follower_id = ?");
        $stmt->execute([$followerId]);
        $followingCount = $stmt->fetch()['following_count'];
        
        echo json_encode([
            'success' => true,
            'following' => false,
            'follower_count' => $followerCount,
            'following_count' => $followingCount,
            'message' => 'User unfollowed'
        ]);
        
    } else {
        // Follow - add the follow
        $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
        $stmt->execute([$followerId, $followingId]);
        
        // Get updated follower count
        $stmt = $pdo->prepare("SELECT COUNT(*) as follower_count FROM follows WHERE following_id = ?");
        $stmt->execute([$followingId]);
        $followerCount = $stmt->fetch()['follower_count'];
        
        // Get updated following count for current user
        $stmt = $pdo->prepare("SELECT COUNT(*) as following_count FROM follows WHERE follower_id = ?");
        $stmt->execute([$followerId]);
        $followingCount = $stmt->fetch()['following_count'];
        
        // Add notification
        $stmt = $pdo->prepare("SELECT username, full_name FROM users WHERE id = ?");
        $stmt->execute([$followerId]);
        $follower = $stmt->fetch();
        
        // Create notification message
        $message = "👤 " . htmlspecialchars($follower['full_name']) . " started following you";
        
        // Add notification
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, reference_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$followingId, 'follow', $message, $followerId]);
        
        // Update user's notification count
        $stmt = $pdo->prepare("UPDATE users SET notification_count = notification_count + 1 WHERE id = ?");
        $stmt->execute([$followingId]);
        
        echo json_encode([
            'success' => true,
            'following' => true,
            'follower_count' => $followerCount,
            'following_count' => $followingCount,
            'message' => 'User followed'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Follow user error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>