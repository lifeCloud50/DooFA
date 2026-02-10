<?php
require_once 'config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$currentUserId = $_SESSION['user_id'];

if ($userId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
    exit();
}

$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.username,
        u.full_name,
        u.profile_pic,
        u.bio,
        (SELECT COUNT(*) FROM followers WHERE following_id = u.id) as followers,
        (SELECT COUNT(*) FROM followers WHERE follower_id = u.id) as following,
        EXISTS(SELECT 1 FROM followers WHERE follower_id = ? AND following_id = u.id) as is_following
    FROM users u
    WHERE u.id = ?
    LIMIT 1
");

$stmt->execute([$currentUserId, $userId]);
$user = $stmt->fetch();

if ($user) {
    // Use default profile pic if none exists
    $profilePic = !empty($user['profile_pic']) ? 
        'uploads/profile/' . $user['profile_pic'] : 
        'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=ff4500&color=fff';
    
    echo json_encode([
        'success' => true,
        'id' => $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'profile_pic' => $profilePic,
        'bio' => $user['bio'],
        'followers' => $user['followers'],
        'following' => $user['following'],
        'is_following' => (bool)$user['is_following']
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'User not found']);
}
?>