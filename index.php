<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';
$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: auth/login.php");
    exit();
}

// Handle new story
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_story'])) {
    if (isset($_FILES['story_image']) && $_FILES['story_image']['error'] === 0) {
        // Check file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $fileType = $_FILES['story_image']['type'];
        
        if (!in_array($fileType, $allowedTypes)) {
            $storyError = "Only JPG, PNG, and GIF images are allowed.";
        } else {
            // Check file size (max 5MB)
            $maxSize = 5 * 1024 * 1024; // 5MB
            if ($_FILES['story_image']['size'] > $maxSize) {
                $storyError = "Image size must be less than 5MB.";
            } else {
                $uploadDir = 'uploads/stories/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                // Generate unique filename
                $fileName = uniqid() . '_' . str_replace(' ', '_', basename($_FILES['story_image']['name']));
                $targetFile = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['story_image']['tmp_name'], $targetFile)) {
                    // Delete user's previous stories if any
                    $stmt = $pdo->prepare("DELETE FROM stories WHERE user_id = ?");
                    $stmt->execute([$currentUser['id']]);
                    
                    // Insert new story
                    $stmt = $pdo->prepare("INSERT INTO stories (user_id, image, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))");
                    if ($stmt->execute([$currentUser['id'], $fileName])) {
                        header("Location: index.php?story_added=1");
                        exit();
                    } else {
                        $storyError = "Failed to save story to database.";
                    }
                } else {
                    $storyError = "Failed to upload image.";
                }
            }
        }
    
        if (isset($storyError)) {
            echo "<script>alert('$storyError');</script>";
        }
    }
}

// ============================================================================
// DYNAMIC POST MIXING SYSTEM
// ============================================================================

// Get posts from users that current user follows (70% of feed)
$followedPosts = [];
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
        1 AS is_following  -- Mark as following
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.user_id IN (
        SELECT following_id FROM follows WHERE follower_id = ?
        UNION
        SELECT ?
    )
    ORDER BY p.created_at DESC
    LIMIT 10
");
$stmt->execute([
    $currentUser['id'],
    $currentUser['id'],
    $currentUser['id'],
    $currentUser['id']
]);
$followedPosts = $stmt->fetchAll();

// Get discovery posts from users NOT followed (30% of feed)
$discoveryPosts = [];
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
        0 AS is_following,  -- Mark as not following
        (SELECT COUNT(*) FROM likes WHERE post_id = p.id) * 0.5 + 
        (SELECT COUNT(*) FROM comments WHERE post_id = p.id) * 0.3 +
        (SELECT COUNT(*) FROM shares WHERE post_id = p.id) * 0.2 AS engagement_score
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.user_id NOT IN (
        SELECT following_id FROM follows WHERE follower_id = ?
        UNION
        SELECT ?
    )
    AND p.user_id != ?
 
    ORDER BY engagement_score DESC, RAND()
    LIMIT 5
");

$discoveryPosts = $stmt->fetchAll();

// Mix the posts for a dynamic feed
$allPosts = array_merge($followedPosts, $discoveryPosts);

// Shuffle posts but maintain some priority for recent and engaging posts
shuffle($allPosts);

// Re-sort with some algorithm (recent + engagement)
usort($allPosts, function($a, $b) {
    $scoreA = (strtotime($a['created_at']) / 100000) + ($a['like_count'] * 0.1) + ($a['comment_count'] * 0.05);
    $scoreB = (strtotime($b['created_at']) / 100000) + ($b['like_count'] * 0.1) + ($b['comment_count'] * 0.05);
    return $scoreB <=> $scoreA;
});

// Limit total posts
$posts = array_slice($allPosts, 0, 12);

// ============================================================================
// STORIES AND SUGGESTED USERS (KEEP AS IS)
// ============================================================================

