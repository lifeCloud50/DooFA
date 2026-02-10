<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Post ID required']);
    exit();
}

$postId = (int)$_GET['id'];
$userId = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT p.* 
        FROM posts p
        WHERE p.id = ? AND p.user_id = ?
    ");
    $stmt->execute([$postId, $userId]);
    $post = $stmt->fetch();
    
    if ($post) {
        echo json_encode(['success' => true, 'post' => $post]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Post not found or access denied']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>