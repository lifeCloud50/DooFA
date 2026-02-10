<?php
require_once 'config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    exit('Not authenticated');
}

$messageId = (int)$_POST['message_id'] ?? 0;
$reaction = $_POST['reaction'] ?? '';

if ($messageId <= 0 || empty($reaction)) {
    exit('Invalid parameters');
}

try {
    // Check if user already reacted
    $stmt = $pdo->prepare("SELECT id FROM message_reactions WHERE message_id = ? AND user_id = ?");
    $stmt->execute([$messageId, $_SESSION['user_id']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update existing reaction
        $stmt = $pdo->prepare("UPDATE message_reactions SET reaction = ? WHERE id = ?");
        $stmt->execute([$reaction, $existing['id']]);
    } else {
        // Add new reaction
        $stmt = $pdo->prepare("INSERT INTO message_reactions (message_id, user_id, reaction) VALUES (?, ?, ?)");
        $stmt->execute([$messageId, $_SESSION['user_id'], $reaction]);
    }
    
    echo 'OK';
} catch (PDOException $e) {
    error_log("Reaction error: " . $e->getMessage());
    echo 'Error';
}
?>