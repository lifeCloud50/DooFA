<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['story_id']) || !isset($_POST['message'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$storyId = (int)$_POST['story_id'];
$message = trim($_POST['message']);
$userId = $_SESSION['user_id'];

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit();
}

try {
    // Check if story exists
    $stmt = $pdo->prepare("SELECT user_id FROM stories WHERE id = ? AND expires_at > NOW()");
    $stmt->execute([$storyId]);
    $story = $stmt->fetch();
    
    if (!$story) {
        echo json_encode(['success' => false, 'message' => 'Story not found or expired']);
        exit();
    }
    
    // Add reply
    $stmt = $pdo->prepare("
        INSERT INTO story_replies (story_id, user_id, message) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$storyId, $userId, htmlspecialchars($message)]);
    
    // Send notification
    if ($story['user_id'] != $userId) {
        $currentUser = getCurrentUser($pdo);
        $notificationMessage = "💬 " . $currentUser['full_name'] . " replied to your story: " . substr($message, 0, 50) . "...";
        addNotification($pdo, $story['user_id'], 'story_reply', $notificationMessage, $storyId);
    }
    
    echo json_encode(['success' => true, 'message' => 'Reply sent']);
    
} catch (Exception $e) {
    error_log("Add story reply error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>