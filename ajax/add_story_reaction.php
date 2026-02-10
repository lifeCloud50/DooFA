<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['story_id']) || !isset($_POST['reaction'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$storyId = (int)$_POST['story_id'];
$reaction = $_POST['reaction'];
$userId = $_SESSION['user_id'];

try {
    // Check if story exists
    $stmt = $pdo->prepare("SELECT user_id FROM stories WHERE id = ? AND expires_at > NOW()");
    $stmt->execute([$storyId]);
    $story = $stmt->fetch();
    
    if (!$story) {
        echo json_encode(['success' => false, 'message' => 'Story not found or expired']);
        exit();
    }
    
    // Add reaction
    $stmt = $pdo->prepare("
        INSERT INTO story_reactions (story_id, user_id, reaction) 
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)
    ");
    $stmt->execute([$storyId, $userId, $reaction]);
    
    // Send notification if not own story
    if ($story['user_id'] != $userId) {
        $currentUser = getCurrentUser($pdo);
        $message = $reaction . " " . $currentUser['full_name'] . " reacted to your story";
        addNotification($pdo, $story['user_id'], 'story_reaction', $message, $storyId);
    }
    
    echo json_encode(['success' => true, 'message' => 'Reaction added']);
    
} catch (Exception $e) {
    error_log("Add story reaction error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>