// Get stories from followed users (only non-expired)
$stmt = $pdo->prepare("
    SELECT s.*, u.username, u.profile_pic, u.full_name, u.is_verified
    FROM stories s
    JOIN users u ON s.user_id = u.id
    WHERE s.user_id IN (
        SELECT following_id FROM follows WHERE follower_id = ?
        UNION
        SELECT ?
    )
    AND s.expires_at > NOW()
    ORDER BY s.created_at DESC
");
$stmt->execute([$currentUser['id'], $currentUser['id']]);
$stories = $stmt->fetchAll();

// Get suggested users to follow
$stmt = $pdo->prepare("
    SELECT u.*,
           (SELECT COUNT(*) FROM followers WHERE following_id = u.id) as follower_count,
           CASE WHEN EXISTS(
               SELECT 1 FROM followers f1 
               JOIN followers f2 ON f1.follower_id = f2.following_id 
               WHERE f1.following_id = u.id 
               AND f2.follower_id = ?
           ) THEN 1 ELSE 0 END as has_mutual_followers
    FROM users u
    WHERE u.id != ?
    AND u.id NOT IN (
        SELECT following_id FROM follows WHERE follower_id = ?
    )
    ORDER BY has_mutual_followers DESC, follower_count DESC, RAND()
    LIMIT 5
");

$suggestedUsers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DOOPHER | Home</title>
    <link rel="icon" href="assets/video-placeholder.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#ff520da6">
    <link rel="stylesheet" href="responsive.css">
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
<script>
// Notifications functionalit
document.addEventListener('DOMContentLoaded', () => {
    const hoverCache = {};

    document.querySelectorAll('.hover-user').forEach(el => {
        const card = el.querySelector('.user-hover-card');
        const userId = el.dataset.userId;
        let timeout;

        // Function to show card
        const showCard = () => {
            clearTimeout(timeout);
            card.classList.add('show');

            if (!hoverCache[userId]) {
                card.innerHTML = `<div class="hover-skeleton">
                    <div class="skeleton-avatar"></div>
                    <div class="skeleton-line short"></div>
                    <div class="skeleton-line long"></div>
                    <div class="skeleton-line medium"></div>
                </div>`;
                fetch(`ajax/user_hover_card.php?user_id=${userId}`)
                    .then(res => res.text())
                    .then(html => {
                        card.innerHTML = html;
                        hoverCache[userId] = html;
                        attachFollowEvents(card);
                    });
            } else {
                card.innerHTML = hoverCache[userId];
            }
        };

        // Function to hide card with small delay
        const hideCard = () => {
            timeout = setTimeout(() => card.classList.remove('show'), 200);
        };

        // Hover on author name
        el.addEventListener('mouseenter', showCard);
        el.addEventListener('mouseleave', hideCard);

        // Hover on card itself
        card.addEventListener('mouseenter', () => clearTimeout(timeout));
        card.addEventListener('mouseleave', hideCard);

        // Mobile tap version
        el.addEventListener('click', e => {
            e.preventDefault();
            if (!card.classList.contains('show')) {
                showCard();
            } else {
                card.classList.remove('show');
            }
        });
    });

    function attachFollowEvents(card) {
        const btn = card.querySelector('.hover-follow-btn');
        if (!btn) return;

        btn.addEventListener('click', () => {
            const uid = btn.dataset.userId;
            const action = btn.classList.contains('following') ? 'unfollow' : 'follow';

            fetch(`ajax/follow_toggle.php?user_id=${uid}&action=${action}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        btn.textContent = data.following ? 'Following' : 'Follow';
                        btn.classList.toggle('following', data.following);
                    }
                });
        });
    }
});
</script>



<script>
// Story Viewer Variables
let currentStories = [];
let currentStoryIndex = 0;
let currentUserStories = [];
let storyInterval;
let isStoryPaused = false;

// Open Story Viewer
async function openStoryViewer(userId) {
    try {
        // Fetch user's stories
        const response = await fetch(`ajax/get_stories.php?user_id=${userId}`);
        const data = await response.json();
        
        if (data.success && data.stories.length > 0) {
            currentUserStories = data.stories;
            currentStories = data.stories;
            currentStoryIndex = 0;
            
            // Show story viewer
            const viewer = document.getElementById('storyViewer');
            viewer.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            // Load first story
            loadStory(0);
            
            // Start progress
            startStoryProgress();
            
            // Record view
            recordStoryView(currentStories[0].id);
        } else {
            showToast('No stories available', 'info');
        }
    } catch (error) {
        console.error('Error loading stories:', error);
        showToast('Failed to load stories', 'error');
    }
}

// Load Story
function loadStory(index) {
    if (index < 0 || index >= currentStories.length) {
        closeStoryViewer();
        return;
    }
    
    const story = currentStories[index];
    currentStoryIndex = index;
    
    // Update UI
    document.getElementById('storyUserAvatar').src = `uploads/profile/${story.profile_pic}`;
    document.getElementById('storyUserName').textContent = story.full_name;
    document.getElementById('storyTime').textContent = getTimeAgo(story.created_at);
    document.getElementById('storyViewCount').textContent = story.view_count || 0;
    
    // Show image or video
    const storyImage = document.getElementById('storyImage');
    const storyVideo = document.getElementById('storyVideo');
    
    if (story.image.includes('.mp4') || story.image.includes('.mov') || story.image.includes('.avi')) {
        // It's a video
        storyImage.style.display = 'none';
        storyVideo.style.display = 'block';
        storyVideo.src = `uploads/stories/${story.image}`;
        storyVideo.play();
    } else {
        // It's an image
        storyImage.style.display = 'block';
        storyVideo.style.display = 'none';
        storyVideo.pause();
        storyImage.src = `uploads/stories/${story.image}`;
    }
    
    // Update progress bars
    updateProgressBars();
}

// Start Story Progress
function startStoryProgress() {
    // Clear existing interval
    clearInterval(storyInterval);
    
    // Reset all progress bars
    const progressBars = document.querySelectorAll('.story-progress-fill');
    progressBars.forEach(bar => {
        bar.style.width = '0%';
        bar.classList.remove('active', 'paused');
    });
    
    // Start current story progress
    const currentBar = document.querySelector(`[data-story-index="${currentStoryIndex}"] .story-progress-fill`);
    if (currentBar) {
        currentBar.classList.add('active');
        if (isStoryPaused) {
            currentBar.classList.add('paused');
        }
    }
    
    // Set interval for next story
    storyInterval = setTimeout(() => {
        nextStory();
    }, 10000); // 10 seconds per story
}

// Update Progress Bars
function updateProgressBars() {
    const container = document.getElementById('storyProgress');
    container.innerHTML = '';
    
    currentStories.forEach((story, index) => {
        const progressBar = document.createElement('div');
        progressBar.className = 'story-progress-bar';
        progressBar.setAttribute('data-story-index', index);
        progressBar.innerHTML = `<div class="story-progress-fill"></div>`;
        container.appendChild(progressBar);
    });
}

// Next Story
function nextStory() {
    if (currentStoryIndex < currentStories.length - 1) {
        // Record view for current story
        recordStoryView(currentStories[currentStoryIndex].id);
        
        // Move to next story
        currentStoryIndex++;
        loadStory(currentStoryIndex);
        startStoryProgress();
    } else {
        // No more stories from this user
        closeStoryViewer();
        // You could implement logic to move to next user's stories here
    }
}

// Previous Story
function prevStory() {
    if (currentStoryIndex > 0) {
        currentStoryIndex--;
        loadStory(currentStoryIndex);
        startStoryProgress();
    }
}

// Pause/Resume Story
function pauseStory() {
    const video = document.getElementById('storyVideo');
    const pauseBtn = document.getElementById('pauseBtn');
    const currentBar = document.querySelector(`[data-story-index="${currentStoryIndex}"] .story-progress-fill`);
    
    if (video.style.display !== 'none') {
        if (video.paused) {
            video.play();
            pauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
            if (currentBar) currentBar.classList.remove('paused');
            isStoryPaused = false;
        } else {
            video.pause();
            pauseBtn.innerHTML = '<i class="fas fa-play"></i>';
            if (currentBar) currentBar.classList.add('paused');
            isStoryPaused = true;
        }
    } else {
        // For images, just pause/resume progress
        if (isStoryPaused) {
            pauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
            if (currentBar) currentBar.classList.remove('paused');
            isStoryPaused = false;
            startStoryProgress();
        } else {
            pauseBtn.innerHTML = '<i class="fas fa-play"></i>';
            if (currentBar) currentBar.classList.add('paused');
            isStoryPaused = true;
            clearTimeout(storyInterval);
        }
    }
}

// Close Story Viewer
function closeStoryViewer() {
    const viewer = document.getElementById('storyViewer');
    viewer.classList.remove('active');
    document.body.style.overflow = 'auto';
    
    // Clear interval
    clearInterval(storyInterval);
    
    // Pause video if playing
    const video = document.getElementById('storyVideo');
    video.pause();
    
    // Reset variables
    currentStories = [];
    currentStoryIndex = 0;
    currentUserStories = [];
    isStoryPaused = false;
    
    // Update story borders (mark as viewed)
    updateStoryBorders();
}

// Record Story View
async function recordStoryView(storyId) {
    try {
        await fetch('ajax/record_story_view.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `story_id=${storyId}`
        });
    } catch (error) {
        console.error('Error recording story view:', error);
    }
}

// Send Story Reaction
function sendStoryReaction(emoji) {
    const storyId = currentStories[currentStoryIndex].id;
    // Send reaction via AJAX
    fetch('ajax/send_story_reaction.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `story_id=${storyId}&reaction=${emoji}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Reaction sent!', 'success');
        }
    })
    .catch(error => {
        console.error('Error sending reaction:', error);
    });
}

// Reply to Story
function replyToStory() {
    const input = document.getElementById('storyReplyInput');
    input.focus();
}

// Send Story Reply
function sendStoryReply() {
    const input = document.getElementById('storyReplyInput');
    const message = input.value.trim();
    
    if (message) {
        const storyId = currentStories[currentStoryIndex].id;
        
        fetch('ajax/send_story_reply.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `story_id=${storyId}&message=${encodeURIComponent(message)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Reply sent!', 'success');
                input.value = '';
            }
        })
        .catch(error => {
            console.error('Error sending reply:', error);
        });
    }
}

// View Story Views
async function viewStoryViews() {
    const storyId = currentStories[currentStoryIndex].id;
    
    try {
        const response = await fetch(`ajax/get_story_views.php?story_id=${storyId}`);
        const data = await response.json();
        
        if (data.success) {
            const modal = document.getElementById('storyViewsModal');
            const list = document.getElementById('viewsList');
            
            list.innerHTML = '';
            
            if (data.views.length > 0) {
                data.views.forEach(view => {
                    const viewItem = document.createElement('div');
                    viewItem.className = 'view-item';
                    viewItem.innerHTML = `
                        <img src="uploads/profile/${view.profile_pic}" alt="${view.full_name}">
                        <div class="view-info">
                            <div class="view-name">${view.full_name}</div>
                            <div class="view-time">${getTimeAgo(view.viewed_at)}</div>
                        </div>
                    `;
                    list.appendChild(viewItem);
                });
            } else {
                list.innerHTML = '<div class="no-views">No views yet</div>';
            }
            
            modal.style.display = 'flex';
        }
    } catch (error) {
        console.error('Error loading story views:', error);
        showToast('Failed to load views', 'error');
    }
}

// Close Story Views
function closeStoryViews() {
    document.getElementById('storyViewsModal').style.display = 'none';
}

// Update Story Borders
function updateStoryBorders() {
    // Update all story borders to "viewed" state
    document.querySelectorAll('.story-avatar.unviewed, .story-border.unviewed').forEach(el => {
        el.classList.remove('unviewed');
        el.classList.add('viewed');
    });
}

// Get Time Ago
function getTimeAgo(timestamp) {
    const now = new Date();
    const past = new Date(timestamp);
    const diff = Math.floor((now - past) / 1000); // difference in seconds
    
    if (diff < 60) return 'Just now';
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;
    return `${Math.floor(diff / 604800)}w ago`;
}

// Close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeStoryViewer();
        closeStoryViews();
    }
});

