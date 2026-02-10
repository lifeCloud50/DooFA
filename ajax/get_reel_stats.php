<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['reel_id'])) {
    echo json_encode(['success' => false, 'message' => 'Reel ID required']);
    exit();
}

$reelId = (int)$_GET['reel_id'];

try {
    $pdo = Database::getConnection();
    
    // Get like count
    $stmt = $pdo->prepare("SELECT COUNT(*) as likes FROM likes WHERE post_id = ?");
    $stmt->execute([$reelId]);
    $likes = $stmt->fetch()['likes'];
    
    // Get comment count
    $stmt = $pdo->prepare("SELECT COUNT(*) as comments FROM comments WHERE post_id = ?");
    $stmt->execute([$reelId]);
    $comments = $stmt->fetch()['comments'];
    
    // Get share count (you'll need to implement shares tracking)
    $shares = 0; // Default for now
    
    echo json_encode([
        'success' => true,
        'likes' => $likes,
        'comments' => $comments,
        'shares' => $shares
    ]);
    
} catch (Exception $e) {
    error_log("Get reel stats error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load stats']);
}
?>