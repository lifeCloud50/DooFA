<?php
require_once 'config/database.php';
$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: auth/login.php");
    exit();
}

$profileId = isset($_GET['id']) ? (int)$_GET['id'] : $currentUser['id'];

// Get profile user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$profileId]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    header("Location: index.php");
    exit();
}

// Check if current user follows this profile
$stmt = $pdo->prepare("SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->execute([$currentUser['id'], $profileId]);
$isFollowing = $stmt->fetch() ? true : false;

// Handle follow/unfollow
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow'])) {
    if ($isFollowing) {
        $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$currentUser['id'], $profileId]);
        $isFollowing = false;
    } else {
        $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
        $stmt->execute([$currentUser['id'], $profileId]);
        $isFollowing = true;
    }
    header("Location: profile.php?id=" . $profileId);
    exit();
}

// Get user posts
// Get ONLY THIS USER'S posts (not all posts)
// Get ONLY THIS USER'S posts (not all posts)
$stmt = $pdo->prepare("
    SELECT 
        p.*, 
        u.username, 
        u.profile_pic, 
        u.full_name, 
        u.is_verified,
        (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
        (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
        COALESCE((SELECT COUNT(*) FROM post_views WHERE post_id = p.id), 0) as view_count,
        EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = ?) as liked
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$currentUser['id'], $profileId]);
$posts = $stmt->fetchAll();

// Debug: Check what we got
error_log("Profile $profileId posts: " . count($posts));
if (!empty($posts)) {
    error_log("First post: " . json_encode($posts[0]));
}
// Get followers and following counts
$stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$stmt->execute([$profileId]);
$followersCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
$stmt->execute([$profileId]);
$followingCount = $stmt->fetchColumn();

// Get followers list
$stmt = $pdo->prepare("
    SELECT u.*, EXISTS(SELECT 1 FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following_back
    FROM users u
    JOIN follows f ON u.id = f.follower_id
    WHERE f.following_id = ?
");
$stmt->execute([$currentUser['id'], $profileId]);
$followers = $stmt->fetchAll();
?>

<?php
// ... existing code ...

// Get saved posts for the current user
$savedPosts = [];
if ($profileId == $currentUser['id']) {
    $stmt = $pdo->prepare("
        SELECT p.*, 
               u.username, 
               u.profile_pic, 
               u.full_name, 
               u.is_verified,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
               COALESCE((SELECT COUNT(*) FROM post_views WHERE post_id = p.id), 0) as view_count,
               EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = ?) as liked,
               s.created_at as saved_at
        FROM posts p
        JOIN users u ON p.user_id = u.id
        JOIN saved_posts s ON p.id = s.post_id
        WHERE s.user_id = ?
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$currentUser['id'], $currentUser['id']]);
    $savedPosts = $stmt->fetchAll();
}

// Check which tab is active
$activeTab = $_GET['tab'] ?? 'posts';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profileUser['full_name']); ?> - DOOPHER</title>
    <link rel="icon" href="assets/video-placeholder.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        :root {
            --primary: #ff4500;
            --secondary: #ff8c00;
            --dark: #1a1a1a;
            --light: #f5f5f5;
            --gray: #e0e0e0;
            --dark-gray: #333;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f9f9f9;
            color: var(--dark);
        }

        /* header */
        /* Header Styles */
.header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 80px;
    background: white;
    box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    border-bottom: 1px solid #f0f0f0;
}
.header ul{
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
}

.header-logo img{
    max-width: 10%;
}

.logo-link {
    display: flex;
    align-items: center;
    text-decoration: none;
    gap: 10px;
}

.logo-link i {
    font-size: 28px;
    background: linear-gradient(45deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.logo-text {
    font-size: 24px;
    font-weight: 800;
    color: var(--dark);
}

.logo-highlight {
    background: linear-gradient(45deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

/* Search Bar */
.header-search {
    flex: 0 1 600px;
    margin: 0 30px;
    position: relative;
}

.search-container {
    position: relative;
    width: 100%;
}

.search-container i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    font-size: 16px;
}

.search-input {
    width: 100%;
    padding: 12px 20px 12px 45px;
    border: none;
    background: #f0f2f5;
    border-radius: 25px;
    font-size: 15px;
    transition: all 0.3s;
}

.search-input:focus {
    outline: none;
    background: #e4e6e9;
    box-shadow: 0 0 0 2px rgba(255, 69, 0, 0.2);
}

.search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
    margin-top: 10px;
    display: none;
    z-index: 1000;
    overflow: hidden;
}

.search-suggestions.show {
    display: block;
    animation: slideDown 0.3s ease;
}

.suggestion-header {
    padding: 12px 20px;
    font-size: 14px;
    font-weight: 600;
    color: #666;
    border-bottom: 1px solid #f0f0f0;
}

.suggestion-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 20px;
    cursor: pointer;
    transition: background 0.3s;
}

.suggestion-item:hover {
    background: #f8f9fa;
}

.suggestion-item i {
    color: #999;
    font-size: 14px;
}

.suggestion-item span {
    font-size: 15px;
    color: var(--dark);
}

/* Navigation Menu */
.header-nav {
    flex: 0 0 auto;
}

.nav-list {
    display: flex;
    align-items: center;
    list-style: none;
    gap: 5px;
    margin: 0;
    padding: 0;
}

.nav-item {
    position: relative;
}

.nav-link {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-decoration: none;
    padding: 8px 40px;
    border-radius: 10px;
    transition: all 0.3s;
    min-width: 80px;
}

.nav-item:not(.active) .nav-link:hover {
    background: #f5f5f5;
}

.nav-item.active .nav-link {
    color: var(--primary);
}

.nav-item.active .nav-icon {
    color: var(--primary);
    position: relative;
}

.nav-item.active .nav-icon::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 50%;
    transform: translateX(-50%);
    width: 30px;
    height: 3px;
    background: var(--primary);
    border-radius: 3px;
}