// Close when clicking outside story viewer
document.getElementById('storyViewer').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStoryViewer();
    }
});
</script>
    
    <!-- Sidebar -->]<!-- Create Container (Same as before but positioned absolutely) -->
<!-- Create Post Modal -->
 
<form id="createPostForm" method="POST" enctype="multipart/form-data">
    <div class="create-modal-overlay" id="createModalOverlay">
    <div class="create-modal-container" id="createModal">
        <!-- Modal Header -->
        <div class="modal-header">
            <h2>Create Post</h2>
            <button class="modal-close" onclick="closeCreatePostModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <!-- User Info -->
        <div class="modal-user-info">
            <img src="uploads/profile/<?php echo htmlspecialchars($currentUser['profile_pic']); ?>" 
                 alt="<?php echo htmlspecialchars($currentUser['full_name']); ?>"
                 class="modal-user-avatar">
            <div class="modal-user-details">
                <div class="modal-user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                <div class="modal-privacy-selector">
                    <button class="privacy-btn" onclick="togglePrivacyOptions()">
                        <i class="fas fa-globe-americas"></i>
                        <span>Public</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="privacy-options" id="privacyOptions">
                        <div class="privacy-option" onclick="selectPrivacy('public')">
                            <i class="fas fa-globe-americas"></i>
                            <div class="privacy-info">
                                <div class="privacy-label">Public</div>
                                <div class="privacy-desc">Anyone on or off SocialApp</div>
                            </div>
                        </div>
                        <div class="privacy-option" onclick="selectPrivacy('friends')">
                            <i class="fas fa-user-friends"></i>
                            <div class="privacy-info">
                                <div class="privacy-label">Friends</div>
                                <div class="privacy-desc">Your friends on SocialApp</div>
                            </div>
                        </div>
                        <div class="privacy-option" onclick="selectPrivacy('only_me')">
                            <i class="fas fa-lock"></i>
                            <div class="privacy-info">
                                <div class="privacy-label">Only me</div>
                                <div class="privacy-desc">Only you can see this post</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Collaboration Tagging -->
<div class="collaboration-section" id="collaborationSection">
    <div class="collaboration-header">
        <i class="fas fa-user-plus"></i>
        <span>Add Collaborators</span>
        <button type="button" class="toggle-collaboration" onclick="toggleCollaborationSection()">
            <i class="fas fa-chevron-down"></i>
        </button>
    </div>
    
    <div class="collaboration-body" id="collaborationBody" style="display:none;">
        <div class="collaboration-search">
            <i class="fas fa-search"></i>
            <input type="text" 
                   id="collaboratorSearch"
                   placeholder="Search for friends to collaborate..."
                   oninput="searchCollaborators(this.value)">
        </div>
        
        <div class="selected-collaborators" id="selectedCollaborators">
            <!-- Selected collaborators will appear here -->
        </div>
        
        <div class="collaborators-list" id="collaboratorsList">
            <!-- Friends list will be loaded here -->
        </div>
        
        <div class="collaboration-note">
            <i class="fas fa-info-circle"></i>
            <small>Collaborators will be able to edit this post and it will appear on both profiles</small>
        </div>
    </div>
