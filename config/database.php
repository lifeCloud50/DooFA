<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$host = 'localhost';
$dbname = 'social_app';
$username = 'root';
$password = '';


try {   
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if user has active stories
function userHasActiveStories($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM stories 
        WHERE user_id = ? 
        AND expires_at > NOW()
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() > 0;
}

// Check if user has viewed a story
function hasViewedUserStories($pdo, $storyUserId, $viewerId) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM story_views sv
        JOIN stories s ON sv.story_id = s.id
        WHERE s.user_id = ? AND sv.user_id = ?
    ");
    $stmt->execute([$storyUserId, $viewerId]);
    return $stmt->fetchColumn() > 0;
}

// Check if user has viewed a specific story
function hasViewedStory($pdo, $storyId, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM story_views WHERE story_id = ? AND user_id = ?");
    $stmt->execute([$storyId, $userId]);
    return $stmt->fetchColumn() > 0;
}

// Record story view
function recordStoryView($pdo, $storyId, $userId) {
    try {
        // Check if already viewed
        if (!hasViewedStory($pdo, $storyId, $userId)) {
            // Add view record
            $stmt = $pdo->prepare("
                INSERT INTO story_views (story_id, user_id) 
                VALUES (?, ?)
            ");
            $stmt->execute([$storyId, $userId]);
            
            // Update view count
            $stmt = $pdo->prepare("
                UPDATE stories 
                SET view_count = view_count + 1 
                WHERE id = ?
            ");
            $stmt->execute([$storyId]);
            
            return true;
        }
        return false;
    } catch (Exception $e) {
        error_log("Story view error: " . $e->getMessage());
        return false;
    }
}

// Get story viewers
function getStoryViewers($pdo, $storyId) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.username, u.profile_pic, sv.viewed_at
        FROM story_views sv
        JOIN users u ON sv.user_id = u.id
        WHERE sv.story_id = ?
        ORDER BY sv.viewed_at DESC
    ");
    $stmt->execute([$storyId]);
    return $stmt->fetchAll();
}

// Get user's active stories
function getUserActiveStories($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT s.*, u.username, u.full_name, u.profile_pic, u.is_verified
        FROM stories s
        JOIN users u ON s.user_id = u.id
        WHERE s.user_id = ? 
        AND s.expires_at > NOW()
        ORDER BY s.created_at ASC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin($pdo) {
    if (!isLoggedIn()) return false;
    
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    return $user && $user['is_admin'];
}

// Get current user
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Add notification
function addNotification($pdo, $userId, $type, $message, $referenceId = null) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, reference_id) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, $type, $message, $referenceId]);
}



// ... existing code ...

// Generate video thumbnail
function generateVideoThumbnail($videoPath, $thumbnailPath, $time = 1) {
    if (!extension_loaded('ffmpeg')) {
        // If ffmpeg is not available, use a placeholder
        copy('assets/video-placeholder.jpg', $thumbnailPath);
        return true;
    }
    
    $command = sprintf(
        'ffmpeg -i %s -ss %s -vframes 1 -vf "scale=320:240" -f image2 %s 2>&1',
        escapeshellarg($videoPath),
        escapeshellarg($time),
        escapeshellarg($thumbnailPath)
    );
    
    exec($command, $output, $returnCode);
    
    return $returnCode === 0;
}

// Check if file is video
function isVideoFile($fileType) {
    $videoTypes = [
        'video/mp4',
        'video/mpeg',
        'video/quicktime',
        'video/x-msvideo',
        'video/x-ms-wmv',
        'video/webm',
        'video/ogg',
        'video/x-flv',
        'video/3gpp',
        'video/3gpp2'
    ];
    
    return in_array($fileType, $videoTypes);
}

// Check if file is image
function isImageFile($fileType) {
    $imageTypes = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',
        'image/bmp'
    ];
    
    return in_array($fileType, $imageTypes);
}

// Get media type

// Get unread notification count
function getUnreadNotificationCount($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}
// Get story image URL with fallback
function getStoryImageUrl($imageName) {
    $path = 'uploads/stories/' . $imageName;
    if (file_exists($path)) {
        return $path;
    }
    return 'https://via.placeholder.com/80x80?text=Story';
}

// Add these functions to config/database.php

function getMediaType($fileType) {
    $imageTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $videoTypes = ['video/mp4', 'video/mpeg', 'video/ogg', 'video/webm'];
    
    if (in_array($fileType, $imageTypes)) {
        return 'image';
    } elseif (in_array($fileType, $videoTypes)) {
        return 'video';
    }
    
    return null;
}

function createThumbnail($sourcePath, $destPath, $width, $height) {
    try {
        $info = getimagesize($sourcePath);
        $mime = $info['mime'];
        
        switch ($mime) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $image = imagecreatefrompng($sourcePath);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($sourcePath);
                break;
            case 'image/webp':
                $image = imagecreatefromwebp($sourcePath);
                break;
            default:
                return false;
        }
        
        $srcWidth = imagesx($image);
        $srcHeight = imagesy($image);
        
        $thumb = imagecreatetruecolor($width, $height);
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $width, $height, $srcWidth, $srcHeight);
        
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($thumb, $destPath, 85);
                break;
            case 'image/png':
                imagepng($thumb, $destPath, 8);
                break;
            case 'image/gif':
                imagegif($thumb, $destPath);
                break;
            case 'image/webp':
                imagewebp($thumb, $destPath, 85);
                break;
        }
        
        imagedestroy($image);
        imagedestroy($thumb);
        
        return true;
    } catch (Exception $e) {
        error_log("Thumbnail creation error: " . $e->getMessage());
        return false;
    }
}

// Get profile image URL with fallback
function getProfileImageUrl($imageName) {
    $path = 'uploads/profile/' . $imageName;
    if (file_exists($path)) {
        return $path;
    }
    return 'https://via.placeholder.com/80x80?text=Profile';
}
// Get notifications
function getNotifications($pdo, $userId, $limit = 10) {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
?>
