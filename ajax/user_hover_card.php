<?php
session_start();
require_once '../config/database.php';

if (!isset($_GET['user_id'])) exit;

$userId = (int)$_GET['user_id'];
$currentUserId = $_SESSION['user_id'] ?? 0;

// User info
$userStmt = $pdo->prepare("SELECT id, full_name, username, profile_pic, is_verified FROM users WHERE id=?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);
if (!$user) exit;

// Counts
$posts = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id=?");
$posts->execute([$userId]);
$followers = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id=?");
$followers->execute([$userId]);
$following = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id=?");
$following->execute([$userId]);

// Check if current user is following
$isFollowing = $pdo->prepare("SELECT 1 FROM follows WHERE follower_id=? AND following_id=?");
$isFollowing->execute([$currentUserId, $userId]);
$isFollowing = $isFollowing->fetchColumn() ? true : false;
?>

<div class="hover-header">
    <img src="uploads/profile/<?= htmlspecialchars($user['profile_pic']) ?>" class="hover-avatar">
    <div>
        <div class="hover-name">
            <?= htmlspecialchars($user['full_name']) ?>
            <?php if ($user['is_verified']): ?>
                <i class="fas fa-check-circle verified-badge"></i>
            <?php endif; ?>
        </div>
        <div class="hover-username">@<?= htmlspecialchars($user['username']) ?></div>
    </div>
</div>

<div class="hover-stats">
    <div class="hover-stat">
        <strong><?= $posts->fetchColumn() ?></strong><span>Posts</span>
    </div>
    <div class="hover-stat">
        <strong><?= $followers->fetchColumn() ?></strong><span>Followers</span>
    </div>
    <div class="hover-stat">
        <strong><?= $following->fetchColumn() ?></strong><span>Following</span>
    </div>
</div>

<?php if ($currentUserId !== $userId): ?>
    <a href="profile.php?id=<?= $userId ?>" class="hover-view-profile-btn">
        View Profile
    </a>
<?php endif; ?>