</div>
        
        <!-- Post Content -->
        <div class="modal-content-area">
            <textarea class="post-content-input" 
                      id="postContentInput"
                      placeholder="What's on your mind, <?php echo htmlspecialchars(explode(' ', $currentUser['full_name'])[0]); ?>?"
                      rows="5"></textarea>
            <div class="char-counter">
                <span id="charCount">0</span>/2000
            </div>
        </div>

        
        <!-- Media Preview -->
        <div class="media-preview-area" id="mediaPreviewArea">
            <!-- Media previews will be added here -->
        </div>

        
        <!-- Add to Post Options -->
        <div class="add-to-post">
            <div class="add-to-post-label">Add to your post</div>
            <div class="add-to-post-options">
                <label class="add-option photo-option">
                    <i class="fas fa-image"></i>
                    <span>Photo/Video</span>
                    <input type="file" 
                           id="mediaUploadInput"
                           accept="image/*,video/*" 
                           multiple
                           style="display: none;"
                           onchange="handleMediaUpload(event)">
                </label>
                
                <button class="add-option feeling-option" onclick="openFeelingPicker()">
                    <i class="fas fa-smile"></i>
                    <span>Feeling/Activity</span>
                </button>
                
                <button class="add-option location-option" onclick="openLocationPicker()">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Check in</span>
                </button>
                
                <button class="add-option tag-option" onclick="openTagPicker()">
                    <i class="fas fa-user-tag"></i>
                    <span>Tag People</span>
                </button>
                
                <button class="add-option more-option" onclick="openMoreOptions()">
                    <i class="fas fa-ellipsis-h"></i>
                    <span>More</span>
                </button>
            </div>
        </div>
        
        <!-- Post Button -->
        <div class="modal-actions">
            <button class="post-submit-btn" onclick="submitPost()">
                <i class="fas fa-paper-plane"></i>
                Post
            </button>
        </div>
    </div>
</div>
</form>

<!-- Feeling Picker Modal -->
<div class="picker-modal" id="feelingPicker">
    <div class="picker-header">
        <h3>How are you feeling?</h3>
        <button class="picker-close" onclick="closeFeelingPicker()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="picker-body">
        <div class="feelings-categories">
            <button class="category-btn active" data-category="all">All</button>
            <button class="category-btn" data-category="happy">Happy</button>
            <button class="category-btn" data-category="sad">Sad</button>
            <button class="category-btn" data-category="funny">Funny</button>
            <button class="category-btn" data-category="love">Love</button>
        </div>
        <div class="feelings-grid" id="feelingsGrid">
            <!-- Feelings will be loaded here -->
        </div>
    </div>
</div>

<!-- Location Picker Modal -->
<div class="picker-modal" id="locationPicker">
    <div class="picker-header">
        <h3>Check in</h3>
        <button class="picker-close" onclick="closeLocationPicker()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="picker-body">
        <div class="location-search-box">
            <i class="fas fa-search"></i>
            <input type="text" 
                   placeholder="Search for a location..."
                   id="locationSearchInput"
                   oninput="searchLocations(this.value)">
        </div>
        <div class="location-suggestions">
            <div class="suggestion-item" onclick="selectLocation('Current Location')">
                <i class="fas fa-location-arrow"></i>
                <div class="suggestion-text">
                    <div class="suggestion-title">Current Location</div>
                    <div class="suggestion-desc">Use your current location</div>
                </div>
            </div>
            <!-- More suggestions will be added here -->
        </div>
    </div>
</div>

<!-- Overlay Backdrop -->
<div class="container-overlay" id="containerOverlay"></div>
    <!-- Header -->
    <!-- Main Content -->
    <div class="main-content">
        
        <div class="stories-section">
            <!-- Stories -->
            <div class="stories-container">
                <h3 class="stories-title">Recent Stories</h3>
                <div class="stories-list">
                    <!-- Add Story Button -->
                    <div class="story-item" onclick="openAddStoryModal()">
                        <div class="story-circle story-add">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div class="story-username">Add Story</div>
                    </div>
                    <!-- Story Indicators in Header -->
<div class="header-stories">
    <?php
    // Get stories from users you follow
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.username, u.full_name, u.profile_pic, 
               EXISTS(SELECT 1 FROM stories s WHERE s.user_id = u.id AND s.expires_at > NOW()) as has_story,
               EXISTS(SELECT 1 FROM story_views sv JOIN stories s ON sv.story_id = s.id WHERE s.user_id = u.id AND sv.user_id = ?) as has_viewed
        FROM users u
        JOIN follows f ON u.id = f.following_id
        WHERE f.follower_id = ?
        AND EXISTS(SELECT 1 FROM stories s WHERE s.user_id = u.id AND s.expires_at > NOW())
        ORDER BY u.full_name
        LIMIT 10
    ");
    $stmt->execute([$currentUser['id'], $currentUser['id']]);
    $storyUsers = $stmt->fetchAll();
    
    if (!empty($storyUsers)): 
    ?>
    <div class="stories-scroll">
        <?php foreach($storyUsers as $storyUser): ?>
        <div class="story-indicator" onclick="openStoryViewer(<?php echo $storyUser['id']; ?>)">
            <div class="story-avatar <?php echo $storyUser['has_viewed'] ? 'viewed' : 'unviewed'; ?>">
                <img src="uploads/profile/<?php echo htmlspecialchars($storyUser['profile_pic']); ?>" 
                     alt="<?php echo htmlspecialchars($storyUser['full_name']); ?>">
            </div>
            <div class="story-username">
                <?php echo htmlspecialchars(explode(' ', $storyUser['full_name'])[0]); ?>
            <?php if(isset($user['is_verified']) && $user['is_verified']): ?>
            <i class="fas fa-check-circle verified-badge"></i>
            <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
                </div>
            </div>
            <!-- Create Post -->