.nav-icon {
    font-size: 22px;
    color: #666;
    margin-bottom: 4px;
    transition: color 0.3s;
    position: relative;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nav-icon.create-icon {
    background: linear-gradient(45deg, var(--primary), var(--secondary));
    color: white;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    font-size: 18px;
}

.nav-text {
    font-size: 12px;
    font-weight: 500;
    color: #666;
    transition: color 0.3s;
}

.nav-item.active .nav-text {
    color: var(--primary);
    font-weight: 600;
}

/* Header Right */
.header-right {
    margin-right: 3em;
    display: flex;
    align-items: center;
    z-index: 99999999;
    gap: 15px;
}

/* Header Actions */
.header-action {
    position: relative;
    cursor: pointer;
}

.action-icon {
    width: 40px;
    height: 40px;
    background: #f0f2f5;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: #333;
    transition: all 0.3s;
}

.header-action:hover .action-icon {
    background: #e4e6e9;
    transform: scale(1.05);
}
/* messages css */

.messenger-modal {
    position: fixed;
    top: 60px;
    right: 20px;
    width: 350px;
    max-height: 500px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
    z-index: 1000;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.messenger-header {
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
}

.messenger-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.close-btn {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
}

.messenger-search {
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
}

.messenger-search input {
    width: 100%;
    padding: 8px 15px;
    border-radius: 20px;
    border: 1px solid #ddd;
    outline: none;
}

.messenger-conversations {
    flex: 1;
    overflow-y: auto;
    max-height: 350px;
}

.messenger-item {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background 0.3s;
}

.messenger-item:hover {
    background: #f8f9fa;
}

.messenger-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 12px;
    border: 2px solid #ff4500;
}

.messenger-info {
    flex: 1;
}

.messenger-name {
    font-weight: 600;
    font-size: 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.messenger-unread {
    background: #ff4500;
    color: white;
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 10px;
}

.messenger-preview {
    font-size: 12px;
    color: #666;
    margin-top: 3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.messenger-footer {
    padding: 15px 20px;
    border-top: 1px solid #eee;
    text-align: center;
}

.view-all-btn {
    color: #ff4500;
    text-decoration: none;
    font-weight: 500;
    font-size: 14px;
}

.view-all-btn:hover {
    text-decoration: underline;
}

/* Overlay background */
.messenger-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.1);
    z-index: 999;
    display: none;
}

.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff3b30;
    color: white;
    font-size: 11px;
    font-weight: 600;
    min-width: 18px;
    height: 18px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
    border: 2px solid white;
}

/* Quick Menu */
.quick-menu {
    position: relative;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    padding: 5px 10px 5px 5px;
    border-radius: 25px;
    transition: background 0.3s;
}

.user-profile:hover {
    background: #f5f5f5;
}

.profile-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--primary);
}
.profile-right{
    height: 10vh;
    overflow-y: auto;
}
.user-profile i {
    color: #666;
    font-size: 12px;
}

/* Quick Menu Dropdown */
.quick-menu-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    width: 360px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.15);
    margin-top: 10px;
    display: none;
    z-index: 1000;
    overflow: hidden;
}

.quick-menu-dropdown.show {
    display: block;
    animation: slideDown 0.3s ease;
}

.dropdown-header {
    padding: 20px;
    border-bottom: 1px solid #f0f0f0;
}

.dropdown-user {
    display: flex;
    align-items: center;
    gap: 15px;
}

.dropdown-img {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--primary);
}

.dropdown-user-info {
    flex: 1;
}

.dropdown-name {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 5px;
    color: var(--dark);
}

.dropdown-username {
    font-size: 14px;
    color: #666;
}

.dropdown-divider {
    height: 1px;
    background: #f0f0f0;
    margin: 5px 0;
}
/* Create Post Modal */
.create-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    height: 100vh;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999999999999999999999999999999999;
    transition: all 0.3s ease;
    backdrop-filter: blur(5px);
}

/* .create-modal-overlay.show {
    opacity: 1;
    visibility: visible;
} */

.create-modal-container {
    background: white;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow: hidden;
    transform: translateY(-20px);
    transition: transform 0.3s ease;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
}

.create-modal-overlay.show .create-modal-container {
    transform: translateY(0);
}

/* Modal Header */
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px;
    border-bottom: 1px solid #f0f0f0;
}

.modal-header h2 {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    color: var(--dark);
}

.modal-close {
    background: #f5f5f5;
    border: none;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 16px;
    color: #666;
    transition: all 0.3s;
}

.modal-close:hover {
    background: #e9e9e9;
    color: var(--primary);
}

/* User Info */
.modal-user-info {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    border-bottom: 1px solid #f0f0f0;
}

.modal-user-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--primary);
}

.modal-user-details {
    flex: 1;
}

.modal-user-name {
    font-weight: 600;
    font-size: 16px;
    margin-bottom: 5px;
    color: var(--dark);
}

.modal-privacy-selector {
    position: relative;
}

.privacy-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    background: #f0f2f5;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    color: #333;
    cursor: pointer;
    transition: background 0.3s;
}

.privacy-btn:hover {
    background: #e4e6e9;
}

.privacy-options {
    position: absolute;
    top: 100%;
    left: 0;
    width: 280px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
    margin-top: 5px;
    display: none;
    z-index: 10;
    overflow: hidden;
}

.privacy-options.show {
    display: block;
    animation: fadeInUp 0.2s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.privacy-option {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 15px;
    cursor: pointer;
    transition: background 0.3s;
    border-bottom: 1px solid #f5f5f5;
}

.privacy-option:hover {
    background: #f8f9fa;
}

.privacy-option i {
    font-size: 18px;
    width: 24px;
    color: #666;
}

.privacy-info {
    flex: 1;
}

.privacy-label {
    font-weight: 500;
    font-size: 14px;
    margin-bottom: 2px;
}

.privacy-desc {
    font-size: 12px;
    color: #999;
}

/* Content Area */
.modal-content-area {
    position: relative;
    padding: 20px;
}

.post-content-input {
    width: 100%;
    min-height: 150px;
    border: none;
    outline: none;
    resize: none;
    font-size: 16px;
    font-family: inherit;
    line-height: 1.5;
    color: var(--dark);
}
.post-content-in {
    width: 80%;
    outline: none;
    resize: none;
    font-size: 16px;
    font-family: inherit;
    line-height: 1.5;
    color: var(--dark);
}

.post-content-input::placeholder {
    color: #999;
}

.char-counter {
    position: absolute;
    bottom: 10px;
    right: 20px;
    font-size: 12px;
    color: #999;
    background: white;
    padding: 2px 8px;
    border-radius: 10px;
}

/* Media Preview Area */
.media-preview-area {
    padding: 0 20px 20px;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 10px;
    max-height: 200px;
    overflow-y: auto;
}

.media-preview-item {
    position: relative;
    border-radius: 10px;
    overflow: hidden;
    height: 100px;
}

.media-preview-item img,
.media-preview-item video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.remove-media-btn {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(0, 0, 0, 0.7);
    color: white;
    border: none;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 12px;
    transition: background 0.3s;
}

.remove-media-btn:hover {
    background: rgba(0, 0, 0, 0.9);
}

/* Add to Post */
.add-to-post {
    padding: 20px;
    border-top: 1px solid #f0f0f0;
    border-bottom: 1px solid #f0f0f0;
}

.add-to-post-label {
    font-size: 14px;
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 15px;
}

.add-to-post-options {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.add-option {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 15px;
    background: #f8f9fa;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: #333;
    cursor: pointer;
    transition: all 0.3s;
}

.add-option:hover {
    background: #e9ecef;
    transform: translateY(-1px);
}

.add-option i {
    font-size: 18px;
}

.photo-option i { color: #45bd62; }
.feeling-option i { color: #f7b928; }
.location-option i { color: #f5533d; }
.tag-option i { color: #1877f2; }
.more-option i { color: #606770; }

/* Modal Actions */
.modal-actions {
    padding: 20px;
    display: flex;
    justify-content: flex-end;
}

.post-submit-btn {
    background: linear-gradient(45deg, var(--primary), var(--secondary));
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
}

.post-submit-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 69, 0, 0.3);
}

.post-submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Picker Modals */
.picker-modal {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    max-height: 80vh;
    overflow: hidden;
    z-index: 10000;
    display: none;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
}

.picker-modal.show {
    display: block;
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translate(-50%, -60%);
    }
    to {
        opacity: 1;
        transform: translate(-50%, -50%);
    }
}

.picker-header {
    padding: 20px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.picker-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.picker-close {
    background: none;
    border: none;
    font-size: 18px;
    color: #666;
    cursor: pointer;
    padding: 5px;
}

.picker-body {
    padding: 20px;
    max-height: 60vh;
    overflow-y: auto;
}

/* Feelings Picker */
.feelings-categories {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    overflow-x: auto;
    padding-bottom: 10px;
}

.category-btn {
    padding: 8px 16px;
    background: #f0f2f5;
    border: none;
    border-radius: 20px;
    font-size: 14px;
    color: #333;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.3s;
}

.category-btn:hover,
.category-btn.active {
    background: var(--primary);
    color: white;
}

.feelings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 10px;
}

.feeling-item {
    padding: 15px;
    text-align: center;
    border: 2px solid #f0f0f0;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s;
}

.feeling-item:hover {
    border-color: var(--primary);
    background: rgba(255, 69, 0, 0.05);
}

.feeling-emoji {
    font-size: 24px;
    display: block;
    margin-bottom: 8px;
}

.feeling-text {
    font-size: 12px;
    color: #333;
}

/* Location Picker */
.location-search-box {
    position: relative;
    margin-bottom: 20px;
}

.location-search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
}

#locationSearchInput {
    width: 100%;
    padding: 12px 12px 12px 45px;
    border: 2px solid #f0f0f0;
    border-radius: 8px;
    font-size: 14px;
}

#locationSearchInput:focus {
    outline: none;
    border-color: var(--primary);
}

.suggestion-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.3s;
    border-bottom: 1px solid #f5f5f5;
}

