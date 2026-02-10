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
    $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Build query with optional search
    $sql = "
        SELECT 
            id, 
            username, 
            full_name, 
            COALESCE(profile_pic, 'default_profile.jpg') as profile_pic
        FROM users 
        WHERE id != ? 
    ";
    
    $params = [$currentUserId];
    
    if (!empty($searchTerm)) {
        $sql .= " AND (username LIKE ? OR full_name LIKE ?) ";
        $searchParam = "%" . $searchTerm . "%";
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    $sql .= " ORDER BY full_name ASC LIMIT 50";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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