<!-- Create Post -->
<form class="create-post" id="quickPostForm" onsubmit="handleQuickPost(event)" enctype="multipart/form-data">
    <div class="post-input">
        <div class="post-profile-pic">
            <img src="uploads/profile/<?php echo htmlspecialchars($currentUser['profile_pic']); ?>" 
                 alt="<?php echo htmlspecialchars($currentUser['full_name']); ?>">
        </div>
        <textarea name="content" 
                  class="post-content-in" 
                  placeholder="What's on your mind?" 
                  rows="3"
                  minlength="1"
                  maxlength="2000"
                  required></textarea>
        <div class="char-counter" id="charCounter">0/2000</div>
        
        <!-- Media Upload (Optional - keep if you want media support) -->
        <div class="media-upload-section" style="display: none;" id="mediaUploadSection">
            <div class="media-preview" id="mediaPreview"></div>
            <input type="file" 
                   name="media[]" 
                   id="mediaInput" 
                   multiple 
                   accept="image/*,video/*" 
                   style="display: none;">
        </div>
        
        <div class="post-actions">
            <div class="action-buttons">
                <!-- Emoji button (you can add emoji functionality later) -->
                <button type="button" class="action-btn" onclick="showEmojiPicker()">
                    <i class="fas fa-smile"></i>
                </button>
                <!-- Privacy selector -->
            </div>
            <button type="submit" class="post-btn post-submit-btn">Post</button>
        </div>
    </div>
</form>
            <!-- Posts Feed -->
<div class="posts-feed">
    <?php foreach($posts as $post): 
        $is_verified = isset($post['is_verified']) ? (int)$post['is_verified'] : 0;
        $is_following = isset($post['is_following']) ? (int)$post['is_following'] : 0;
    ?>
    <div class="post-card" id="post-<?php echo $post['id']; ?>">
        <div class="post-header">
            <div class="post-author-pic">
                <img src="uploads/profile/<?php echo htmlspecialchars($post['profile_pic'] ?? 'default_profile.jpg'); ?>" 
                     alt="<?php echo htmlspecialchars($post['full_name']); ?>"
                     onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($post['full_name']); ?>&background=ff4500&color=fff'">
            </div>
            <div class="post-author-info">
                <div class="post-author-name hover-user" data-user-id="<?php echo (int)$post['user_id']; ?>">
                    <?php echo htmlspecialchars($post['full_name']); ?>
                    
                    <?php if ($is_verified === 1): ?>
                    <i class="fas fa-check-circle verified-badge"></i>
                    <?php endif; ?>
                    
                    <!-- Follow button for discovery posts -->
                    <?php if (!$is_following && $post['user_id'] != $currentUser['id']): ?>
                    <button class="follow-btn-mini" 
                            onclick="followUser(<?php echo $post['user_id']; ?>, this)"
                            style="margin-left: 10px; padding: 3px 10px; font-size: 12px; border-radius: 15px; background: #ff4500; color: white; border: none; cursor: pointer;">
                        <i class="fas fa-plus"></i> Follow
                    </button>
                    <?php endif; ?>
                    <!-- Hover Card -->
                    <div class="user-hover-card" id="hover-card-<?php echo (int)$post['user_id']; ?>">
                        <div class="hover-skeleton">
                            <div class="skeleton-avatar"></div>
                            <div class="skeleton-line short"></div>
                            <div class="skeleton-line long"></div>
                            <div class="skeleton-line medium"></div>
                        </div>
                    </div>
                </div>
                <div class="post-time">
                    <?php 
                    $post_time = strtotime($post['created_at']);
                    $time_diff = time() - $post_time;
                    
                    if ($time_diff < 60) {
                        echo 'Just now';
                    } elseif ($time_diff < 3600) {
                        echo floor($time_diff / 60) . ' min ago';
                    } elseif ($time_diff < 86400) {
                        echo floor($time_diff / 3600) . ' hour' . (floor($time_diff / 3600) > 1 ? 's' : '') . ' ago';
                    } elseif ($time_diff < 604800) {
                        echo floor($time_diff / 86400) . ' day' . (floor($time_diff / 86400) > 1 ? 's' : '') . ' ago';
                    } else {
                        echo date('M j, Y g:i A', $post_time);
                    }
                    ?>
                </div>
            </div>
            <button class="post-menu-btn" onclick="togglePostMenu(<?php echo $post['id']; ?>)">
                <i class="fas fa-ellipsis-h"></i>
            </button>