.suggestion-item:hover {
    background: #f8f9fa;
}

.suggestion-item i {
    font-size: 20px;
    color: var(--primary);
}

.suggestion-text {
    flex: 1;
}

.suggestion-title {
    font-weight: 500;
    font-size: 14px;
    margin-bottom: 2px;
}

.suggestion-desc {
    font-size: 12px;
    color: #999;
}

/* Responsive */
@media (max-width: 768px) {
    .create-modal-container {
        width: 95%;
        max-height: 95vh;
    }
    
    .add-to-post-options {
        flex-direction: column;
    }
    
    .add-option {
        justify-content: center;
    }
    
    .picker-modal {
        width: 95%;
        max-height: 90vh;
    }
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 20px;
    text-decoration: none;
    color: var(--dark);
    transition: background 0.3s;
    border-bottom: 1px solid #f0f0f0;
}

.dropdown-item:hover {
    background: #f8f9fa;
}

.dropdown-item i {
    width: 20px;
    text-align: center;
    color: #666;
    font-size: 18px;
}

.dropdown-item.logout {
    color: #ff3b30;
}

.dropdown-item.logout i {
    color: #ff3b30;
}
/* close header */

        /* Sidebar - Same as index.php */

        .logo {
            display: flex;
            align-items: center;
            padding: 20px;
            font-size: 28px;
            font-weight: 700;
            border-bottom: 2px solid var(--primary);
        }

        .logo i {
            color: var(--primary);
            margin-right: 10px;
        }

        .logo-text {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar-links {
            padding: 20px 0;
            flex-grow: 1;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            text-decoration: none;
            color: white;
            font-size: 16px;
            transition: all 0.3s;
        }

        .sidebar-link:hover, .sidebar-link.active {
            background-color: rgba(255, 69, 0, 0.1);
            color: var(--primary);
            border-left: 4px solid var(--primary);
        }

        .sidebar-link i {
            margin-right: 15px;
            font-size: 20px;
            width: 25px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 90px 20px;
            max-width: 1600px;
            margin: 0 auto;
            padding-left: 270px;
        }
        /* Profile Header */
        .profile-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .profile-info {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .profile-avatar {
            width: 250px;
            height: 250px;
            border-radius: 50%;
            
            border: 5px solid var(--primary);
            overflow: hidden;
        }

        .profile-avatar img {
            max-width: 100%;
            object-fit: cover;
        }

        .profile-details {
            flex: 1;
        }

        .profile-name {
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .profile-username {
            font-size: 18px;
            color: var(--dark-gray);
            margin-bottom: 15px;
        }

        .profile-bio {
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .profile-stats {
            display: flex;
            gap: 30px;
            margin-bottom: 20px;
        }

        .profile-stat {
            text-align: center;
        }

        .stat-value {
            display: block;
            font-size: 24px;
            font-weight: 600;
        }

        .stat-label {
            font-size: 14px;
            color: var(--dark-gray);
        }

        .profile-actions {
            display: flex;
            align-items:center;
            
            gap: 15px;
        }

        .action-btn {
            padding: 10px 250px;
            border-radius: 5px;
            border: none;
            width: 
            10%;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .follow-btn {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
            width: 50%;
        }

        .message-btn {
            background: var(--gray);
            padding: 10px;
            width: 50%;
            text-align: center;
            border-radius: 2px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px
        }

        .edit-btn {
            background: var(--primary);
            color: white;
        }

        /* Profile Content */
        .profile-content {
            display: flex;
            gap: 20px;
        }

        .profile-left {
            flex: 2;
        }

        .profile-right {
            flex: 1;
            min-width: 300px;
            height: 600px;
            overflow-y: auto;
        }

        /* Posts Section */
        .posts-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        /* Posts Feed - Same as index.php */
        .posts-feed {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .post-card {
            background: #f9f9f9;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .post-header {
            display: flex;
            align-items: center;
            padding: 15px 20px;
        }

        .post-author-pic {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
        }

        .post-author-pic img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .post-author-info {
            flex: 1;
        }

        .post-author-name {
            font-weight: 600;
            font-size: 16px;
        }

        .post-time {
            font-size: 13px;
            color: var(--dark-gray);
        }

        .post-content {
            padding: 0 20px 15px;
        }

        .post-text {
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .post-image {
            width: 100%;
            border-radius: 10px;
            margin-bottom: 15px;
            max-height: 500px;
            object-fit: cover;
        }

        .post-stats {
            padding: 0 20px 10px;
            display: flex;
            justify-content: space-between;
            color: var(--dark-gray);
            font-size: 14px;
        }

        .post-actions-bar {
            display: flex;
            border-top: 1px solid var(--gray);
        }

        .post-action-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px;
            gap: 8px;
            cursor: pointer;
            border: none;
            background: none;
            transition: background 0.3s;
        }

        .post-action-btn:hover {
            background: #f0f0f0;
        }

        /* Followers Section */
        .followers-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .followers-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .follower-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-radius: 10px;
            transition: background 0.3s;
        }

        .follower-item:hover {
            background: #f9f9f9;
        }

        .follower-pic {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
        }

        .follower-pic img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .follower-info {
            flex: 1;
        }

        .follower-name {
            font-weight: 600;
            font-size: 16px;
        }

        .follower-username {
            font-size: 14px;
            color: var(--dark-gray);
        }

        .follow-back-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 15px;
            font-size: 14px;
            cursor: pointer;
        }

        .follow-back-btn:hover {
            background: var(--secondary);
        }

        .follow-back-btn.following {
            background: var(--gray);
            color: var(--dark);
        }
        button{
            padding: 20px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .profile-content {
                flex-direction: column;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
            }
            
            .logo-text, .sidebar-link span {
                display: none;
            }
            
            .main-content {
                margin-left: 10px;
                padding-left: 90px;
            }
            
            .profile-info {
                flex-direction: column;
                text-align: center;
            }
            .edit-btn{
                padding: 70px 20px;
            }
            .profile-actions {
                justify-content: center;
            }
        }

        /* Posts Grid */
.posts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.post-thumbnail {
    position: relative;
    border-radius: 10px;
    overflow: hidden;
    cursor: pointer;
    height: 300px;
    background: #f5f5f5;
}

.thumbnail-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.post-thumbnail:hover .thumbnail-img {
    transform: scale(1.05);
}

.text-thumbnail {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.text-thumbnail i {
    font-size: 48px;
    margin-bottom: 10px;
}

.text-thumbnail span {
    font-size: 16px;
    font-weight: 500;
}

.video-thumbnail {
    position: relative;
    width: 100%;
    height: 100%;
}

.video-thumbnail i {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 40px;
    color: white;
    background: rgba(0,0,0,0.5);
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Thumbnail Overlay */
.thumbnail-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.7);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.post-thumbnail:hover .thumbnail-overlay {
    opacity: 1;
}

.overlay-stats {
    display: flex;
    gap: 30px;
    margin-bottom: 20px;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    color: white;
}

.stat-item i {
    font-size: 24px;
    margin-bottom: 5px;
}

.stat-item span {
    font-size: 18px;
    font-weight: 600;
}

/* Post Actions */
.post-actions {
    display: flex;
    gap: 15px;
}

.action-btn {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.3s;
}

.edit-btn {
    background: var(--primary);
    color: white;
    width: 5%;
}

.edit-btn:hover {
    background: #ff5a36;
    transform: translateY(-2px);
}

.delete-btn {
    background: #dc3545;
    color: white;
}

.delete-btn:hover {
    background: #c82333;
    transform: translateY(-2px);
}

/* No Posts */
.no-posts {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 15px;
    margin-top: 20px;
}

.no-posts i {
    font-size: 80px;
    color: #ddd;
    margin-bottom: 20px;
}

.no-posts h3 {
    font-size: 24px;
    margin-bottom: 10px;
    color: var(--dark);
}

.no-posts p {
    color: #666;
    margin-bottom: 30px;
    max-width: 400px;
    margin-left: auto;
    margin-right: auto;
}

.create-first-post {
    background: linear-gradient(to right, var(--primary), var(--secondary));
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
}

.create-first-post:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 69, 0, 0.3);
}
    </style>
</head>
<body>
    <script>
// Edit Post
function editPost(postId) {
    // Fetch post data
    fetch(`ajax/get_post.php?id=${postId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                openEditModal(data.post);
            } else {
                showToast('Failed to load post data', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Network error occurred', 'error');
        });
}

// Delete Post
function deletePost(postId) {
    if (confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
        fetch('ajax/delete_post.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `post_id=${postId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Post deleted successfully', 'success');
                // Remove post from grid
                const postElement = document.querySelector(`.post-thumbnail[data-post-id="${postId}"]`);
                if (postElement) {
                    postElement.remove();
                }
            } else {
                showToast(data.message || 'Failed to delete post', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Network error occurred', 'error');
        });
    }
}

// Open Edit Modal
function openEditModal(post) {
    const modalHTML = `
        <div class="edit-modal-overlay">
            <div class="edit-modal">
                <div class="edit-modal-header">
                    <h3>Edit Post</h3>
                    <button class="close-edit-modal" onclick="closeEditModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="edit-modal-body">
                    <textarea id="editPostContent" rows="4">${post.content}</textarea>
                    <div class="edit-char-count">
                        <span id="editCharCount">${post.content.length}</span>/2000
                    </div>
                </div>
                <div class="edit-modal-actions">
                    <button class="cancel-btn" onclick="closeEditModal()">Cancel</button>
                    <button class="save-btn" onclick="savePostChanges(${post.id})">Save Changes</button>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal
    const existingModal = document.querySelector('.edit-modal-overlay');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add new modal
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Add character counter
    document.getElementById('editPostContent').addEventListener('input', function() {
        document.getElementById('editCharCount').textContent = this.value.length;
    });
}

// Close Edit Modal
function closeEditModal() {
    const modal = document.querySelector('.edit-modal-overlay');
    if (modal) {
        modal.remove();
    }
}

// Save Post Changes
function savePostChanges(postId) {
    const content = document.getElementById('editPostContent').value.trim();
    
    if (!content) {
        showToast('Post content cannot be empty', 'warning');
        return;
    }
    
    fetch('ajax/edit_post.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `post_id=${postId}&content=${encodeURIComponent(content)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Post updated successfully', 'success');
            closeEditModal();
            // You might want to reload or update the post here
        } else {
            showToast(data.message || 'Failed to update post', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    });
}

// CSS for Edit Modal
const editModalCSS = `
    <style>
        .edit-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .edit-modal {
            background: white;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .edit-modal-header {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .edit-modal-header h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
        }
        
        .close-edit-modal {
            background: none;
            border: none;
            font-size: 20px;
            color: #999;
            cursor: pointer;
            padding: 5px;
        }
        
        .edit-modal-body {
            padding: 20px;
        }
        
        #editPostContent {
            width: 100%;
            padding: 15px;
            border: 2px solid #f0f0f0;
            border-radius: 10px;
            resize: vertical;
            font-size: 16px;
            font-family: inherit;
        }
        
        #editPostContent:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .edit-char-count {
            text-align: right;
            margin-top: 10px;
            font-size: 14px;
            color: #999;
        }
        
        .edit-modal-actions {
            padding: 20px;
            border-top: 1px solid #f0f0f0;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
        }
        
        .cancel-btn {
            padding: 10px 25px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 8px;
            color: #333;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .cancel-btn:hover {
            background: #f5f5f5;
        }
        
        .save-btn {
            padding: 10px 25px;
            background: var(--primary);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .save-btn:hover {
            background: #ff5a36;
        }
    </style>
`;

// Add CSS to document
document.head.insertAdjacentHTML('beforeend', editModalCSS);

// Toast notification function
function showToast(message, type = 'info') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.toast-notification');
    existingToasts.forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Show and auto-remove
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function getToastIcon(type) {
    switch(type) {
        case 'success': return 'check-circle';
        case 'error': return 'exclamation-circle';
        case 'warning': return 'exclamation-triangle';
        default: return 'info-circle';
    }
}

// Toast CSS
const toastCSS = `
    <style>
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s ease;
            z-index: 9999;
        }
        
        .toast-notification.show {
            transform: translateY(0);
            opacity: 1;
        }
        
        .toast-success {
            border-left: 4px solid #28a745;
            background: #d4edda;
        }
        
        .toast-error {
            border-left: 4px solid #dc3545;
            background: #f8d7da;
        }
        
        .toast-warning {
            border-left: 4px solid #ffc107;
            background: #fff3cd;
        }
        
        .toast-info {
            border-left: 4px solid #17a2b8;
            background: #d1ecf1;
        }
        
        .toast-content i {
            font-size: 20px;
        }
        
        .toast-success i { color: #28a745; }
        .toast-error i { color: #dc3545; }
        .toast-warning i { color: #ffc107; }
        .toast-info i { color: #17a2b8; }
    </style>
`;

document.head.insertAdjacentHTML('beforeend', toastCSS);
</script>
    <!-- Sidebar -->
<header class="header">
    <ul>
        <div class="header-logo">
            <a href="index.php" class="logo-link">
                <img src="app1q.PNG" alt="DOOPHER">
                <span class="logo-text">DOO<span class="logo-highlight">PHER</span></span>
            </a>
        </div>
        
        <nav class="header-nav">
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="index.php" class="nav-link">
                        <div class="nav-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        <span class="nav-text">Home</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reels.php" class="nav-link">
                        <div class="nav-icon">
                            <i class="fas fa-play-circle"></i>
                        </div>
                        <span class="nav-text">Reels</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="search.php" class="nav-link">
                        <div class="nav-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <span class="nav-text">Search</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="marketplace.php" class="nav-link">
                        <div class="nav-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <span class="nav-text">Shop</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="openCreatePostModal()">
                        <div class="nav-icon create-icon">
                            <i class="fas fa-plus"></i>
                        </div>
                        <span class="nav-text">Create</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="header-right">
            <div class="action-icon" onclick="openMessenger()">
                <i class="fas fa-comment-dots"></i>
            </div>
            <div class="action-icon" onclick="toggleNotifications()">
                <i class="fas fa-bell"></i>
            </div>
            <img src="uploads/profile/<?php echo htmlspecialchars($currentUser['profile_pic']); ?>" 
                 alt="<?php echo htmlspecialchars($currentUser['full_name']); ?>"
                 class="profile-img"
                 onclick="toggleQuickMenu()">
        </div>
    </ul>
</header>
    <!-- Main Content -->
    <div class="main-content">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-info">
                <div class="profile-avatar">
                    <img src="uploads/profile/<?php echo htmlspecialchars($profileUser['profile_pic']); ?>" alt="<?php echo htmlspecialchars($profileUser['full_name']); ?>">
                </div>
                
                <div class="profile-details">
                    <h1 class="profile-name">
    <?php echo htmlspecialchars($profileUser['full_name']); ?>
    <?php if(isset($profileUser['is_verified']) && $profileUser['is_verified']): ?>
    <i class="fas fa-check-circle verified-badge" style="font-size: 24px;"></i>
    <?php endif; ?>
</h1>
                    <div class="profile-username">@<?php echo htmlspecialchars($profileUser['username']); ?></div>
                    
                    <?php if ($profileUser['bio']): ?>
                    <div class="profile-bio"><?php echo nl2br(htmlspecialchars($profileUser['bio'])); ?></div>
                    <?php endif; ?>
                    
                    <div class="profile-stats">
                        <div class="profile-stat">
                            <span class="stat-value"><?php echo count($posts); ?></span>
                            <span class="stat-label">Posts</span>
                        </div>
                        <div class="profile-stat">
                            <span class="stat-value"><?php echo $followersCount; ?></span>
                            <span class="stat-label">Followers</span>
                        </div>
                        <div class="profile-stat">
                            <span class="stat-value"><?php echo $followingCount; ?></span>
                            <span class="stat-label">Following</span>
                        </div>
                    </div>
                    
<div class="profile-actions">
    <?php if ($profileId != $currentUser['id']): ?>
        <form method="POST" style="display: inline;">
            <button type="submit" name="follow" class="action-btn follow-btn" style="text-decoration: none;padding: 10px 20px;background:orangered;width:100%;border-radius:10px;">
                <i class="fas fa-user-<?php echo $isFollowing ? 'check' : 'plus'; ?>"></i>
                <?php echo $isFollowing ? 'Following' : 'Follow'; ?>
            </button>
        </form>
        
        <!-- CORRECTED MESSAGE BUTTON -->
        <a href="messages.php?new_chat=1&user_id=<?php echo $profileId; ?>" 
           class="action-btn message-btn" 
           style="text-decoration: none; padding: 10px 20px; background: orangered; width: 40%; border-radius: 10px; color: white; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
            <i class="fas fa-envelope"></i>
            Message
        </a>
        
    <?php else: ?>
        <a href="edit_profile.php" class="action-btn edit-btn" style="text-decoration: none;padding: 10px 20px;background:orangered;width:40%;border-radius:10px;">
            <i class="fas fa-edit"></i>
            Edit Profile
        </a>
    <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
<style>
    /* Fix thumbnail grid layout */
.posts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 15px;
    margin-top: 20px;
}

.post-thumbnail {
    position: relative;
    border-radius: 10px;
    overflow: hidden;
    cursor: pointer;
    height: 300px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.post-thumbnail:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

/* Ensure images/videos fill container */
.thumbnail-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

/* Video thumbnail play button */
.video-thumbnail {
    position: relative;
    width: 100%;
    height: 100%;
}

.video-thumbnail i {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 40px;
    color: white;
    background: rgba(0,0,0,0.5);
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
}

/* Text thumbnail styles */
.text-thumbnail {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    text-align: center;
}

.text-thumbnail i {
    font-size: 48px;
    margin-bottom: 15px;
    opacity: 0.8;
}

.text-thumbnail span {
    font-size: 16px;
    font-weight: 500;
    line-height: 1.4;
}

/* Overlay improvements */
.thumbnail-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.7);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    opacity: 0;
    transition: opacity 0.3s ease;
    padding: 20px;
    box-sizing: border-box;
}

.post-thumbnail:hover .thumbnail-overlay {
    opacity: 1;
}

.overlay-stats {
    display: flex;
    gap: 30px;
    margin-bottom: 20px;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    color: white;
    min-width: 60px;
}

.stat-item i {
    font-size: 24px;
    margin-bottom: 5px;
    opacity: 0.9;
}

.stat-item span {
    font-size: 18px;
    font-weight: 600;
}

/* Post actions */
.post-actions {
    display: flex;
    gap: 15px;
    margin-top: 20px;
}

.action-btn {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.3s;
}

.edit-btn {
    background: var(--primary);
    color: white;
}

.edit-btn:hover {
    background: #ff5a36;
    transform: scale(1.1);
}

.delete-btn {
    background: #dc3545;
    color: white;
}

.delete-btn:hover {
    background: #c82333;
    transform: scale(1.1);
}

/* Placeholder images for missing files */
.placeholder-image {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #f5f5f5;
    color: #999;
}

.placeholder-image i {
    font-size: 48px;
    margin-bottom: 10px;
}
</style>
<script>
    // Open post in modal
function openPostModal(postId) {
    fetch(`ajax/get_post_details.php?id=${postId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPostModal(data.post);
            } else {
                showToast('Failed to load post', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Network error', 'error');
        });
}

// Show post modal
function showPostModal(post) {
    const modalHTML = `
        <div class="post-modal-overlay">
            <div class="post-modal">
                <div class="post-modal-header">
                    <button class="close-modal" onclick="closePostModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="post-modal-content">
                    ${getPostContentHTML(post)}
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal
    const existingModal = document.querySelector('.post-modal-overlay');
    if (existingModal) existingModal.remove();
    
    // Add new modal
    document.body.insertAdjacentHTML('beforeend', modalHTML);
}

// Get post content HTML
function getPostContentHTML(post) {
    let html = '';
    
    if (post.media_type === 'image' && post.image) {
        html += `<img src="uploads/posts/${post.image}" alt="Post" class="post-modal-image">`;
    } else if (post.media_type === 'video' && post.video) {
        html += `
            <div class="post-modal-video">
                <video controls>
                    <source src="uploads/posts/${post.video}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        `;
    }
    
    if (post.content) {
        html += `<div class="post-modal-text">${post.content}</div>`;
    }
    
    return html;
}

// Close post modal
function closePostModal() {
    const modal = document.querySelector('.post-modal-overlay');
    if (modal) modal.remove();
}

// Handle image errors
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.thumbnail-img').forEach(img => {
        img.onerror = function() {
            this.src = 'assets/image-placeholder.png';
        };
    });
});

