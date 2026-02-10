<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to access users']);
    exit();
}

try {
    // Get database connection
    $pdo = Database::getConnection();
    $currentUserId = $_SESSION['user_id'];
    
    // Get all active users except current user
    // Order by last activity or online status
    $stmt = $pdo->prepare("
        SELECT 
            id, 
            username, 
            full_name, 
            profile_pic,
            is_verified,
            is_online,
            last_activity,
            (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = users.id) as is_following
        FROM users 
        WHERE id != ? 
        AND status = 'active'
        ORDER BY 
            is_online DESC,
            last_activity DESC,
            full_name ASC
        LIMIT 100
    ");
    
    $stmt->execute([$currentUserId, $currentUserId]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format user data
    foreach ($users as &$user) {
        // Ensure profile pic has default
        if (empty($user['profile_pic'])) {
            $user['profile_pic'] = 'default_profile.jpg';
        }
        
        // Calculate last seen time
        if ($user['is_online']) {
            $user['status'] = 'Online';
        } else if (!empty($user['last_activity'])) {
            $lastActivity = strtotime($user['last_activity']);
            $currentTime = time();
            $timeDiff = $currentTime - $lastActivity;
            
            if ($timeDiff < 60) {
                $user['status'] = 'Just now';
            } else if ($timeDiff < 3600) {
                $minutes = floor($timeDiff / 60);
                $user['status'] = $minutes . ' min ago';
            } else if ($timeDiff < 86400) {
                $hours = floor($timeDiff / 3600);
                $user['status'] = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
            } else {
                $user['status'] = date('M d', $lastActivity);
            }
        } else {
            $user['status'] = 'Offline';
        }
        
        // Convert boolean values
        $user['is_following'] = (bool)$user['is_following'];
        $user['is_online'] = (bool)$user['is_online'];
        $user['is_verified'] = (bool)$user['is_verified'];
    }
    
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