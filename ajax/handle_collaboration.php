<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['user_id'];

if (!isset($data['post_id']) || !isset($data['response'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit();
}

$postId = (int)$data['post_id'];
$response = $data['response']; // 'accepted' or 'rejected'
$notificationId = isset($data['notification_id']) ? (int)$data['notification_id'] : null;

try {
    // Check if collaboration exists and user is the invited collaborator
    $stmt = $pdo->prepare("
        SELECT pc.*, p.user_id as post_owner
        FROM post_collaborations pc
        JOIN posts p ON pc.post_id = p.id
        WHERE pc.post_id = ? AND pc.user_id = ? AND pc.status = 'pending'
    ");
    $stmt->execute([$postId, $userId]);
    $collaboration = $stmt->fetch();
    
    if (!$collaboration) {
        echo json_encode(['success' => false, 'message' => 'Collaboration not found or already processed']);
        exit();
    }
    
    // Update collaboration status
    $stmt = $pdo->prepare("
        UPDATE post_collaborations 
        SET status = ?, updated_at = NOW() 
        WHERE post_id = ? AND user_id = ?
    ");
    $stmt->execute([$response, $postId, $userId]);
    
    // If accepted, update post collaboration status
    if ($response === 'accepted') {
        // Check if all collaborators have accepted
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as pending_count 
            FROM post_collaborations 
            WHERE post_id = ? AND status = 'pending'
        ");
        $stmt->execute([$postId]);
        $pending = $stmt->fetch()['pending_count'];
        
        if ($pending === 0) {
            // All collaborators accepted, update post status
            $stmt = $pdo->prepare("
                UPDATE posts 
                SET collaboration_status = 'accepted' 
                WHERE id = ?
            ");
            $stmt->execute([$postId]);
            
            // Notify post owner
            $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $collaborator = $stmt->fetch();
            
            $message = "✅ " . htmlspecialchars($collaborator['full_name']) . " accepted your collaboration request";
            
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, message, reference_id) 
                VALUES (?, 'collaboration', ?, ?)
            ");
            $stmt->execute([$collaboration['post_owner'], $message, $postId]);
        }
    }
    
    // Mark notification as read if notification_id provided
    if ($notificationId) {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$notificationId, $userId]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Collaboration ' . $response . ' successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Handle collaboration error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>