// Create post modal CSS
const postModalCSS = `
    <style>
        .post-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .post-modal {
            background: white;
            border-radius: 15px;
            max-width: 90%;
            max-height: 90vh;
            overflow: hidden;
            position: relative;
        }
        
        .post-modal-header {
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 10;
        }
        
        .close-modal {
            background: rgba(255,255,255,0.9);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 20px;
            color: #333;
            transition: all 0.3s;
        }
        
        .close-modal:hover {
            background: white;
            transform: scale(1.1);
        }
        
        .post-modal-content {
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .post-modal-image {
            max-width: 100%;
            max-height: 70vh;
            display: block;
        }
        
        .post-modal-video video {
            max-width: 100%;
            max-height: 70vh;
            display: block;
        }
        
        .post-modal-text {
            padding: 20px;
            font-size: 16px;
            line-height: 1.5;
        }
    </style>
`;
document.head.insertAdjacentHTML('beforeend', postModalCSS);
</script>
<div class="profile-content">
    <div class="profile-left">
        <!-- Tabs Navigation -->
        <div class="profile-tabs">
            <div class="tabs-container">
                <div class="tabs-nav">
                    <button class="tab-btn <?php echo $activeTab === 'posts' ? 'active' : ''; ?>" 
                            onclick="changeTab('posts')">
                        <i class="fas fa-th"></i>
                        <span>Posts</span>
                    </button>
                    
                    <?php if ($profileId == $currentUser['id']): ?>
                    <button class="tab-btn <?php echo $activeTab === 'saved' ? 'active' : ''; ?>" 
                            onclick="changeTab('saved')">
                        <i class="fas fa-bookmark"></i>
                        <span>Saved</span>
                    </button>
                    
                    <button class="tab-btn <?php echo $activeTab === 'liked' ? 'active' : ''; ?>" 
                            onclick="changeTab('liked')">
                        <i class="fas fa-heart"></i>
                        <span>Liked</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>


