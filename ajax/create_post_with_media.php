<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

if (!function_exists('getCurrentUser')) {
    function getCurrentUser($pdo) {
        if (!isset($_SESSION['user_id'])) return null;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}


header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to create posts']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get current user
$userId = $_SESSION['user_id'];
$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit();
};


function sendNotification($pdo, $userId, $type, $message, $referenceId) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, message, reference_id, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $type, $message, $referenceId]);
        
        // Update user's notification count
        $pdo->prepare("UPDATE users SET notification_count = notification_count + 1 WHERE id = ?")
            ->execute([$userId]);
            
    } catch (Exception $e) {
        error_log("Notification error: " . $e->getMessage());
    }
}

function getPostWithDetails($pdo, $postId, $currentUserId) {
    try {
        // Get post with user details
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   u.username, 
                   u.full_name, 
                   u.profile_pic, 
                   u.is_verified,
                   (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                   (SELECT COUNT(*) FROM post_views WHERE post_id = p.id) as view_count,
                   (SELECT COUNT(*) FROM post_collaborators WHERE post_id = p.id AND status = 'accepted') as collaborator_count,
                   EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked
            FROM posts p
            JOIN users u ON p.user_id = u.id
            WHERE p.id = ?
            GROUP BY p.id
        ");
        $stmt->execute([$currentUserId, $postId]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$post) {
            return null;
        }
        
        // Get media files
        $mediaStmt = $pdo->prepare("
            SELECT media_url, media_type 
            FROM post_media 
            WHERE post_id = ? 
            ORDER BY position
        ");
        $mediaStmt->execute([$postId]);
        $media = $mediaStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format media for response
        $post['media'] = $media;
        
        // Get collaborators
        if (!empty($post['collaborators'])) {
            $collabIds = json_decode($post['collaborators'], true);
            if (is_array($collabIds) && !empty($collabIds)) {
                $placeholders = str_repeat('?,', count($collabIds) - 1) . '?';
                $collabStmt = $pdo->prepare("
                    SELECT id, username, full_name, profile_pic, is_verified 
                    FROM users 
                    WHERE id IN ($placeholders)
                ");
                $collabStmt->execute($collabIds);
                $post['collaborators_list'] = $collabStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
        
        // Get tagged users
        $taggedStmt = $pdo->prepare("
            SELECT u.id, u.username, u.full_name, u.profile_pic 
            FROM post_tags pt
            JOIN users u ON pt.user_id = u.id
            WHERE pt.post_id = ?
        ");
        $taggedStmt->execute([$postId]);
        $post['tagged_users'] = $taggedStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate time ago
        $createdTime = strtotime($post['created_at']);
        $currentTime = time();
        $timeDiff = $currentTime - $createdTime;
        
        if ($timeDiff < 60) {
            $post['time_ago'] = 'Just now';
        } elseif ($timeDiff < 3600) {
            $minutes = floor($timeDiff / 60);
            $post['time_ago'] = $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
        } elseif ($timeDiff < 86400) {
            $hours = floor($timeDiff / 3600);
            $post['time_ago'] = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($timeDiff < 604800) {
            $days = floor($timeDiff / 86400);
            $post['time_ago'] = $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } else {
            $post['time_ago'] = date('M d, Y', $createdTime);
        }
        
        // Convert to integers
        $post['like_count'] = (int)$post['like_count'];
        $post['comment_count'] = (int)$post['comment_count'];
        $post['view_count'] = (int)$post['view_count'];
        $post['collaborator_count'] = (int)$post['collaborator_count'];
        $post['is_liked'] = (bool)$post['is_liked'];
        
        return $post;
        
    } catch (Exception $e) {
        error_log("Get post details error: " . $e->getMessage());
        return null;
    }
};

// Get form data
$content = isset($_POST['content']) ? trim($_POST['content']) : '';
$privacy = isset($_POST['privacy']) ? $_POST['privacy'] : 'public';
$feeling = isset($_POST['feeling']) ? $_POST['feeling'] : '';
$location = isset($_POST['location']) ? $_POST['location'] : '';
$collaborators = isset($_POST['collaborators']) ? $_POST['collaborators'] : '';
$taggedUsers = isset($_POST['tagged_users']) ? $_POST['tagged_users'] : '';

// Validate content
$hasMedia = isset($_FILES['media']) && isset($_FILES['media']['name'][0]) && !empty($_FILES['media']['name'][0]);
if (empty($content) && !$hasMedia) {
    echo json_encode(['success' => false, 'message' => 'Post content or media is required']);
    exit();
}

if (strlen($content) > 2000) {
    echo json_encode(['success' => false, 'message' => 'Post is too long (max 2000 characters)']);
    exit();
}

// Parse collaborators and tagged users
$collaboratorIds = !empty($collaborators) ? explode(',', $collaborators) : [];
$taggedUserIds = !empty($taggedUsers) ? explode(',', $taggedUsers) : [];

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Prepare post data
    $postData = [
        'user_id' => $userId,
        'content' => htmlspecialchars($content, ENT_QUOTES, 'UTF-8'),
        'privacy' => $privacy,
        'feeling' => $feeling,
        'location' => $location,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Insert post
    $stmt = $pdo->prepare("
        INSERT INTO posts (user_id, content, privacy, feeling, location, created_at) 
        VALUES (:user_id, :content, :privacy, :feeling, :location, :created_at)
    ");
    $stmt->execute($postData);
    
    $postId = $pdo->lastInsertId();
    
    // Handle media uploads
    if ($hasMedia) {
        $uploadDir = '../uploads/posts/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $mediaCount = count($_FILES['media']['name']);
        $mediaUrls = [];
        
        for ($i = 0; $i < $mediaCount; $i++) {
            if ($_FILES['media']['error'][$i] === UPLOAD_ERR_OK) {
                $fileName = $_FILES['media']['name'][$i];
                $fileTmp = $_FILES['media']['tmp_name'][$i];
                $fileSize = $_FILES['media']['size'][$i];
                $fileType = $_FILES['media']['type'][$i];
                
                // Validate file
                if (!validateFile($fileName, $fileTmp, $fileSize, $fileType)) {
                    throw new Exception('Invalid file: ' . $fileName);
                }
                
                // Generate unique filename
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $uniqueName = uniqid() . '_' . time() . '_' . $i . '.' . $fileExt;
                $targetPath = $uploadDir . $uniqueName;
                
                // Move uploaded file
                if (move_uploaded_file($fileTmp, $targetPath)) {
                    // Determine media type
                    $mediaType = strpos($fileType, 'image/') === 0 ? 'image' : 'video';
                    
                    // Insert into post_media table
                    $mediaStmt = $pdo->prepare("
                        INSERT INTO post_media (post_id, media_url, media_type, position) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $mediaStmt->execute([$postId, $uniqueName, $mediaType, $i]);
                    
                    $mediaUrls[] = [
                        'url' => $uniqueName,
                        'type' => $mediaType
                    ];
                }
            }
        }
        
        // Update post with media info (for backward compatibility)
        if (!empty($mediaUrls)) {
            $firstMedia = $mediaUrls[0];
            $mediaType = $firstMedia['type'];
            
            // Update post with first media as main image/video
            $updateStmt = $pdo->prepare("
                UPDATE posts 
                SET image = ?, video = ?, media_type = ? 
                WHERE id = ?
            ");
            
if ($mediaType === 'image') {
    $updateStmt->execute([$firstMedia['url'], null, 'image', $postId]);
} else {
    $updateStmt->execute([null, $firstMedia['url'], 'video', $postId]);
}

        }
    }
    
    // Handle collaborators
    if (!empty($collaboratorIds)) {
        foreach ($collaboratorIds as $collaboratorId) {
            $collaboratorId = intval(trim($collaboratorId));
            if ($collaboratorId > 0 && $collaboratorId != $userId) {
                // Check if user exists
                $checkStmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $checkStmt->execute([$collaboratorId]);
                
                if ($checkStmt->fetch()) {
                    // Add collaborator
                    $collabStmt = $pdo->prepare("
                        INSERT INTO post_collaborators (post_id, user_id, status) 
                        VALUES (?, ?, 'pending')
                    ");
                    $collabStmt->execute([$postId, $collaboratorId]);
                    
                    // Send notification
                    sendNotification(
                        $pdo,
                        $collaboratorId,
                        'collaboration',
                        "{$currentUser['full_name']} invited you to collaborate on a post",
                        $postId
                    );
                }
            }
        }
        
        // Update post as collaboration
        $pdo->prepare("UPDATE posts SET collaborators = ? WHERE id = ?")
            ->execute([json_encode($collaboratorIds), $postId]);
    }
    
    // Handle tagged users
    if (!empty($taggedUserIds)) {
        foreach ($taggedUserIds as $taggedUserId) {
            $taggedUserId = intval(trim($taggedUserId));
            if ($taggedUserId > 0 && $taggedUserId != $userId) {
                // Check if user exists
                $checkStmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $checkStmt->execute([$taggedUserId]);
                
                if ($checkStmt->fetch()) {
                    // Add tag
                    $tagStmt = $pdo->prepare("
                        INSERT INTO post_tags (post_id, user_id) 
                        VALUES (?, ?)
                    ");
                    $tagStmt->execute([$postId, $taggedUserId]);
                    
                    // Send notification
                    sendNotification(
                        $pdo,
                        $taggedUserId,
                        'tag',
                        "{$currentUser['full_name']} tagged you in a post",
                        $postId
                    );
                }
            }
        }
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Get the created post with full details
    $post = getPostWithDetails($pdo, $postId, $userId);
    
    echo json_encode([
        'success' => true,
        'message' => 'Post created successfully',
        'post' => $post
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Create post error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to create post: ' . $e->getMessage()
    ]);
}

// Helper functions

function validateFile($fileName, $fileTmp, $fileSize, $fileType) {
    // Allowed file types
    $allowedTypes = [
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
        'video/mp4', 'video/mpeg', 'video/quicktime'
    ];
    
    // File size limits: 10MB for images, 50MB for videos
    $maxImageSize = 10 * 1024 * 1024; // 10MB
    $maxVideoSize = 50 * 1024 * 1024; // 50MB
    
    // Check file type
    if (!in_array($fileType, $allowedTypes)) {
        return false;
    }
    
    // Check file size
    if (strpos($fileType, 'image/') === 0 && $fileSize > $maxImageSize) {
        return false;
    }
    
    if (strpos($fileType, 'video/') === 0 && $fileSize > $maxVideoSize) {
        return false;
    }
    
    // Additional security checks
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedType = finfo_file($finfo, $fileTmp);
    finfo_close($finfo);
    
    if ($detectedType !== $fileType) {
        return false;
    }
    
    return true;
}


?>  