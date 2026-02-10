<?php
require_once 'config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    exit('Not authenticated');
}

$messageId = (int)$_POST['message_id'] ?? 0;

if ($messageId <= 0) {
    exit('Invalid parameters');
}

try {
    // Get message to check ownership
    $stmt = $pdo->prepare("SELECT sender_id FROM messages WHERE id = ?");
    $stmt->execute([$messageId]);
    $message = $stmt->fetch();
    
    if (!$message) {
        exit('Message not found');
    }
    
    if ($message['sender_id'] == $_SESSION['user_id']) {
        // Delete for everyone
        $stmt = $pdo->prepare("UPDATE messages SET is_deleted = 1 WHERE id = ?");
        $stmt->execute([$messageId]);
    } else {
        // For receiver, we could implement "delete for me" logic
        // For now, just mark as deleted for receiver
        exit('Delete for me feature coming soon');
    }
    
    echo 'OK';
} catch (PDOException $e) {
    error_log("Delete error: " . $e->getMessage());
    echo 'Error';
}
?>