<!-- Posts Tab -->
        <div id="posts-tab" class="tab-content <?php echo $activeTab === 'posts' ? 'active' : ''; ?>">
            <div class="posts-section">
                <h3 class="section-title">Posts</h3>
                
                <?php if (count($posts) > 0): ?>
                    <div class="posts-grid">
                        <?php foreach($posts as $post): ?>
                        <div class="post-thumbnail" data-post-id="<?php echo $post['id']; ?>" 
                            onclick="openPostModal(<?php echo $post['id']; ?>)">
                            
                            <!-- Check what type of post we have -->
                            <?php 
                            // Debug info
                            $debugInfo = [
                                'id' => $post['id'],
                                'media_type' => $post['media_type'] ?? 'none',
                                'has_image' => !empty($post['image']),
                                'has_video' => !empty($post['video']),
                                'image_value' => $post['image'] ?? 'empty',
                                'video_value' => $post['video'] ?? 'empty'
                            ];
                            ?>
                            
                            <!-- Image Posts -->
                            <?php if ($post['media_type'] === 'image' && !empty($post['image'])): ?>
                                <?php 
                                // Handle both JSON string and regular string
                                $imageData = $post['image'];
                                $firstImage = '';
                                
                                if (strpos($imageData, '[') === 0) {
                                    // It's JSON
                                    $images = json_decode($imageData, true);
                                    if (is_array($images) && !empty($images[0])) {
                                        $firstImage = $images[0];
                                    }
                                } else {
                                    // It's a regular string
                                    $firstImage = $imageData;
                                }
                                ?>
                                
                                <?php if ($firstImage): ?>
                                    <?php $imagePath = 'uploads/posts/' . htmlspecialchars($firstImage); ?>
                                    <img src="<?php echo $imagePath; ?>" 
                                        alt="Post Image"
                                        class="thumbnail-img"
                                        onerror="this.onerror=null; this.src='assets/image-placeholder.png';">
                                <?php else: ?>
                                    <div class="text-thumbnail">
                                        <i class="fas fa-image"></i>
                                        <span>Image Post</span>
                                    </div>
                                <?php endif; ?>
                            
                            <!-- Video Posts -->
                            <?php elseif ($post['media_type'] === 'video' && !empty($post['video'])): ?>
                                <?php 
                                $videoData = $post['video'];
                                $firstVideo = '';
                                $thumbnail = $post['thumbnail'] ?? 'video-placeholder.png';
                                
                                if (strpos($videoData, '[') === 0) {
                                    // It's JSON
                                    $videos = json_decode($videoData, true);
                                    if (is_array($videos) && !empty($videos[0])) {
                                        $firstVideo = $videos[0];
                                    }
                                } else {
                                    // It's a regular string
                                    $firstVideo = $videoData;
                                }
                                ?>
                                
                                <?php if ($firstVideo): ?>
                                    <div class="video-thumbnail">
                                        <?php $thumbnailPath = !empty($thumbnail) ? 'uploads/posts/' . htmlspecialchars($thumbnail) : 'assets/video-placeholder.png'; ?>
                                        <img src="<?php echo $thumbnailPath; ?>" 
                                            alt="Video Thumbnail"
                                            class="thumbnail-img"
                                            onerror="this.onerror=null; this.src='assets/video-placeholder.png';">
                                        <i class="fas fa-play"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="text-thumbnail">
                                        <i class="fas fa-video"></i>
                                        <span>Video Post</span>
                                    </div>
                                <?php endif; ?>
                            
                            <!-- Text Posts or unknown type -->
                            <?php else: ?>
                                <div class="text-thumbnail">
                                    <i class="fas fa-file-alt"></i>
                                    <span>
                                        <?php 
                                        if (!empty($post['content'])) {
                                            echo substr(strip_tags($post['content']), 0, 50) . '...';
                                        } else {
                                            echo 'Text Post';
                                        }
                                        ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Hover Overlay -->
                            <div class="thumbnail-overlay">
                                <div class="overlay-stats">
                                    <div class="stat-item" title="Likes">
                                        <i class="fas fa-heart"></i>
                                        <span><?php echo $post['like_count'] ?? 0; ?></span>
                                    </div>
                                    <div class="stat-item" title="Comments">
                                        <i class="fas fa-comment"></i>
                                        <span><?php echo $post['comment_count'] ?? 0; ?></span>
                                    </div>
                                    <div class="stat-item" title="Views">
                                        <i class="fas fa-eye"></i>
                                        <span><?php echo $post['view_count'] ?? 0; ?></span>
                                    </div>
                                </div>
                                
                                <?php if ($profileId == $currentUser['id']): ?>
                                <div class="post-actions">
                                    <button class="action-btn edit-btn" 
                                            onclick="event.stopPropagation(); editPost(<?php echo $post['id']; ?>);"
                                            title="Edit Post">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn delete-btn" 
                                            onclick="event.stopPropagation(); deletePost(<?php echo $post['id']; ?>);"
                                            title="Delete Post">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-posts">
                        <i class="fas fa-camera"></i>
                        <h3>No Posts Yet</h3>
                        <p>When <?php echo $profileId == $currentUser['id'] ? 'you' : htmlspecialchars($profileUser['full_name']); ?> shares photos or videos, they'll appear here.</p>
                        <?php if ($profileId == $currentUser['id']): ?>
                        <button class="create-first-post" onclick="openCreatePostModal()">
                            <i class="fas fa-plus"></i>
                            Create Your First Post
                        </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Saved Posts Tab (Only visible to profile owner) -->
        <?php if ($profileId == $currentUser['id']): ?>
        <div id="saved-tab" class="tab-content <?php echo $activeTab === 'saved' ? 'active' : ''; ?>">
            <div class="posts-section">
                <h3 class="section-title">Saved Posts</h3>
                
                <?php if (count($savedPosts) > 0): ?>
                    <div class="posts-grid">
                        <?php foreach($savedPosts as $post): ?>
                        <div class="post-thumbnail" data-post-id="<?php echo $post['id']; ?>">
                            <!-- Post content display similar to posts tab -->
                            <?php if($post['media_type'] === 'image' && $post['image']): 
                                $images = json_decode($post['image'], true);
                                if (is_array($images) && !empty($images)): ?>
                                    <img src="uploads/posts/<?php echo htmlspecialchars($images[0]); ?>" 
                                         alt="Post"
                                         class="thumbnail-img">
                                <?php elseif(!is_array($post['image']) && !empty($post['image'])): ?>
                                    <img src="uploads/posts/<?php echo htmlspecialchars($post['image']); ?>" 
                                         alt="Post"
                                         class="thumbnail-img">
                                <?php else: ?>
                                    <div class="text-thumbnail">
                                        <i class="fas fa-file-alt"></i>
                                        <span>Text Post</span>
                                    </div>
                                <?php endif; ?>
                            <?php elseif($post['media_type'] === 'video' && $post['video']): 
                                $videos = json_decode($post['video'], true);
                                if (is_array($videos) && !empty($videos)): ?>
                                    <div class="video-thumbnail">
                                        <img src="uploads/posts/<?php echo htmlspecialchars($post['thumbnail'] ?: 'video-placeholder.png'); ?>" 
                                             alt="Video"
                                             class="thumbnail-img">
                                        <i class="fas fa-play"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="video-thumbnail">
                                        <img src="uploads/posts/<?php echo htmlspecialchars($post['thumbnail'] ?: 'video-placeholder.png'); ?>" 
                                             alt="Video"
                                             class="thumbnail-img">
                                        <i class="fas fa-play"></i>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-thumbnail">
                                    <i class="fas fa-file-alt"></i>
                                    <span>Text Post</span>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Saved badge -->
                            <div class="saved-badge" title="Saved <?php echo date('M j, Y', strtotime($post['saved_at'])); ?>">
                                <i class="fas fa-bookmark"></i>
                            </div>
                            
                            <!-- Hover Overlay -->
                            <div class="thumbnail-overlay">
                                <div class="overlay-stats">
                                    <div class="stat-item">
                                        <i class="fas fa-heart"></i>
                                        <span><?php echo $post['like_count']; ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <i class="fas fa-comment"></i>
                                        <span><?php echo $post['comment_count']; ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <i class="fas fa-eye"></i>
                                        <span><?php echo $post['view_count'] ?? 0; ?></span>
                                    </div>
                                </div>
                                
                                <div class="post-actions">
                                    <button class="action-btn unsave-btn" 
                                            onclick="unsavePost(<?php echo $post['id']; ?>, this)"
                                            title="Remove from saved">
                                        <i class="fas fa-bookmark"></i>
                                    </button>
                                    <button class="action-btn view-btn" 
                                            onclick="viewPost(<?php echo $post['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-posts">
                        <i class="fas fa-bookmark"></i>
                        <h3>No Saved Posts</h3>
                        <p>When you save posts, they'll appear here for easy access.</p>
                        <button class="create-first-post" onclick="window.location.href='index.php'">
                            <i class="fas fa-search"></i>
                            Explore Posts
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Liked Posts Tab (Optional) -->
        <div id="liked-tab" class="tab-content <?php echo $activeTab === 'liked' ? 'active' : ''; ?>">
            <div class="posts-section">
                <h3 class="section-title">Liked Posts</h3>
                <div class="no-posts">
                    <i class="fas fa-heart"></i>
                    <h3>Coming Soon</h3>
                    <p>This feature is under development. You'll be able to see all posts you've liked here.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>


            <div class="profile-right">
                <!-- Followers Section -->
                <div class="followers-section">
                    <h3 class="section-title">Followers</h3>
                    
                    <?php if (count($followers) > 0): ?>
                        <div class="followers-list">
                            <?php foreach($followers as $follower): ?>
                            <div class="follower-item">
                                <div class="follower-pic">
                                    <img src="uploads/profile/<?php echo htmlspecialchars($follower['profile_pic']); ?>" alt="<?php echo htmlspecialchars($follower['full_name']); ?>">
                                </div>
                                <div class="follower-info">
                                    <div class="follower-name"><?php echo htmlspecialchars($follower['full_name']); ?></div>
                                    <div class="follower-username">@<?php echo htmlspecialchars($follower['username']); ?></div>
                                </div>
                                <?php if ($follower['id'] != $currentUser['id']): ?>
                                <button class="follow-back-btn <?php echo $follower['is_following_back'] ? 'following' : ''; ?>" onclick="followUser(<?php echo $follower['id']; ?>, this)">
                                    <?php echo $follower['is_following_back'] ? 'Following' : 'Follow'; ?>
                                </button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px; color: var(--dark-gray);">
                            <p>No followers yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <style>
            /* Profile Tabs */
