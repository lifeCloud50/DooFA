
<?php
require_once 'config/database.php';
$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: auth/login.php");
    exit();
}

$searchQuery = '';
$results = [];

if (isset($_GET['q'])) {
    $searchQuery = trim($_GET['q']);
    
    if (!empty($searchQuery)) {
        $searchTerm = '%' . $searchQuery . '%';
        
        // Search for users
        $stmt = $pdo->prepare("
            SELECT u.*, 
                   EXISTS(SELECT 1 FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
            FROM users u
            WHERE u.username LIKE ? OR u.full_name LIKE ?
            ORDER BY 
                CASE 
                    WHEN u.username LIKE ? THEN 1
                    WHEN u.full_name LIKE ? THEN 2
                    ELSE 3
                END
        ");
        $stmt->execute([
            $currentUser['id'], 
            $searchTerm, $searchTerm,
            $searchTerm, $searchTerm
        ]);
        $results = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEARCH-DOOPHER</title>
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

        /* Sidebar - Same as index.php */
        .sidebar {
            width: 250px;
            background-color: var(--dark);
            color: white;
            display: none;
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
        .sidebar{
            display: none;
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
            margin-left: 20px;
            padding: 20px;
            max-width: 1200px;
            margin: 5rem auto;
            padding-left: 270px;
        }
        @media (max-width: 890px) {
            .main-content{
                margin-left: 2rem;
                padding: 20px;
            }
            .nav-list{
                margin-right: 60rem;
            }
            .nav-list{
                display: flex;
                align-items: center;
                gap: 1em;
            }
            .header-nav {
   margin-right: 2rem;
}

            .header-logo{
                width: 10%;
            }
            .header-logo img{
                max-width: 100%;
            }
            .header-logo span{
                display: none;
            }

            .nav-item{
                padding: 5px;
                max-width: 60px;
            }

        }

    @media (max-width:1028px){
    aside{
        display: none;
    }
}
@media (max-width: 768px){
    .main-content{
        margin-left: -86px;
        overflow-x: hidden;
        width: 700px;
    }

    .sidebar{
        display: none;
    }
    .header{
        width: 100%;    
    }
    .header-logo{
        width: 20%;
    }
    .header ul{
        padding: 8px 0;
    }

    .header-nav{
        width: 106%;
        background-color: rgb(0, 0, 0);
        position: fixed;
        bottom: 0;
        left: 0;
    }
    .sidebar-links{
        padding: 10px 0;
    }
    .sidebar-link{
        background-color: transparent;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 10px;
    }
    .nav-item{
        left: 0;
    }
    .header-logo img{
        max-width: 500px;
    }
    .header-logo span{
        display: none;
    }
    .search-input{
        display: none;
    }
    .search-container i{
        display: block;
    }
    .sidebar-link:hover, .sidebar-link.active {
        color: var(--primary);
        padding: 10px;
        background-color: transparent;
        border: none;
    }
    .right-sidebar{
        position: absolute;
        right: 5px;
        display: none;
        top: 110px;
        width: 0;
    }
    .profile-card{
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .posts-section{
        width: 100%;
    }
    .edit-btn{
        width: 310px;
    }
}
        /* Search Header */
        .search-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .search-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 20px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .search-form {
            display: flex;
            gap: 15px;
        }

        .search-input {
            flex: 1;
            padding: 15px;
            border: 2px solid var(--gray);
            border-radius: 25px;
            font-size: 16px;
            outline: none;
            transition: border-color 0.3s;
        }

        .search-input:focus {
            border-color: var(--primary);
        }

        .search-btn {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 0 30px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Search Results */
        .search-results {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .results-title {
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .results-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .result-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 10px;
            transition: background 0.3s;
        }

        .result-item:hover {
            background: #f9f9f9;
        }

        .result-pic {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 20px;
            border: 3px solid var(--primary);
        }

        .result-pic img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .result-info {
            flex: 1;
        }

        .result-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .result-username {
            font-size: 14px;
            color: var(--dark-gray);
            margin-bottom: 5px;
        }

        .result-bio {
            font-size: 14px;
            color: #666;
        }

        .result-actions {
            display: flex;
            gap: 10px;
        }

        .result-btn {
            padding: 8px 20px;
            border-radius: 20px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .follow-btn {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
        }

        .message-btn {
            background: var(--gray);
            color: var(--dark);
        }

        .view-btn {
            background: var(--primary);
            color: white;
            text-decoration: none;
            padding: 8px 20px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: var(--dark-gray);
        }

        .no-results i {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--gray);
        }

        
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

/* Logo */
.header-logo {
    flex: 0 0 auto;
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
    display: flex;
    align-items: center;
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

        /* Responsive */
        @media (max-width: 768px) {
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
            
            .search-form {
                flex-direction: column;
            }
            
            .search-btn {
                justify-content: center;
                padding: 15px;
            }
            
            .result-item {
                flex-direction: column;
                text-align: center;
            }
            
            .result-pic {
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .result-actions {
                justify-content: center;
                margin-top: 15px;
            }
        }

        .notification-bell {
    position: relative;
    margin-right: 20px;
    font-size: 24px;
    color: var(--dark);
    cursor: pointer;
    padding: 10px;
    border-radius: 50%;
    transition: background 0.3s;
}

.notification-bell:hover {
    background: var(--gray);
}

.notification-count {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--primary);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
}

/* Notifications Overlay */
.notifications-overlay {
    display: none;
    position: fixed;
    top: 70px;
    right: 20px;
    width: 350px;
    max-height: 500px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    z-index: 1000;
    overflow: hidden;
}

.notifications-header {
    padding: 20px;
    border-bottom: 1px solid var(--gray);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.notifications-title {
    font-size: 18px;
    font-weight: 600;
}

.mark-all-read {
    background: none;
    border: none;
    color: var(--primary);
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
}

.notifications-list {
    max-height: 400px;
    overflow-y: auto;
}

.notification-item {
    padding: 15px 20px;
    border-bottom: 1px solid #f0f0f0;
    transition: background 0.3s;
    cursor: pointer;
}

.notification-item:hover {
    background: #f9f9f9;
}

.notification-item.unread {
    background: rgba(255, 69, 0, 0.05);
}

.notification-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    color: white;
    font-size: 18px;
}

.notification-icon.like { background: #ff6b6b; }
.notification-icon.comment { background: #4ecdc4; }
.notification-icon.follow { background: #45b7d1; }
.notification-icon.mention { background: #96ceb4; }
.notification-icon.admin { background: var(--primary); }

.notification-content {
    flex: 1;
}

.notification-text {
    font-size: 14px;
    line-height: 1.4;
    margin-bottom: 5px;
}

.notification-time {
    font-size: 12px;
    color: var(--dark-gray);
}

/* Verified Badge */
.verified-badge {
    color: var(--primary);
    margin-left: 5px;
    font-size: 14px;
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




    </style>
</head>
<body>
        <div class="notifications-overlay" id="notificationsOverlay">
    <div class="notifications-header">
        <h3 class="notifications-title">Notifications</h3>
        <button class="mark-all-read" onclick="markAllAsRead()">Mark all as read</button>
    </div>
    <div class="notifications-list" id="notificationsList">
        <!-- Notifications will be loaded here -->
    </div>
</div>
    <!-- Sidebar -->
     <header class="header">
    <!-- Logo -->
<ul>
    <div class="header-logo">
        <a href="index.php" class="logo-link">
            <img src="app1q.PNG" alt="" style="max-width: 10%;">
            <span class="logo-text">DOO<span class="logo-highlight">PHER</span></span>
        </a>
    </div>    
    <!-- Navigatin Menu -->
    <nav class="header-nav">
        <ul class="nav-list">
            <li class="nav-item active">
                <a href="index.php" class="nav-link">
                    <div class="nav-icon">
                        <i class="fas fa-play-circle"></i>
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
                    <span class="nav-text">Marketplace</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="groups.php" class="nav-link">
                    <div class="nav-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="nav-text">Groups</span>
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
    
    <!-- Header Right Section -->
    <div class="header-right">
        <!-- Messenger -->
        <div class="header-action" onclick="openMessenger()">
            <div class="action-icon">
                <i class="fas fa-comment-dots"></i>
            </div>
        </div>
        
        <!-- Notifications -->
        <div class="header-action" onclick="toggleNotifications()">
            <div class="action-icon">
                <i class="fas fa-bell"></i>
                <?php
                $unreadCount = getUnreadNotificationCount($pdo, $currentUser['id']);
                if ($unreadCount > 0): ?>
                <span class="notification-badge"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </div>
        </div>
        <!-- Quick Menu -->
        <div class="quick-menu">
            <div class="user-profile" onclick="toggleQuickMenu()">
                <img src="uploads/profile/<?php echo htmlspecialchars($currentUser['profile_pic']); ?>" 
                     alt="<?php echo htmlspecialchars($currentUser['full_name']); ?>"
                     class="profile-img">
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="quick-menu-dropdown" id="quickMenu">
                <div class="dropdown-header">
                    <div class="dropdown-user">
                        <img src="uploads/profile/<?php echo htmlspecialchars($currentUser['profile_pic']); ?>" 
                             alt="<?php echo htmlspecialchars($currentUser['full_name']); ?>"
                             class="dropdown-img">
                        <div class="dropdown-user-info">
                            <div class="dropdown-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                            <div class="dropdown-username">@<?php echo htmlspecialchars($currentUser['username']); ?></div>
                        </div>
                    </div>
                </div>
                <div class="dropdown-divider"></div>
                <a href="profile.php?id=<?php echo $currentUser['id']; ?>" class="dropdown-item">
                    <i class="fas fa-user"></i>
                    <span>Your Profile</span>
                </a>
                <a href="settings.php" class="dropdown-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings & Privacy</span>
                </a>
                <a href="help.php" class="dropdown-item">
                    <i class="fas fa-question-circle"></i>
                    <span>Help & Support</span>
                </a>
                <div class="dropdown-divider"></div>
                <?php if (isAdmin($pdo)): ?>
                <a href="admin/admin_dashboard.php" class="dropdown-item">
                    <i class="fas fa-shield-alt"></i>
                    <span>Admin Dashboard</span>
                </a>
                <div class="dropdown-divider"></div>
                <?php endif; ?>
                <a href="auth/logout.php" class="dropdown-item logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Log Out</span>
                </a>
            </div>
        </div>
    </div>
</ul>
</header>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Search Header -->
        <div class="search-header">
            <h1 class="search-title">Search Users</h1>
            <form method="GET" class="search-form">
                <input type="text" name="q" class="search-input" placeholder="Search for users by name or username..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </form>
        </div>

        <!-- Search Results -->
        <div class="search-results">
            <?php if ($searchQuery): ?>
                <h3 class="results-title">Search Results for "<?php echo htmlspecialchars($searchQuery); ?>"</h3>
                
                <?php if (count($results) > 0): ?>
                    <div class="results-list">
                        <?php foreach($results as $user): ?>
                        <div class="result-item">
    <div class="result-pic">
        <?php if(userHasActiveStories($pdo, $user['id'])): ?>
        <div class="story-border <?php echo hasViewedUserStories($pdo, $user['id'], $currentUser['id']) ? 'viewed' : 'unviewed'; ?>">
            <img src="uploads/profile/<?php echo htmlspecialchars($user['profile_pic']); ?>" 
                 alt="<?php echo htmlspecialchars($user['full_name']); ?>"
                 onclick="openStoryViewer(<?php echo $user['id']; ?>)">
        </div>
        <?php else: ?>
        <img src="uploads/profile/<?php echo htmlspecialchars($user['profile_pic']); ?>" 
             alt="<?php echo htmlspecialchars($user['full_name']); ?>">
        <?php endif; ?>
    </div>
                            
                            <div class="result-info">
                                <div class="result-name">
    <?php echo htmlspecialchars($user['full_name']); ?>
    <?php if(isset($user['is_verified']) && $user['is_verified']): ?>
    <i class="fas fa-check-circle verified-badge"></i>
    <?php endif; ?>
</div>
                                <div class="result-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                                <?php if ($user['bio']): ?>
                                <div class="result-bio"><?php echo htmlspecialchars($user['bio']); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="result-actions">
                                <?php if ($user['id'] != $currentUser['id']): ?>
                                    <button class="result-btn follow-btn <?php echo $user['is_following'] ? 'following' : ''; ?>" onclick="followUser(<?php echo $user['id']; ?>, this)">
                                        <i class="fas fa-user-<?php echo $user['is_following'] ? 'check' : 'plus'; ?>"></i>
                                        <?php echo $user['is_following'] ? 'Following' : 'Follow'; ?>
                                    </button>
                                <?php endif; ?>
                                <a href="profile.php?id=<?php echo $user['id']; ?>" class="view-btn">
                                    <i class="fas fa-eye"></i>
                                    View Profile
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <p>No users found for "<?php echo htmlspecialchars($searchQuery); ?>"</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <p>Enter a search term to find users</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleQuickMenu() {
    const menu = document.getElementById('quickMenu');
    menu.classList.toggle('show');
    
    // Close when clicking outside
    document.addEventListener('click', function closeMenu(e) {
        if (!e.target.closest('.quick-menu')) {
            menu.classList.remove('show');
            document.removeEventListener('click', closeMenu);
        }
    });
}

        function toggleNotifications() {
    const overlay = document.getElementById('notificationsOverlay');
    if (overlay.style.display === 'block') {
        overlay.style.display = 'none';
    } else {
        overlay.style.display = 'block';
        loadNotifications();
    }
}; 
// Mark notification as read
function markNotificationAsRead(notificationId) {
    fetch('ajax/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `notification_id=${notificationId}`
    });
};
function loadNotifications() {
    fetch('ajax/get_notifications.php')
        .then(response => response.json())
        .then(notifications => {
            const list = document.getElementById('notificationsList');
            list.innerHTML = '';
            
            if (notifications.length === 0) {
                list.innerHTML = '<div class="notification-item" style="text-align: center; color: var(--dark-gray);">No notifications yet</div>';
                return;
            }
            
            notifications.forEach(notification => {
                const item = document.createElement('div');
                item.className = `notification-item ${notification.is_read ? '' : 'unread'}`;
                item.onclick = () => viewNotification(notification.id, notification.type, notification.reference_id);
                
                // Set icon based on type
                let iconClass = 'fas fa-bell';
                let iconBg = 'admin';
                switch(notification.type) {
                    case 'like': iconClass = 'fas fa-thumbs-up'; iconBg = 'like'; break;
                    case 'comment': iconClass = 'fas fa-comment'; iconBg = 'comment'; break;
                    case 'follow': iconClass = 'fas fa-user-plus'; iconBg = 'follow'; break;
                    case 'mention': iconClass = 'fas fa-at'; iconBg = 'mention'; break;
                    case 'admin': iconClass = 'fas fa-shield-alt'; iconBg = 'admin'; break;
                }
                
                item.innerHTML = `
                    <div style="display: flex; align-items: center;">
                        <div class="notification-icon ${iconBg}">
                            <i class="${iconClass}"></i>
                        </div>
                        <div class="notification-content">
                            <div class="notification-text">${notification.message}</div>
                            <div class="notification-time">${notification.time_ago}</div>
                        </div>
                    </div>
                `;
                list.appendChild(item);
            });
        });
}

function markAllAsRead() {
    fetch('ajax/mark_notifications_read.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadNotifications();
            // Update notification count
            document.querySelector('.notification-count').style.display = 'none';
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
                        button.innerHTML = '<i class="fas fa-user-check"></i>Following';
                        button.classList.add('following');
                    } else {
                        button.innerHTML = '<i class="fas fa-user-plus"></i>Follow';
                        button.classList.remove('following');
                    }
                }
            });
        }
    </script>
</body>
</html>