<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['story_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$storyId = (int)$_POST['story_id'];
$userId = $_SESSION['user_id'];

try {
    // Check if story exists and belongs to user (optional)
    $stmt = $pdo->prepare("SELECT id FROM stories WHERE id = ? AND expires_at > NOW()");
    $stmt->execute([$storyId]);
    
    if ($stmt->fetch()) {
        // Record view
        $success = recordStoryView($pdo, $storyId, $userId);
        echo json_encode(['success' => $success]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Story not found or expired']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>