.profile-tabs {
    background: white;
    border-radius: 15px 15px 0 0;
    margin-bottom: 0;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    border-bottom: 1px solid var(--gray);
}

.tabs-container {
    padding: 0 20px;
}

.tabs-nav {
    display: flex;
    gap: 5px;
    border-bottom: 2px solid #f0f0f0;
}

.tab-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px 25px;
    background: none;
    border: none;
    border-bottom: 3px solid transparent;
    font-size: 16px;
    font-weight: 500;
    color: var(--dark-gray);
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
}

.tab-btn:hover {
    color: var(--primary);
    background: rgba(255, 69, 0, 0.05);
}

.tab-btn.active {
    color: var(--primary);
    border-bottom-color: var(--primary);
    font-weight: 600;
}

.tab-btn i {
    font-size: 18px;
}

/* Tab Content */
.tab-content {
    display: none;
    animation: fadeIn 0.3s ease;
}

.tab-content.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Saved Badge */
.saved-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 30px;
    height: 30px;
    background: rgba(255, 69, 0, 0.9);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    z-index: 2;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.saved-badge i {
    font-size: 14px;
}

/* Post Actions in Saved Tab */
.unsave-btn {
    background: #ff4500;
    color: white;
}

.unsave-btn:hover {
    background: #ff5a36;
    transform: translateY(-2px);
}


