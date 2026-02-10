<?php
// send_message.php
require_once 'config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    exit('Not authenticated');
}

$currentUserId = $_SESSION['user_id'];
$receiverId = $_POST['receiver_id'] ?? 0;
$message = trim($_POST['message'] ?? '');
$replyToId = $_POST['reply_to_id'] ?? null;

if ($receiverId <= 0) {
    exit('Invalid receiver');
}

try {
    $mediaUrl = null;
    $mediaType = null;
    
    // Handle file upload
    if (isset($_FILES['message_image']) && $_FILES['message_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['message_image'];
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/quicktime'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            exit('Invalid file type');
        }
        
        // Validate file size (10MB max)
        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            exit('File too large. Maximum size is 10MB');
        }
        
        // Create uploads directory if it doesn't exist
        $uploadDir = 'uploads/messages/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $extension;
        $uploadPath = $uploadDir . $filename;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $mediaUrl = $uploadPath;
            $mediaType = strpos($fileType, 'image/') === 0 ? 'image' : 'video';
        }
    }
    
    // Insert message into database
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, content, media_url, media_type) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$currentUserId, $receiverId, $message, $mediaUrl, $mediaType]);
    
    $messageId = $pdo->lastInsertId();
    
    // Handle reply if exists
    if ($replyToId) {
        $stmt = $pdo->prepare("
            INSERT INTO message_replies (original_message_id, reply_message_id) 
            VALUES (?, ?)
        ");
        $stmt->execute([$replyToId, $messageId]);
    }
    
    echo 'success';
    
} catch (PDOException $e) {
    error_log("Message send error: " . $e->getMessage());
    echo 'Error: ' . $e->getMessage();
}
?>