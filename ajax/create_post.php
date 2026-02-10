<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to create posts']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['content'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$content = trim($_POST['content']);
$userId = $_SESSION['user_id'];

// Validate content
if (empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Post content cannot be empty']);
    exit();
}

if (strlen($content) > 2000) {
    echo json_encode(['success' => false, 'message' => 'Post is too long (max 2000 characters)']);
    exit();
}

try {
    // Sanitize content
    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    
    // Handle image upload
    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // Validate image
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = $_FILES['image']['type'];
        $fileSize = $_FILES['image']['size'];
        $maxSize = 10 * 1024 * 1024; // 10MB
        
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid image type. Only JPG, PNG, GIF, and WebP are allowed']);
            exit();
        }
        
        if ($fileSize > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'Image is too large (max 10MB)']);
            exit();
        }
        
        // Create uploads directory if it doesn't exist
        $uploadDir = '../uploads/posts/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Generate unique filename
        $fileExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $fileExt;
        $targetFile = $uploadDir . $fileName;
        
        // Move uploaded file
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $imagePath = $fileName;
            
            // Optional: Create thumbnail
            createThumbnail($targetFile, $uploadDir . 'thumb_' . $fileName, 300, 300);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
            exit();
        }
    }
    
    // Create post
    $stmt = $pdo->prepare("INSERT INTO posts (user_id, content, image) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $content, $imagePath]);
    
    $postId = $pdo->lastInsertId();
    
    // Get post with user info for response
    $stmt = $pdo->prepare("
        SELECT p.*, 
               u.full_name, 
               u.username, 
               u.profile_pic, 
               u.is_verified,
               '0' as like_count,
               '0' as comment_count,
               '0' as liked
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$postId]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Format time
    $timeAgo = 'Just now';
    
    // Notify mentioned users
    preg_match_all('/@([a-zA-Z0-9_]+)/', $content, $mentions);
    if (!empty($mentions[1])) {
        foreach ($mentions[1] as $mentionedUsername) {
            // Get mentioned user
            $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$mentionedUsername, $userId]);
            $mentionedUser = $stmt->fetch();
            
            if ($mentionedUser) {
                // Get poster info
                $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $poster = $stmt->fetch();
                
                $message = "📌 " . htmlspecialchars($poster['full_name']) . " mentioned you in a post";
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, reference_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$mentionedUser['id'], 'mention', $message, $postId]);
                
                // Update mentioned user's notification count
                $stmt = $pdo->prepare("UPDATE users SET notification_count = notification_count + 1 WHERE id = ?");
                $stmt->execute([$mentionedUser['id']]);
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'post' => [
            'id' => $post['id'],
            'content' => $post['content'],
            'image' => $post['image'],
            'full_name' => $post['full_name'],
            'username' => $post['username'],
            'profile_pic' => $post['profile_pic'],
            'is_verified' => (bool)$post['is_verified'],
            'time_ago' => $timeAgo,
            'created_at' => $post['created_at'],
            'like_count' => 0,
            'comment_count' => 0,
            'liked' => false
        ],
        'message' => 'Post created successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Create post error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}

function createThumbnail($sourcePath, $destPath, $width, $height) {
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
    
    // Calculate aspect ratio
    $srcRatio = $srcWidth / $srcHeight;
    $destRatio = $width / $height;
    
    if ($destRatio > $srcRatio) {
        $newHeight = $height;
        $newWidth = $height * $srcRatio;
    } else {
        $newWidth = $width;
        $newHeight = $width / $srcRatio;
    }
    
    $thumb = imagecreatetruecolor($width, $height);
    
    // Fill with white background for transparent images
    $white = imagecolorallocate($thumb, 255, 255, 255);
    imagefill($thumb, 0, 0, $white);
    
    // Calculate position to center the image
    $x = ($width - $newWidth) / 2;
    $y = ($height - $newHeight) / 2;
    
    // Resize and center
    imagecopyresampled($thumb, $image, $x, $y, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);
    
    // Save thumbnail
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
}
?>