.post-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
}

/* Empty state improvements */
.no-posts {
    background: white;
    border-radius: 15px;
    padding: 60px 20px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.no-posts i {
    font-size: 80px;
    color: #ddd;
    margin-bottom: 20px;
}

.no-posts h3 {
    font-size: 24px;
    margin-bottom: 10px;
    color: var(--dark);
}

.no-posts p {
    color: #666;
    margin-bottom: 30px;
    max-width: 400px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.6;
}

/* Mobile Responsive for Tabs */
@media (max-width: 768px) {
    .tabs-nav {
        overflow-x: auto;
        padding-bottom: 5px;
    }
    
    .tab-btn {
        padding: 12px 15px;
        font-size: 14px;
        white-space: nowrap;
    }
    
    .tab-btn i {
        font-size: 16px;
    }
}
        </style>
    <script>
        // Tab switching
function changeTab(tabName) {
    // Update URL without page reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.pushState({}, '', url);
    
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName + '-tab').classList.add('active');
    
    // Activate selected button
    document.querySelector(`.tab-btn[onclick="changeTab('${tabName}')"]`).classList.add('active');
}

// Save/Unsave post function
function toggleSavePost(postId, button = null) {
    fetch('ajax/save_post.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `post_id=${postId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update button if provided
            if (button) {
                const icon = button.querySelector('i');
                if (data.saved) {
                    icon.className = 'fas fa-bookmark';
                    icon.style.color = '#ff4500';
                    button.querySelector('span').textContent = 'Unsave';
                    showToast('Post saved!', 'success');
                } else {
                    icon.className = 'fas fa-bookmark';
                    icon.style.color = '';
                    button.querySelector('span').textContent = 'Save';
                    showToast('Post removed from saved', 'info');
                }
            }
            
            // If we're on saved tab and unsaving, remove the post
            if (!data.saved && window.location.search.includes('tab=saved')) {
                const postElement = document.querySelector(`.post-thumbnail[data-post-id="${postId}"]`);
                if (postElement) {
                    postElement.style.animation = 'slideOut 0.3s ease';
                    setTimeout(() => {
                        postElement.remove();
                        
                        // Check if no posts left
                        const postsGrid = document.querySelector('.posts-grid');
                        if (!postsGrid || postsGrid.children.length === 0) {
                            showNoSavedPostsMessage();
                        }
                    }, 300);
                }
            }
        } else {
            showToast(data.message || 'Error saving post', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error', 'error');
    });
}

