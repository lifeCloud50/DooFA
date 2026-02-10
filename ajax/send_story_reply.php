<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['story_id']) || !isset($data['user_id']) || !isset($data['message'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit();
}

$storyId = (int)$data['story_id'];
$userId = (int)$data['user_id'];
$message = trim($data['message']);
$currentUserId = $_SESSION['user_id'];

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit();
}

try {
    $pdo = Database::getConnection();
    
    // Insert into story replies table
    $stmt = $pdo->prepare("
        INSERT INTO story_replies (story_id, user_id, reply_text, created_at) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$storyId, $currentUserId, $message]);
    
    // Send notification to story owner
    $stmt = $pdo->prepare("SELECT user_id FROM stories WHERE id = ?");
    $stmt->execute([$storyId]);
    $story = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($story && $story['user_id'] != $currentUserId) {
        // Get current user info
        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$currentUserId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Send notification
        $notificationMessage = "{$user['full_name']} replied to your story";
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, message, reference_id, created_at) 
            VALUES (?, 'story_reply', ?, ?, NOW())
        ");
        $stmt->execute([$story['user_id'], $notificationMessage, $storyId]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Reply sent successfully']);
    
} catch (Exception $e) {
    error_log("Send story reply error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to send reply']);
}
?>