<!-- Post Menu Overlay -->
            <div class="post-menu-overlay" id="post-menu-<?php echo $post['id']; ?>">
                <div class="post-menu-content">
                    <?php
                    // Check if post is already saved
                    $isSaved = false;
                    if (isset($currentUser['id'])) {
                        $stmt = $pdo->prepare("SELECT id FROM saved_posts WHERE user_id = ? AND post_id = ?");
                        $stmt->execute([$currentUser['id'], $post['id']]);
                        $isSaved = $stmt->fetch() !== false;
                    }
                    ?>
                    
                    <button class="post-menu-item" onclick="toggleSavePost(<?php echo $post['id']; ?>, this)">
                        <i class="fas fa-<?php echo $isSaved ? 'bookmark' : 'bookmark'; ?>" 
                        style="color: <?php echo $isSaved ? '#ff4500' : ''; ?>"></i>
                        <span><?php echo $isSaved ? 'Unsave Post' : 'Save Post'; ?></span>
                    </button>
                    
                    
                    <?php if ($post['user_id'] == $currentUser['id']): ?>
                    <button class="post-menu-item" onclick="editPost(<?php echo $post['id']; ?>)">
                        <i class="fas fa-edit"></i>
                        <span>Edit Post</span>
                    </button>
                    
                    <button class="post-menu-item text-danger" onclick="deletePost(<?php echo $post['id']; ?>)">
                        <i class="fas fa-trash"></i>
                        <span>Delete Post</span>
                    </button>
                    <?php else: ?>
                    <button class="post-menu-item" onclick="openReportModal(<?php echo $post['id']; ?>, <?php echo $post['user_id']; ?>)">
                        <i class="fas fa-flag"></i>
                        <span>Report Post</span>
                    </button>
                    
                    <?php endif; ?>
                    
                    <button class="post-menu-item" onclick="togglePostMenu(<?php echo $post['id']; ?>)">
                        <i class="fas fa-times"></i>
                        <span>Cancel</span>
                    </button>
                </div>
            </div>

            <!-- Report Modal -->
            <div class="report-modal-overlay" id="reportModal">
                <div class="report-modal-content">
                    <div class="report-modal-header">
                        <h3>Report Post</h3>
                        <button class="close-modal" onclick="closeReportModal()">&times;</button>
                    </div>
                    
                    <form id="reportForm" onsubmit="submitReport(event)">
                        <input type="hidden" id="reportPostId">
                        <input type="hidden" id="reportUserId">
                        
                        <div class="form-group">
                            <label>Reason for reporting</label>
                            <select id="reportReason" class="form-select" required>
                                <option value="">Select a reason</option>
                                <option value="spam">Spam or misleading</option>
                                <option value="inappropriate">Inappropriate content</option>
                                <option value="violence">Violence or dangerous content</option>
                                <option value="hate_speech">Hate speech or symbols</option>
                                <option value="harassment">Harassment or bullying</option>
                                <option value="copyright">Copyright infringement</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Additional details (optional)</label>
                            <textarea id="reportDescription" class="form-textarea" 
                                    placeholder="Please provide more details about your report..."></textarea>
                        </div>
                        
                        <div class="report-notice">
                            <i class="fas fa-info-circle"></i>
                            Your report is anonymous. The account owner won't know who reported them.
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" class="btn btn-secondary" onclick="closeReportModal()">Cancel</button>
                            <button type="submit" class="btn btn-danger">Submit Report</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="post-content">
            <p class="post-text"><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
            
            <?php 
            // Check media type
            $media_type = $post['media_type'] ?? 'image';
            $image = $post['image'] ?? null;
            $video = $post['video'] ?? null;
            $thumbnail = $post['thumbnail'] ?? null;
            
            if ($media_type === 'image' && $image):
            ?>
            <div class="post-media" onclick="likePost()">
                <img src="uploads/posts/<?php echo htmlspecialchars($image); ?>" 
                     class="post-image" 
                     alt="Post Image"
                     onclick="openImageModal(this.src)"
                     onerror="this.src='https://via.placeholder.com/600x400?text=Image+Not+Found'">
            </div>
            <?php elseif ($media_type === 'video' && $video): ?>
            <div class="post-media" onclick="likePost()">
                <div class="video-wrapper">
                    <video controls 
                           class="post-video"
                           poster="<?php echo $thumbnail ? 'uploads/posts/' . htmlspecialchars($thumbnail) : 'assets/video-placeholder.png'; ?>"
                           onerror="this.poster='https://via.placeholder.com/600x400?text=Video+Not+Found'">
                        <source src="uploads/posts/<?php echo htmlspecialchars($video); ?>" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                    <div class="video-overlay" onclick="playVideo(this)">
                        <i class="fas fa-play"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="post-stats">
            <span><?php echo isset($post['like_count']) ? (int)$post['like_count'] : 0; ?> likes</span>
            <span><?php echo isset($post['comment_count']) ? (int)$post['comment_count'] : 0; ?> comments</span>
        </div>
        
        <div class="post-actions-bar">
            <button class="post-action-btn <?php echo isset($post['liked']) && $post['liked'] ? 'liked' : ''; ?>" 
                    onclick="likePost(<?php echo $post['id']; ?>, this)">
                <i class="fas fa-thumbs-up"></i>
                <span><?php echo isset($post['liked']) && $post['liked'] ? 'Liked' : 'Like'; ?></span>
            </button>
            <button class="post-action-btn" onclick="focusComment(<?php echo $post['id']; ?>)">
                <i class="fas fa-comment"></i>
                <span>Comment</span>
            </button>
            <button class="post-action-btn" onclick="sharePost(<?php echo $post['id']; ?>)">
                <i class="fas fa-share"></i>
                <span>Share</span>
            </button>
        </div>
        
        <!-- Comments Section -->
                    <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="padding: 15px 20px; border-top: 1px solid var(--gray); display: none;">
                        <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                            <!-- Comments will be loaded here -->
                        </div>
                        <form class="comment-form" onsubmit="submitComment(event, <?php echo $post['id']; ?>)">
                            <div style="display: flex; gap: 10px;">
                                <input type="text" class="post-content-input" style="flex: 1; padding: 10px;" placeholder="Write a comment..." id="comment-input-<?php echo $post['id']; ?>">
                                <button type="submit" class="post-btn" style="padding: 10px 20px;">Post</button>
                            </div>
                        </form>
                    </div>

    </div>
    <?php endforeach; ?>
</div>
        <!-- Header -->
<header class="header">
    <!-- Logo -->
<ul>
    <div class="header-logo">
        <a href="index.php" class="logo-link">
            <img src="app1q.PNG" alt="">
            <span class="logo-text">DOO<span class="logo-highlight">PHER</span></span>
        </a>
    </div>
    

    
    <!-- Navigation Menu -->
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
<!-- In your header.php or wherever the messaging icon is -->
<div class="header-action" onclick="openMessenger()">
    <div class="action-icon">
        <i class="fas fa-comment-dots"></i>
        <?php
        // Get unread message count for current user
        if (isset($currentUser['id'])) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as unread_count 
                FROM messages 
                WHERE receiver_id = ? AND is_read = 0
            ");
            $stmt->execute([$currentUser['id']]);
            $result = $stmt->fetch();
            $unreadCount = $result['unread_count'];
            
            if ($unreadCount > 0): ?>
                <span class="notification-badge" id="messageNotification">
                    <?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?>
                </span>
            <?php endif;
        }
        ?>
    </div>
</div>
        <!-- MESSAGE OVERLAY -->
         <!-- Add this modal to your header or layout -->
