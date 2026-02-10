<?php
// update_typing_status.php
require_once 'config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['user_id']) || !isset($data['conversation_with_id'])) {
    echo json_encode(['error' => 'Missing parameters']);
    exit();
}

$userId = (int)$data['user_id'];
$conversationWithId = (int)$data['conversation_with_id'];
$isTyping = isset($data['is_typing']) ? (bool)$data['is_typing'] : false;

try {
    // Check if typing status record exists
    $stmt = $pdo->prepare("SELECT id FROM typing_status WHERE user_id = ? AND conversation_with_id = ?");
    $stmt->execute([$userId, $conversationWithId]);
    $exists = $stmt->fetch();
    
    if ($exists) {
        // Update existing record
        $stmt = $pdo->prepare("
            UPDATE typing_status 
            SET is_typing = ?, last_updated = NOW() 
            WHERE user_id = ? AND conversation_with_id = ?
        ");
        $stmt->execute([$isTyping, $userId, $conversationWithId]);
    } else {
        // Insert new record
        $stmt = $pdo->prepare("
            INSERT INTO typing_status (user_id, conversation_with_id, is_typing) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$userId, $conversationWithId, $isTyping]);
    }
    
    // Clean up old records (older than 1 minute)
    $stmt = $pdo->prepare("DELETE FROM typing_status WHERE last_updated < NOW() - INTERVAL 1 MINUTE");
    $stmt->execute();
    
    echo json_encode(['success' => true, 'is_typing' => $isTyping]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>