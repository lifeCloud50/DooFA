<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

$userId = $_SESSION['user_id'];

try {
    // Get friends (people you follow who also follow you back)
    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.full_name, u.profile_pic, u.is_verified
        FROM users u
        JOIN follows f1 ON u.id = f1.following_id
        JOIN follows f2 ON u.id = f2.follower_id
        WHERE f1.follower_id = ? AND f2.following_id = ?
        AND u.id != ?
        ORDER BY u.full_name ASC
    ");
    $stmt->execute([$userId, $userId, $userId]);
    $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'friends' => $friends
    ]);
    
} catch (Exception $e) {
    error_log("Get friends error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>