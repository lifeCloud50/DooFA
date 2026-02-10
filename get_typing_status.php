<?php
// get_typing_status.php
require_once 'config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_GET['user_id']) || !isset($_GET['conversation_with_id'])) {
    echo json_encode(['error' => 'Missing parameters']);
    exit();
}

$userId = (int)$_GET['user_id'];
$conversationWithId = (int)$_GET['conversation_with_id'];

try {
    // Get typing status
    $stmt = $pdo->prepare("
        SELECT user_id, is_typing 
        FROM typing_status 
        WHERE user_id = ? AND conversation_with_id = ? 
        AND last_updated > NOW() - INTERVAL 3 SECOND
    ");
    $stmt->execute([$userId, $conversationWithId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo json_encode($result);
    } else {
        echo json_encode(['user_id' => $userId, 'is_typing' => false]);
    }
    
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>