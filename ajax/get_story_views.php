<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if (!isset($_GET['story_id'])) {
    echo json_encode(['success' => false, 'message' => 'Story ID required']);
    exit();
}

$storyId = (int)$_GET['story_id'];

try {
    $pdo = Database::getConnection();
    
    // Get story views with user info
    $stmt = $pdo->prepare("
        SELECT sv.*, u.username, u.full_name, u.profile_pic 
        FROM story_views sv
        JOIN users u ON sv.user_id = u.id
        WHERE sv.story_id = ?
        ORDER BY sv.viewed_at DESC
    ");
    $stmt->execute([$storyId]);
    $views = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate time ago
    foreach ($views as &$view) {
        $viewedTime = strtotime($view['viewed_at']);
        $currentTime = time();
        $timeDiff = $currentTime - $viewedTime;
        
        if ($timeDiff < 60) {
            $view['time_ago'] = 'Just now';
        } elseif ($timeDiff < 3600) {
            $minutes = floor($timeDiff / 60);
            $view['time_ago'] = $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
        } elseif ($timeDiff < 86400) {
            $hours = floor($timeDiff / 3600);
            $view['time_ago'] = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } else {
            $view['time_ago'] = date('M j, Y g:i A', $viewedTime);
        }
    }
    
    echo json_encode([
        'success' => true,
        'views' => $views
    ]);
    
} catch (Exception $e) {
    error_log("Get story views error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load story views']);
}
?>