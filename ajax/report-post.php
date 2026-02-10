<?php
require_once '../config/database.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to report posts']);
    exit();
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

// Validate data
if (empty($data)) {
    echo json_encode(['success' => false, 'message' => 'No data received']);
    exit();
}

$reporterId = $_SESSION['user_id'];
$postId = $data['post_id'] ?? 0;
$reason = $data['reason'] ?? '';
$description = $data['description'] ?? '';

// Validate required fields
if ($postId <= 0 || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Invalid post or reason']);
    exit();
}

try {
    // Check if post exists
    $stmt = $pdo->prepare("SELECT id, user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Check if user has already reported this post (within last 24 hours)
    $stmt = $pdo->prepare("
        SELECT id FROM post_reports 
        WHERE reporter_id = ? AND post_id = ? 
        AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
    ");
    $stmt->execute([$reporterId, $postId]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already reported this post recently']);
        exit();
    }
    
    // Insert report with proper field mapping
    $stmt = $pdo->prepare("
        INSERT INTO post_reports (reporter_id, post_id, reason, description, report_type, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    
    // Execute with correct parameter order
    $stmt->execute([
        $reporterId,
        $postId,
        $description,  // This should be the description
        $reason,       // This should be the reason
        $reason        // Using reason as report_type for now
    ]);
    
    $reportId = $pdo->lastInsertId();
    
    // Log the report
    error_log("Report submitted - ID: $reportId, Post: $postId, Reporter: $reporterId");
    
    // Send success response
    echo json_encode([
        'success' => true, 
        'message' => 'Report submitted successfully. Thank you for keeping our community safe.',
        'report_id' => $reportId
    ]);
    
} catch (PDOException $e) {
    error_log("Report submission error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>