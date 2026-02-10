<?php
require_once 'config/database.php';
require_once 'ai_genie.php';

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['user_id'];
$messageId = $data['message_id'] ?? 0;
$isHelpful = $data['is_helpful'] ?? false;

// Create feedback table if not exists
$pdo->exec("
    CREATE TABLE IF NOT EXISTS ai_feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        message_id INT NOT NULL,
        is_helpful BOOLEAN,
        feedback_text TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
    )
");

// Store feedback
$stmt = $pdo->prepare("
    INSERT INTO ai_feedback (user_id, message_id, is_helpful) 
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE 
    is_helpful = VALUES(is_helpful),
    created_at = CURRENT_TIMESTAMP
");
$stmt->execute([$userId, $messageId, $isHelpful ? 1 : 0]);

echo json_encode(['success' => true, 'message' => 'Feedback saved']);
?>