// Unsave post from saved tab
function unsavePost(postId, button) {
    if (confirm('Remove this post from saved?')) {
        toggleSavePost(postId);
    }
}

// Show no saved posts message
function showNoSavedPostsMessage() {
    const postsSection = document.querySelector('#saved-tab .posts-section');
    if (postsSection) {
        postsSection.innerHTML = `
            <div class="no-posts">
                <i class="fas fa-bookmark"></i>
                <h3>No Saved Posts</h3>
                <p>When you save posts, they'll appear here for easy access.</p>
                <button class="create-first-post" onclick="window.location.href='index.php'">
                    <i class="fas fa-search"></i>
                    Explore Posts
                </button>
            </div>
        `;
    }
}

// View post (you can implement this to show post modal)
function viewPost(postId) {
    // Open post in modal or new page
    window.open(`view_post.php?id=${postId}`, '_blank');
}

// Slide out animation
const slideOutCSS = `
    @keyframes slideOut {
        from {
            opacity: 1;
            transform: translateY(0);
        }
        to {
            opacity: 0;
            transform: translateY(20px);
        }
    }
`;
document.head.insertAdjacentHTML('beforeend', `<style>${slideOutCSS}</style>`);

// Initialize tab based on URL parameter
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab');
    if (tab) {
        changeTab(tab);
    }
});
        // Like Post
        function likePost(postId) {
            fetch('ajax/like_post.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `post_id=${postId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const btn = document.querySelector(`#post-${postId} .post-action-btn`);
                    const likeCount = document.querySelector(`#post-${postId} .post-stats span:first-child`);
                    
                    if (data.liked) {
                        btn.classList.add('liked');
                        btn.innerHTML = '<i class="fas fa-thumbs-up"></i><span>Liked</span>';
                        likeCount.textContent = (parseInt(likeCount.textContent) + 1) + ' likes';
                    } else {
                        btn.classList.remove('liked');
                        btn.innerHTML = '<i class="fas fa-thumbs-up"></i><span>Like</span>';
                        likeCount.textContent = (parseInt(likeCount.textContent) - 1) + ' likes';
                    }
                }
            });
        }

        // Follow User
        function followUser(userId, button) {
            fetch('ajax/follow_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `user_id=${userId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.following) {
                        button.textContent = 'Following';
                        button.classList.add('following');
                    } else {
                        button.textContent = 'Follow';
                        button.classList.remove('following');
                    }
                }
            });
        }

        // Comments
        function focusComment(postId) {
            alert('Comments feature would open here!');
        }

        // Share Post
        function sharePost(postId) {
            const url = window.location.origin + '/profile.php?id=<?php echo $profileId; ?>&post=' + postId;
            
            if (navigator.share) {
                navigator.share({
                    title: 'Check out this post on SocialApp',
                    url: url
                });
            } else {
                navigator.clipboard.writeText(url).then(() => {
                    alert('Post link copied to clipboard!');
                });
            }
        }
    </script>
</body>
</html>