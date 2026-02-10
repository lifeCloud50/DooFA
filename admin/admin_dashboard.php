<?php
require_once '../config/database.php';
$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: ../auth/login.php");
    exit();
}

if (!isAdmin($pdo)) {
    header("Location: ../index.php");
    exit();
}

// Get all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

// Get all posts
$stmt = $pdo->query("SELECT p.*, u.username, u.full_name FROM posts p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
$posts = $stmt->fetchAll();

// Get all stories
$stmt = $pdo->query("SELECT s.*, u.username, u.full_name FROM stories s JOIN users u ON s.user_id = u.id WHERE s.expires_at > NOW() ORDER BY s.created_at DESC");
$stories = $stmt->fetchAll();


// Get stats - Fixed queries
try {
    // Total Users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $totalUsers = $stmt->fetch()['total_users'] ?? 0;
    
    // Total Posts
    $stmt = $pdo->query("SELECT COUNT(*) as total_posts FROM posts");
    $totalPosts = $stmt->fetch()['total_posts'] ?? 0;
    
    // Active Stories
    $stmt = $pdo->query("SELECT COUNT(*) as total_stories FROM stories WHERE expires_at > NOW()");
    $totalStories = $stmt->fetch()['total_stories'] ?? 0;
    
    // Total Admins
    $stmt = $pdo->query("SELECT COUNT(*) as total_admins FROM users WHERE is_admin = 1");
    $totalAdmins = $stmt->fetch()['total_admins'] ?? 0;
    
    // Total Reports (Pending)
    $stmt = $pdo->query("SELECT COUNT(*) as total_reports FROM post_reports WHERE status = 'pending'");
    $totalReports = $stmt->fetch()['total_reports'] ?? 0;
    
} catch (PDOException $e) {
    // Set default values if query fails
    $totalUsers = 0;
    $totalPosts = 0;
    $totalStories = 0;
    $totalAdmins = 0;
    $totalReports = 0;
}

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'toggle_verified':
                if (isset($_POST['user_id'])) {
                    $userId = (int)$_POST['user_id'];
                    $stmt = $pdo->prepare("UPDATE users SET is_verified = NOT is_verified WHERE id = ?");
                    $stmt->execute([$userId]);
                    
                    // Add notification
                    $stmt = $pdo->prepare("SELECT is_verified FROM users WHERE id = ?");
                    $stmt->execute([$userId]);
                    $isVerified = $stmt->fetch()['is_verified'];
                    
                    $message = $isVerified ? 
                        "🎉 Congratulations! Your account has been verified!" : 
                        "⚠️ Your verified badge has been removed.";
                    
                    addNotification($pdo, $userId, 'admin', $message);
                }
                break;
                
            case 'toggle_admin':
                if (isset($_POST['user_id'])) {
                    $userId = (int)$_POST['user_id'];
                    $stmt = $pdo->prepare("UPDATE users SET is_admin = NOT is_admin WHERE id = ?");
                    $stmt->execute([$userId]);
                }
                break;
                
            case 'delete_post':
                if (isset($_POST['post_id'])) {
                    $postId = (int)$_POST['post_id'];
                    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
                    $stmt->execute([$postId]);
                }
                break;
                
            case 'delete_story':
                if (isset($_POST['story_id'])) {
                    $storyId = (int)$_POST['story_id'];
                    $stmt = $pdo->prepare("DELETE FROM stories WHERE id = ?");
                    $stmt->execute([$storyId]);
                }
                break;
        }
        header("Location: admin_dashboard.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SocialApp</title>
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
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
            color: var(--dark);
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background-color: var(--dark);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 100;
        }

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

        .admin-badge {
            background: var(--primary);
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: 10px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
            padding-left: 270px;
        }

        /* Admin Header */
        .admin-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .admin-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .admin-subtitle {
            color: var(--dark-gray);
            font-size: 16px;
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .stat-icon.users { background: var(--info); }
        .stat-icon.posts { background: var(--success); }
        .stat-icon.stories { background: var(--warning); }
        .stat-icon.admins { background: var(--danger); }

        .stat-info {
            flex: 1;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            display: block;
        }

        .stat-label {
            font-size: 14px;
            color: var(--dark-gray);
        }

        /* Admin Tabs */
        .admin-tabs {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .tab-headers {
            display: flex;
            background: var(--dark);
            overflow-x: auto;
        }

        .tab-header {
            padding: 15px 25px;
            color: white;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .tab-header:hover, .tab-header.active {
            background: rgba(255, 69, 0, 0.1);
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab-content {
            padding: 30px;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        /* Data Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .data-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            color: var(--dark);
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 10px;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-info {
            display: flex;
            align-items: center;
        }

        .user-name {
            font-weight: 500;
        }

        .user-username {
            font-size: 13px;
            color: var(--dark-gray);
        }

        /* Badges */
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-admin {
            background: var(--danger);
            color: white;
        }

        .badge-verified {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
        }

        .badge-user {
            background: var(--gray);
            color: var(--dark);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-verify {
            background: var(--success);
            color: white;
        }

        .btn-verify:hover {
            background: #218838;
        }

        .btn-unverify {
            background: var(--warning);
            color: white;
        }

        .btn-unverify:hover {
            background: #e0a800;
        }

        .btn-promote {
            background: var(--info);
            color: white;
        }

        .btn-promote:hover {
            background: #138496;
        }

        .btn-demote {
            background: #6c757d;
            color: white;
        }

        .btn-demote:hover {
            background: #545b62;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        /* Story Preview */
        .story-preview-small {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            overflow: hidden;
            cursor: pointer;
        }

        .story-preview-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 80px;
            }
            
            .logo-text, .sidebar-link span {
                display: none;
            }
            
            .main-content {
                margin-left: 80px;
                padding-left: 90px;
            }
            
            .admin-badge {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .tab-headers {
                flex-direction: column;
            }
            
            .tab-header {
                border-bottom: none;
                border-right: 3px solid transparent;
            }
            
            .tab-header:hover, .tab-header.active {
                border-right-color: var(--primary);
                border-bottom-color: transparent;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <i class="fas fa-shield-alt"></i>
            <span class="logo-text">Admin Panel</span>
        </div>
        
        <div class="sidebar-links">
            <a href="../index.php" class="sidebar-link">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
            <a href="admin_reports.php" class="sidebar-link">
    <i class="fas fa-flag"></i>
    <span>Report Management</span>
</a>
            <a href="admin_dashboard.php" class="sidebar-link active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
                <span class="admin-badge">Admin</span>
            </a>
            <a href="#users" class="sidebar-link" onclick="showTab('users')">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            <a href="#posts" class="sidebar-link" onclick="showTab('posts')">
                <i class="fas fa-newspaper"></i>
                <span>Posts</span>
            </a>
            <a href="#stories" class="sidebar-link" onclick="showTab('stories')">
                <i class="fas fa-history"></i>
                <span>Stories</span>
            </a>
            <a href="../profile.php?id=<?php echo $currentUser['id']; ?>" class="sidebar-link">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
            <a href="../auth/logout.php" class="sidebar-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Admin Header -->
        <div class="admin-header">
            <h1 class="admin-title">Admin Dashboard</h1>
            <p class="admin-subtitle">Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?>! Manage your social platform here.</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-cards">
            <?php
try {
    // Total Users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $totalUsers = $stmt->fetch()['total_users'] ?? 0;
    
    // Total Posts
    $stmt = $pdo->query("SELECT COUNT(*) as total_posts FROM posts");
    $totalPosts = $stmt->fetch()['total_posts'] ?? 0;
    
    // Active Stories
    $stmt = $pdo->query("SELECT COUNT(*) as total_stories FROM stories WHERE expires_at > NOW()");
    $totalStories = $stmt->fetch()['total_stories'] ?? 0;
    
    // Total Admins
    $stmt = $pdo->query("SELECT COUNT(*) as total_admins FROM users WHERE is_admin = 1");
    $totalAdmins = $stmt->fetch()['total_admins'] ?? 0;
    
    // Total Reports (Pending)
    $stmt = $pdo->query("SELECT COUNT(*) as total_reports FROM post_reports WHERE status = 'pending'");
    $totalReports = $stmt->fetch()['total_reports'] ?? 0;
    
} catch (PDOException $e) {
    // Set default values if query fails
    $totalUsers = 0;
    $totalPosts = 0;
    $totalStories = 0;
    $totalAdmins = 0;
    $totalReports = 0;
}
            ?>
            
            <div class="stat-card">
                <div class="stat-icon users">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalUsers; ?></span>
                    <span class="stat-label">Total Users</span>
                </div>
            </div>
                <div class="stat-card">
        <div class="stat-icon reports">
            <i class="fas fa-flag"></i>
        </div>
        <div class="stat-info">
            <span class="stat-value"><?php echo $totalReports; ?></span>
            <span class="stat-label">Pending Reports</span>
        </div>
    </div>
            <div class="stat-card">
                <div class="stat-icon posts">
                    <i class="fas fa-newspaper"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalPosts; ?></span>
                    <span class="stat-label">Total Posts</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stories">
                    <i class="fas fa-history"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalStories; ?></span>
                    <span class="stat-label">Active Stories</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon admins">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalAdmins; ?></span>
                    <span class="stat-label">Admins</span>
                </div>
            </div>
        </div>

        <!-- Admin Tabs -->
        <div class="admin-tabs">
            <div class="tab-headers">
                <div class="tab-header active" onclick="showTab('users')">
                    <i class="fas fa-users"></i> Users Management
                </div>
                <div class="tab-header" onclick="showTab('posts')">
                    <i class="fas fa-newspaper"></i> Posts Management
                </div>
                <div class="tab-header" onclick="showTab('stories')">
                    <i class="fas fa-history"></i> Stories Management
                </div>
            </div>
            
            <div class="tab-content">
                <!-- Users Tab -->
                <div id="users-tab" class="tab-pane active">
                    <h3 style="margin-bottom: 20px;">Manage Users</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Posts</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                            <?php
                            // Get user post count
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
                            $stmt->execute([$user['id']]);
                            $postCount = $stmt->fetchColumn();
                            ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <img src="../uploads/profile/<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="<?php echo htmlspecialchars($user['full_name']); ?>">
                                        </div>
                                        <div>
                                            <div class="user-name">
                                                <?php echo htmlspecialchars($user['full_name']); ?>
                                                <?php if($user['is_verified']): ?>
                                                <i class="fas fa-check-circle" style="color: var(--primary); margin-left: 5px;"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="user-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if($user['is_admin']): ?>
                                        <span class="badge badge-admin">Admin</span>
                                    <?php elseif($user['is_verified']): ?>
                                        <span class="badge badge-verified">Verified</span>
                                    <?php else: ?>
                                        <span class="badge badge-user">User</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                <td><?php echo $postCount; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($user['id'] != $currentUser['id']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle_verified">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="action-btn <?php echo $user['is_verified'] ? 'btn-unverify' : 'btn-verify'; ?>">
                                                    <i class="fas fa-<?php echo $user['is_verified'] ? 'times' : 'check'; ?>"></i>
                                                    <?php echo $user['is_verified'] ? 'Unverify' : 'Verify'; ?>
                                                </button>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle_admin">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="action-btn <?php echo $user['is_admin'] ? 'btn-demote' : 'btn-promote'; ?>">
                                                    <i class="fas fa-<?php echo $user['is_admin'] ? 'user-times' : 'user-shield'; ?>"></i>
                                                    <?php echo $user['is_admin'] ? 'Demote' : 'Promote'; ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--dark-gray); font-size: 12px;">Current User</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Posts Tab -->
                <div id="posts-tab" class="tab-pane">
                    <h3 style="margin-bottom: 20px;">Manage Posts</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Post</th>
                                <th>Author</th>
                                <th>Posted</th>
                                <th>Likes/Comments</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($posts as $post): ?>
                            <?php
                            // Get post stats
                            $stmt = $pdo->prepare("SELECT COUNT(*) as likes FROM likes WHERE post_id = ?");
                            $stmt->execute([$post['id']]);
                            $likes = $stmt->fetch()['likes'];
                            
                            $stmt = $pdo->prepare("SELECT COUNT(*) as comments FROM comments WHERE post_id = ?");
                            $stmt->execute([$post['id']]);
                            $comments = $stmt->fetch()['comments'];
                            ?>
                            <tr>
                                <td>
                                    <div style="max-width: 300px;">
                                        <div style="font-weight: 500; margin-bottom: 5px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                            <?php echo htmlspecialchars(substr($post['content'], 0, 100)); ?>...
                                        </div>
                                        <?php if($post['image']): ?>
                                        <div class="story-preview-small">
                                            <img src="../uploads/posts/<?php echo htmlspecialchars($post['image']); ?>" alt="Post Image" onclick="previewImage(this.src)">
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <img src="../uploads/profile/" alt="<?php echo htmlspecialchars($post['full_name']); ?>">
                                        </div>
                                        <div>
                                            <div class="user-name"><?php echo htmlspecialchars($post['full_name']); ?></div>
                                            <div class="user-username">@<?php echo htmlspecialchars($post['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 5px;">
                                        <span><i class="fas fa-thumbs-up" style="color: var(--primary);"></i> <?php echo $likes; ?> likes</span>
                                        <span><i class="fas fa-comment" style="color: var(--info);"></i> <?php echo $comments; ?> comments</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_post">
                                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                            <button type="submit" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this post?')">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Stories Tab -->
                <div id="stories-tab" class="tab-pane">
                    <h3 style="margin-bottom: 20px;">Manage Stories</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Story</th>
                                <th>Author</th>
                                <th>Posted</th>
                                <th>Expires</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($stories as $story): ?>
                            <tr>
                                <td>
                                    <div class="story-preview-small">
                                        <img src="../uploads/stories/<?php echo htmlspecialchars($story['image']); ?>" alt="Story" onclick="previewImage(this.src)">
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <img src="../uploads/profile/default_profile.jpg" alt="<?php echo htmlspecialchars($story['full_name']); ?>">
                                        </div>
                                        <div>
                                            <div class="user-name"><?php echo htmlspecialchars($story['full_name']); ?></div>
                                            <div class="user-username">@<?php echo htmlspecialchars($story['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($story['created_at'])); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($story['expires_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_story">
                                            <input type="hidden" name="story_id" value="<?php echo $story['id']; ?>">
                                            <button type="submit" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this story?')">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Preview Modal -->
    <div id="imageModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 1000; align-items: center; justify-content: center;">
        <img id="modalImage" src="" alt="Preview" style="max-width: 90%; max-height: 90%; border-radius: 10px;">
        <button onclick="closePreview()" style="position: absolute; top: 20px; right: 20px; background: rgba(255,255,255,0.2); color: white; border: none; border-radius: 50%; width: 40px; height: 40px; cursor: pointer; font-size: 20px;">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <script>
        // Tab functionality
        function showTab(tabName) {
            // Hide all tab panes
            document.querySelectorAll('.tab-pane').forEach(pane => {
                pane.classList.remove('active');
            });
            
            // Remove active class from all tab headers
            document.querySelectorAll('.tab-header').forEach(header => {
                header.classList.remove('active');
            });
            
            // Show selected tab pane
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked tab header
            event.target.classList.add('active');
        }

        // Image preview
        function previewImage(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').style.display = 'flex';
        }

        function closePreview() {
            document.getElementById('imageModal').style.display = 'none';
        }

        // Close modal on outside click
        document.getElementById('imageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePreview();
            }
        });
    </script>
</body>
</html> 