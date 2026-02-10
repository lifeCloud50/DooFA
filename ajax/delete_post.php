<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to delete posts']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['post_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$postId = (int)$_POST['post_id'];
$userId = $_SESSION['user_id'];

try {
    // Check if post exists and belongs to user
    $stmt = $pdo->prepare("SELECT id, user_id, image FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Check if user owns the post or is admin
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    $isAdmin = $user && $user['is_admin'];
    
    if ($post['user_id'] != $userId && !$isAdmin) {
        echo json_encode(['success' => false, 'message' => 'You can only delete your own posts']);
        exit();
    }
    
    // Delete associated image file if exists<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['post_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$postId = (int)$_POST['post_id'];
$userId = $_SESSION['user_id'];

try {
    // Check if user owns the post
    $stmt = $pdo->prepare("SELECT user_id, image, video FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Check if user is admin or post owner
    $isAdmin = isAdmin($pdo);
    if ($post['user_id'] != $userId && !$isAdmin) {
        echo json_encode(['success' => false, 'message' => 'You can only delete your own posts']);
        exit();
    }
    
    // Delete associated files
    if ($post['image']) {
        $images = json_decode($post['image'], true);
        if (is_array($images)) {
            foreach ($images as $image) {
                $filePath = '../uploads/posts/' . $image;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                // Delete thumbnail if exists
                $thumbPath = '../uploads/posts/thumb_' . $image;
                if (file_exists($thumbPath)) {
                    unlink($thumbPath);
                }
            }
        }
    }
    
    if ($post['video']) {
        $videos = json_decode($post['video'], true);
        if (is_array($videos)) {
            foreach ($videos as $video) {
                $filePath = '../uploads/posts/' . $video;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                // Delete thumbnail if exists
                $thumbName = 'thumb_' . pathinfo($video, PATHINFO_FILENAME) . '.jpg';
                $thumbPath = '../uploads/posts/' . $thumbName;
                if (file_exists($thumbPath)) {
                    unlink($thumbPath);
                }
            }
        }
    }
    
    // Delete post from database (cascade will delete likes and comments)
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    
    echo json_encode(['success' => true, 'message' => 'Post deleted successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
    if ($post['image']) {
        $imagePath = '../uploads/posts/' . $post['image'];
        $thumbPath = '../uploads/posts/thumb_' . $post['image'];
        
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
        if (file_exists($thumbPath)) {
            unlink($thumbPath);
        }
    }
    
    // Delete post (cascading delete will handle likes and comments)
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Post deleted successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Delete post error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>