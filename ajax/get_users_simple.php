<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

try {
    $pdo = Database::getConnection();
    $currentUserId = $_SESSION['user_id'];
    
    // Simple query - just get basic user info
    $stmt = $pdo->prepare("
        SELECT 
            id, 
            username, 
            full_name, 
            COALESCE(profile_pic, 'default_profile.jpg') as profile_pic
        FROM users 
        WHERE id != ? 
        ORDER BY full_name ASC
    ");
    
    $stmt->execute([$currentUserId]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'users' => $users,
        'count' => count($users)
    ]);
    
} catch (Exception $e) {
    error_log("Get users error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to load users',
        'users' => []
    ]);
}
?>