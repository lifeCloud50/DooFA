<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode([]);
    exit();
}

$userId = $_SESSION['user_id'];
$notifications = getNotifications($pdo, $userId, 20);

// Format notifications
$formattedNotifications = [];
foreach ($notifications as $notification) {
    $timeAgo = getTimeAgo($notification['created_at']);
    
    $formattedNotifications[] = [
        'id' => $notification['id'],
        'type' => $notification['type'],
        'message' => $notification['message'],
        'reference_id' => $notification['reference_id'],
        'is_read' => $notification['is_read'],
        'time_ago' => $timeAgo
    ];
}

echo json_encode($formattedNotifications);

function getTimeAgo($timestamp) {
    $time = strtotime($timestamp);
    $timeDiff = time() - $time;
    
    if ($timeDiff < 60) {
        return 'Just now';
    } elseif ($timeDiff < 3600) {
        $mins = floor($timeDiff / 60);
        return $mins . ' min' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($timeDiff < 86400) {
        $hours = floor($timeDiff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } else {
        $days = floor($timeDiff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }
}
?>