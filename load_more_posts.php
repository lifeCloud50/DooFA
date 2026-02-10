<?php
require_once 'config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$currentUserId = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;

try {
    // Get more posts
    $stmt = $pdo->prepare("
        SELECT 
            p.*, 
            u.username, 
            u.profile_pic, 
            u.full_name,
            u.is_verified,
            (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS like_count,
            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count,
            EXISTS (SELECT 1 FROM likes WHERE post_id = p.id AND user_id = ?) AS liked,
            EXISTS (SELECT 1 FROM saved_posts WHERE post_id = p.id AND user_id = ?) AS saved,
            CASE 
                WHEN p.user_id = ? THEN 1
                WHEN EXISTS (SELECT 1 FROM follows WHERE follower_id = ? AND following_id = p.user_id) THEN 1
                ELSE 0 
            END AS is_following
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.status = 'active'
        ORDER BY 
            CASE 
                WHEN p.user_id = ? THEN 3
                WHEN EXISTS (SELECT 1 FROM follows WHERE follower_id = ? AND following_id = p.user_id) THEN 2
                ELSE 1 
            END DESC,
            p.created_at DESC
        LIMIT ? OFFSET ?
    ");

    $stmt->execute([
        $currentUserId,
        $currentUserId,
        $currentUserId,
        $currentUserId,
        $currentUserId,
        $currentUserId,
        $limit,
        $offset
    ]);
    
    $posts = $stmt->fetchAll();

    if (empty($posts)) {
        echo json_encode([
            'success' => true,
            'html' => '',
            'hasMore' => false
        ]);
        exit();
    }

    // Generate HTML - matching your exact structure
    $html = '';
    foreach ($posts as $post) {
        $is_verified = (int)($post['is_verified'] ?? 0);
        $is_following = (int)($post['is_following'] ?? 0);
        $isSaved = (bool)($post['saved'] ?? false);
        
        // Check if post is saved
        $savedStmt = $pdo->prepare("SELECT id FROM saved_posts WHERE user_id = ? AND post_id = ?");
        $savedStmt->execute([$currentUserId, $post['id']]);
        $isSaved = $savedStmt->fetch() !== false;
        
        $html .= '
        <div class="post-card" id="post-' . $post['id'] . '">
            <div class="post-header">
                <div class="post-author-pic">
                    <img src="uploads/profile/' . htmlspecialchars($post['profile_pic'] ?? 'default_profile.jpg') . '" 
                         alt="' . htmlspecialchars($post['full_name']) . '"
                         onerror="this.src=\'https://ui-avatars.com/api/?name=' . urlencode($post['full_name']) . '&background=ff4500&color=fff\'">
                </div>
                <div class="post-author-info">
                    <div class="post-author-name hover-user" data-user-id="' . (int)$post['user_id'] . '">
                        ' . htmlspecialchars($post['full_name']) . '
                        
                        ' . ($is_verified === 1 ? '<i class="fas fa-check-circle verified-badge"></i>' : '') . '
                        
                        ' . (!$is_following && $post['user_id'] != $currentUserId ? '
                        <button class="follow-btn-mini" onclick="followUser(' . $post['user_id'] . ', this)">
                            <i class="fas fa-plus"></i> Follow
                        </button>
                        ' : '') . '
                    </div>
                    <div class="post-time">' . formatTime($post['created_at']) . '</div>
                </div>
                <button class="post-menu-btn" onclick="togglePostMenu(' . $post['id'] . ')">
                    <i class="fas fa-ellipsis-h"></i>
                </button>

                <div class="post-menu-overlay" id="post-menu-' . $post['id'] . '">
                    <div class="post-menu-content">
                        <button class="post-menu-item" onclick="toggleSavePost(' . $post['id'] . ', this)">
                            <i class="fas fa-bookmark" style="color: ' . ($isSaved ? '#ff4500' : '') . '"></i>
                            <span>' . ($isSaved ? 'Unsave Post' : 'Save Post') . '</span>
                        </button>
                        
                        ' . ($post['user_id'] == $currentUserId ? '
                        <button class="post-menu-item" onclick="editPost(' . $post['id'] . ')">
                            <i class="fas fa-edit"></i>
                            <span>Edit Post</span>
                        </button>
                        
                        <button class="post-menu-item text-danger" onclick="deletePost(' . $post['id'] . ')">
                            <i class="fas fa-trash"></i>
                            <span>Delete Post</span>
                        </button>
                        ' : '
                        <button class="post-menu-item" onclick="openReportModal(' . $post['id'] . ', ' . $post['user_id'] . ')">
                            <i class="fas fa-flag"></i>
                            <span>Report Post</span>
                        </button>
                        ') . '
                        
                        <button class="post-menu-item" onclick="togglePostMenu(' . $post['id'] . ')">
                            <i class="fas fa-times"></i>
                            <span>Cancel</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="post-content">
                <p class="post-text">' . nl2br(htmlspecialchars($post['content'])) . '</p>';
                
                if ($post['media_type'] === 'image' && !empty($post['image'])) {
                    $html .= '
                    <div class="post-media">
                        <img src="uploads/posts/' . htmlspecialchars($post['image']) . '" 
                             class="post-image" 
                             alt="Post Image"
                             onerror="this.src=\'https://via.placeholder.com/600x400?text=Image+Not+Found\'">
                    </div>';
                } elseif ($post['media_type'] === 'video' && !empty($post['video'])) {
                    $html .= '
                    <div class="post-media">
                        <div class="video-wrapper">
                            <video controls class="post-video">
                                <source src="uploads/posts/' . htmlspecialchars($post['video']) . '" type="video/mp4">
                            </video>
                        </div>
                    </div>';
                }
                
                $html .= '
            </div>
            
            <div class="post-stats">
                <span>' . ($post['like_count'] ?? 0) . ' likes</span>
                <span>' . ($post['comment_count'] ?? 0) . ' comments</span>
                ' . (!$is_following && $post['user_id'] != $currentUserId ? '
                <span class="discovery-badge">Suggested</span>
                ' : '') . '
            </div>
            
            <div class="post-actions-bar">
                <button class="post-action-btn ' . (isset($post['liked']) && $post['liked'] ? 'liked' : '') . '" 
                        onclick="likePost(' . $post['id'] . ', this)">
                    <i class="fas fa-thumbs-up"></i>
                    <span>' . (isset($post['liked']) && $post['liked'] ? 'Liked' : 'Like') . '</span>
                </button>
                <button class="post-action-btn" onclick="focusComment(' . $post['id'] . ')">
                    <i class="fas fa-comment"></i>
                    <span>Comment</span>
                </button>
                <button class="post-action-btn" onclick="sharePost(' . $post['id'] . ')">
                    <i class="fas fa-share"></i>
                    <span>Share</span>
                </button>
            </div>
            
            <div class="comments-section" id="comments-' . $post['id'] . '" style="display: none;">
                <div class="comments-list" id="comments-list-' . $post['id'] . '"></div>
                <form class="comment-form" onsubmit="return submitComment(event, ' . $post['id'] . ')">
                    <div style="display: flex; gap: 10px;">
                        <input type="text" class="post-content-input" placeholder="Write a comment..." id="comment-input-' . $post['id'] . '">
                        <button type="submit" class="post-btn">Post</button>
                    </div>
                </form>
            </div>
        </div>';
    }

    echo json_encode([
        'success' => true,
        'html' => $html,
        'hasMore' => count($posts) >= $limit
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Server error'
    ]);
}

function formatTime($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hour' . (floor($diff / 3600) > 1 ? 's' : '') . ' ago';
    if ($diff < 604800) return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    return date('M j, Y g:i A', $time);
}
?>