<div id="messengerModal" class="messenger-modal" style="display: none;">
    <div class="messenger-header">
        <h3>Messages</h3>
        <button onclick="closeMessenger()" class="close-btn">&times;</button>
    </div>
    <div class="messenger-search">
        <input type="text" placeholder="Search messages..." id="messengerSearch">
    </div>
    <div class="messenger-conversations" id="messengerConversations">
        <?php
        // Get recent conversations with unread count
        if (isset($currentUser['id'])) {
            $stmt = $pdo->prepare("
                SELECT DISTINCT 
                    u.id as user_id,
                    u.username,
                    u.full_name,
                    u.profile_pic,
                    (SELECT content FROM messages 
                     WHERE (sender_id = ? AND receiver_id = u.id) 
                     OR (sender_id = u.id AND receiver_id = ?) 
                     ORDER BY created_at DESC LIMIT 1) as last_message,
                    (SELECT COUNT(*) FROM messages 
                     WHERE receiver_id = ? AND sender_id = u.id AND is_read = 0) as unread_count
                FROM users u
                JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
                WHERE (m.sender_id = ? OR m.receiver_id = ?) 
                AND u.id != ?
                ORDER BY (SELECT created_at FROM messages 
                         WHERE (sender_id = ? AND receiver_id = u.id) 
                         OR (sender_id = u.id AND receiver_id = ?) 
                         ORDER BY created_at DESC LIMIT 1) DESC
                LIMIT 10
            ");
            $stmt->execute([
                $currentUser['id'], $currentUser['id'],
                $currentUser['id'],
                $currentUser['id'], $currentUser['id'],
                $currentUser['id'],
                $currentUser['id'], $currentUser['id']
            ]);
            $recentConversations = $stmt->fetchAll();
            
            foreach ($recentConversations as $conv):
        ?>
        <div class="messenger-item" onclick="goToConversation(<?php echo $conv['user_id']; ?>)">
            <img src="<?php 
                if (!empty($conv['profile_pic'])) {
                    if (strpos($conv['profile_pic'], 'http') === 0) {
                        echo htmlspecialchars($conv['profile_pic']);
                    } else {
                        echo 'uploads/profile/' . htmlspecialchars($conv['profile_pic']);
                    }
                } else {
                    echo 'https://ui-avatars.com/api/?name=' . urlencode($conv['full_name'] ?? $conv['username']) . '&background=ff4500&color=fff';
                }
            ?>" alt="<?php echo htmlspecialchars($conv['full_name'] ?? $conv['username']); ?>" class="messenger-avatar">
            <div class="messenger-info">
                <div class="messenger-name">
                    <?php echo htmlspecialchars($conv['full_name'] ?? $conv['username']); ?>
                    <?php if ($conv['unread_count'] > 0): ?>
                        <span class="messenger-unread"><?php echo $conv['unread_count']; ?></span>
                    <?php endif; ?>
                </div>
                <div class="messenger-preview">
                    <?php 
                    $preview = htmlspecialchars($conv['last_message'] ?? '');
                    echo strlen($preview) > 30 ? substr($preview, 0, 30) . '...' : $preview;
                    ?>
                </div>
            </div>
        </div>
        <?php endforeach; 
        } ?>
    </div>
    <div class="messenger-footer">
        <a href="messages.php" class="view-all-btn">View all messages</a>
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
        <!-- Right Sidebar -->
        <div class="right-sidebar">
            <!-- Profile Card -->
            <!-- Suggestions -->
            <div class="suggestions-card">
                <h3 class="suggestions-title">Suggestions For You</h3>
                <?php foreach($suggestedUsers as $user): ?>
                <div class="suggestion-item">
                    <div class="suggestion-pic">
                        <img src="uploads/profile/<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="<?php echo htmlspecialchars($user['full_name']); ?>">
                    </div>
                    <div class="suggestion-info">
                        <div class="suggestion-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                        <!-- <div class="suggestion-username">@<?php echo htmlspecialchars($user['username']); ?></div> -->
                    </div>
                    <button class="follow-btn" onclick="followUser(<?php echo $user['id']; ?>, this)">Follow</button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <!-- Include Sidebar Post Creator -->


    <!-- Story Modal -->
    <div class="story-modal" id="storyModal">
        <div class="story-modal-content">
            <img id="storyModalImg" class="story-modal-img" src="" alt="Story">
            <button class="story-modal-close" onclick="closeStoryModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <!-- Add Story Modal -->
<!-- Add Story Modal -->
<div class="add-story-modal" id="addStoryModal">
    <div class="add-story-content">
        <h3 class="add-story-title">Add New Story</h3>
        
        <!-- Story Type Selector -->
        <div class="story-type-selector">
            <button type="button" class="story-type-btn active" data-type="image" onclick="setStoryType('image')">
                <i class="fas fa-image"></i> Photo
            </button>
            <button type="button" class="story-type-btn" data-type="video" onclick="setStoryType('video')">
                <i class="fas fa-video"></i> Video
            </button>
            <button type="button" class="story-type-btn" data-type="music" onclick="setStoryType('music')">
                <i class="fab fa-spotify"></i> Music
            </button>
        </div>
        
        <form method="POST" enctype="multipart/form-data" class="add-story-form" id="storyForm">
            <input type="hidden" name="add_story" value="1">
            <input type="hidden" name="story_type" id="storyTypeInput" value="image">
            
            <!-- Image/Video Preview -->
            <div class="story-preview" id="storyPreview">
                <i class="fas fa-image" id="previewIcon" style="font-size: 48px; color: var(--gray);"></i>
                <img id="storyPreviewImg" src="" alt="Preview" style="display: none;">
                <video id="storyPreviewVideo" src="" alt="Preview" style="display: none;" controls></video>
            </div>
            
            <!-- Image Upload (default) -->
            <label class="story-upload-btn" id="imageUploadLabel">
                <i class="fas fa-upload"></i> Choose Image
                <input type="file" name="story_image" accept="image/*" style="display: none;" 
                       onchange="previewStoryMedia(this, 'image')">
            </label>
            
            <!-- Video Upload (hidden by default) -->
            <label class="story-upload-btn" id="videoUploadLabel" style="display: none;">
                <i class="fas fa-video"></i> Choose Video
                <input type="file" name="story_video" accept="video/*" style="display: none;" 
                       onchange="previewStoryMedia(this, 'video')">
            </label>
            
            <!-- Caption Input -->
            <textarea name="story_caption" class="story-caption-input" 
                      placeholder="Add a caption... (optional)" 
                      rows="3"></textarea>
            
            <!-- Video Duration Info -->
            <div class="video-info" id="videoInfo" style="display: none;">
                <i class="fas fa-clock"></i>
                <span id="videoDuration">Duration: 0s</span>
            </div>
            
            <!-- File Requirements -->
            <div class="file-requirements">
                <small id="fileRequirements">
                    Max 10MB • JPG, PNG, GIF
                </small>
            </div>
            
            <button type="submit" class="story-submit-btn" id="submitBtn">Add Story</button>
        </form>
        
        <button class="story-modal-close" style="position: absolute; top: 10px; right: 10px;" onclick="closeAddStoryModal()">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

<!-- Add Spotify Modal for music stories (if needed) -->
<div class="modal-overlay" id="spotifyModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Select a Song</h3>
            <button class="close-modal" onclick="closeSpotifyModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <!-- Spotify integration would go here -->
        </div>
    </div>
</div>

<!-- Story Viewer Modal -->
<div class="story-viewer-overlay" id="storyViewer">
    <!-- Progress Bars -->
    <div class="story-progress-container" id="storyProgress">
        <!-- Progress bars will be generated here -->
    </div>
    
    <!-- Story Content -->
    <div class="story-content-container">
        <div class="story-header">
            <div class="story-user-info">
                <img src="" alt="" class="story-user-avatar" id="storyUserAvatar">
                <div class="story-user-details">
                    <div class="story-user-name" style="display:  flex;align-items: center;gap:0.3rem;">
                        <h2 id="storyUserName"></h2>
                            <?php if(isset($user['is_verified']) && $user['is_verified']): ?>
    <i class="fas fa-check-circle verified-badge"></i>
    <?php endif; ?>
                    </div>
                    <div class="story-time" id="storyTime"></div>
                </div>
            </div>
            <div class="story-actions">
                <button class="story-action-btn" onclick="pauseStory()" id="pauseBtn">
                    <i class="fas fa-pause"></i>
                </button>
                <button class="story-action-btn" onclick="closeStoryViewer()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <div class="story-media-container">
            <img src="" alt="" class="story-media" id="storyImage">
            <video controls class="story-media" id="storyVideo" style="display: none;">
                Your browser does not support the video tag.
            </video>
            
            <!-- Navigation Arrows -->
            <button class="story-nav prev-story" onclick="prevStory()">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="story-nav next-story" onclick="nextStory()">
                <i class="fas fa-chevron-right"></i>
            </button>
            
            <!-- Story Actions -->
            <div class="story-bottom-actions">
                <button class="story-reaction-btn" onclick="sendStoryReaction('❤️')">
                    <i class="fas fa-heart"></i>
                </button>
                <button class="story-reaction-btn" onclick="sendStoryReaction('😂')">
                    <i class="fas fa-laugh"></i>
                </button>
                <button class="story-reaction-btn" onclick="sendStoryReaction('😮')">
                    <i class="fas fa-surprise"></i>
                </button>
                <button class="story-reaction-btn" onclick="replyToStory()">
                    <i class="fas fa-reply"></i>
                </button>
                <button class="story-reaction-btn" onclick="viewStoryViews()">
                    <i class="fas fa-eye"></i>
                    <span id="storyViewCount">0</span>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Reply Input -->
    <div class="story-reply-container">
        <input type="text" 
               class="story-reply-input" 
               placeholder="Send a message..."
               id="storyReplyInput">
        <button class="story-reply-send" onclick="sendStoryReply()">
            <i class="fas fa-paper-plane"></i>
        </button>
    </div>
</div>

<!-- Story Views Modal -->
<div class="modal-overlay" id="storyViewsModal">
    <div class="modal-content story-views-modal">
        <div class="modal-header">
            <h3>Story Views</h3>
            <button class="close-modal" onclick="closeStoryViews()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="views-list" id="viewsList">
                <!-- Views will be loaded here -->
            </div>
        </div>
    </div>
</div>
    <!-- Footer -->
    <!-- <footer class="footer">
        <div class="footer-logo">SocialApp</div>
        
        <div class="footer-links">
            <a href="#" class="footer-link">Home</a>
            <a href="#" class="footer-link">About</a>
            <a href="#" class="footer-link">Privacy</a>
            <a href="#" class="footer-link">Terms</a>
            <a href="#" class="footer-link">Help</a>
            <a href="#" class="footer-link">Contact</a>
        </div>
        
        <div class="copyright">
            &copy; 2023 SocialApp. All rights reserved. Connect with friends and the world around you.
        </div>
    </footer> -->
    <!-- Notifications Overlay -->
<!-- Story Reply Overlay Modal -->
<div id="storyReplyModal" class="story-overlay" style="display:none;">
    <div class="story-reply-container">
        <div class="story-reply-header">
            <h3>Send Reply</h3>
            <button class="close-modal" onclick="closeStoryReply()">&times;</button>
        </div>
        
        <div class="story-reply-content">
            <!-- Story Preview -->
            <div class="story-preview-reply">
                <div class="story-author-reply">
                    <img src="" alt="Story author" id="storyReplyAuthorPic">
                    <div>
                        <h4 id="storyReplyAuthorName"></h4>
                        <p id="storyReplyTime"></p>
                    </div>
                </div>
                <img src="" alt="Story" id="storyReplyImage" class="story-image-reply">
            </div>
            
            <!-- User Selection -->
            <div class="user-selection-section">
                <div class="section-header">
                    <i class="fas fa-users"></i>
                    <h4>Select User to Reply</h4>
                </div>
                <div class="user-search-box">
                    <input type="text" 
                           id="userSearchInput" 
                           placeholder="Search users..." 
                           onkeyup="searchUsers()">
                    <i class="fas fa-search"></i>
                </div>
                
                <div class="users-grid" id="usersGrid">
                    <!-- Users will be loaded here dynamically -->
                    <div class="loading-users">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Loading users...</p>
                    </div>
                </div>
            </div>
            
            <!-- Message Input -->
            <div class="message-input-section">
                <div class="selected-user-preview" id="selectedUserPreview" style="display: none;">
                    <div class="selected-user-info">
                        <img src="" alt="Selected user" id="selectedUserPic">
                        <div>
                            <h5 id="selectedUserName"></h5>
                            <p id="selectedUserUsername"></p>
                        </div>
                    </div>
                    <button class="btn-change-user" onclick="clearSelectedUser()">Change</button>
                </div>
                
                <textarea id="storyReplyMessage" 
                          placeholder="Type your reply message..." 
                          rows="3"></textarea>
                
                <div class="message-actions">
                    <div class="char-counter">
                        <span id="replyCharCount">0</span>/200
                    </div>
                    <button class="btn-send-reply" onclick="sendStoryReply()" disabled>
                        <i class="fas fa-paper-plane"></i> Send Reply
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Story Views Modal -->
<div id="storyViewsModal" class="modal-overlay" style="display: none;">
    <div class="story-views-container">
        <div class="story-views-header">
            <h3>Story Views</h3>
            <button class="close-modal" onclick="closeStoryViews()">&times;</button>
        </div>
        <div class="story-views-list" id="storyViewsList">
            <!-- Views will be loaded here -->
        </div>
    </div>
</div>
<script src="index.js"></script>
<script src="home.js"></script>
</body>
</html>
