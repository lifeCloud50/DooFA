<?php
require_once 'config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    exit('Not authenticated');
}

$messageId = (int)$_POST['message_id'] ?? 0;
$content = trim($_POST['content'] ?? '');

if ($messageId <= 0 || empty($content)) {
    exit('Invalid parameters');
}

try {
    // Check ownership
    $stmt = $pdo->prepare("SELECT id FROM messages WHERE id = ? AND sender_id = ?");
    $stmt->execute([$messageId, $_SESSION['user_id']]);
    
    if (!$stmt->fetch()) {
        exit('Not authorized');
    }
    
    // Update message
    $stmt = $pdo->prepare("UPDATE messages SET content = ? WHERE id = ?");
    $stmt->execute([$content, $messageId]);
    
    echo 'OK';
} catch (PDOException $e) {
    error_log("Edit error: " . $e->getMessage());
    echo 'Error';
}
?>