function addPostToFeed(post) {
    const feed = document.querySelector('.posts-feed');
    if (!feed) return;
    
    const postElement = createPostElement(post);
    
    // Add to top of feed
    if (feed.firstChild) {
        feed.insertBefore(postElement, feed.firstChild);
    } else {
        feed.appendChild(postElement);
    }
};

// Add to your existing JavaScript file
function setStoryType(type) {
    // Update active button
    document.querySelectorAll('.story-type-btn').forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.type === type) {
            btn.classList.add('active');
        }
    });
    
    // Update hidden input
    document.getElementById('storyTypeInput').value = type;
    
    // Show/hide upload buttons
    const imageLabel = document.getElementById('imageUploadLabel');
    const videoLabel = document.getElementById('videoUploadLabel');
    const fileRequirements = document.getElementById('fileRequirements');
    const videoInfo = document.getElementById('videoInfo');
    const submitBtn = document.getElementById('submitBtn');
    const previewIcon = document.getElementById('previewIcon');
    
    // Reset preview
    document.getElementById('storyPreviewImg').style.display = 'none';
    document.getElementById('storyPreviewVideo').style.display = 'none';
    document.getElementById('storyPreviewImg').src = '';
    document.getElementById('storyPreviewVideo').src = '';
    previewIcon.style.display = 'block';
    
    if (type === 'image') {
        imageLabel.style.display = 'block';
        videoLabel.style.display = 'none';
        videoInfo.style.display = 'none';
        fileRequirements.textContent = 'Max 10MB • JPG, PNG, GIF';
        submitBtn.textContent = 'Add Photo Story';
        previewIcon.className = 'fas fa-image';
    } else if (type === 'video') {
        imageLabel.style.display = 'none';
        videoLabel.style.display = 'block';
        videoInfo.style.display = 'block';
        fileRequirements.textContent = 'Max 50MB • MP4, MOV, AVI • Max 30 seconds';
        submitBtn.textContent = 'Add Video Story';
        previewIcon.className = 'fas fa-video';
    } else if (type === 'music') {
        imageLabel.style.display = 'none';
        videoLabel.style.display = 'none';
        videoInfo.style.display = 'none';
        fileRequirements.textContent = 'Share your favorite song';
        submitBtn.textContent = 'Add Music Story';
        previewIcon.className = 'fab fa-spotify';
        // Open Spotify modal or search
        openSpotifyModal();
    }
}

function previewStoryMedia(input, type) {
    const previewContainer = document.getElementById('storyPreview');
    const previewImg = document.getElementById('storyPreviewImg');
    const previewVideo = document.getElementById('storyPreviewVideo');
    const previewIcon = document.getElementById('previewIcon');
    const videoInfo = document.getElementById('videoInfo');
    const videoDuration = document.getElementById('videoDuration');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        
        if (type === 'image') {
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                previewVideo.style.display = 'none';
                previewIcon.style.display = 'none';
            }
            reader.readAsDataURL(file);
        } else if (type === 'video') {
            // Validate video duration
            const video = document.createElement('video');
            video.preload = 'metadata';
            
            video.onloadedmetadata = function() {
                window.URL.revokeObjectURL(video.src);
                const duration = video.duration;
                
                // Check if video is too long (max 30 seconds for stories)
                if (duration > 30) {
                    alert('Video must be 30 seconds or shorter for stories');
                    input.value = '';
                    return;
                }
                
                videoDuration.textContent = `Duration: ${Math.round(duration)}s`;
                
                reader.onload = function(e) {
                    previewVideo.src = e.target.result;
                    previewVideo.style.display = 'block';
                    previewImg.style.display = 'none';
                    previewIcon.style.display = 'none';
                }
                reader.readAsDataURL(file);
            }
            
            video.src = URL.createObjectURL(file);
        }
    }
}

// Add validation before form submission
document.querySelector('.add-story-form').addEventListener('submit', function(e) {
    const storyType = document.getElementById('storyTypeInput').value;
    const fileInput = storyType === 'image' 
        ? document.querySelector('input[name="story_image"]')
        : document.querySelector('input[name="story_video"]');
    
    if ((storyType === 'image' || storyType === 'video') && !fileInput.files[0]) {
        e.preventDefault();
        alert(`Please select a ${storyType} file`);
        return false;
    }
});

// Function to capture video thumbnail
function captureVideoThumbnail(videoElement) {
    const canvas = videoElement.parentElement.querySelector('.video-thumbnail-canvas');
    const img = videoElement.parentElement.querySelector('.reel-thumbnail');
    const durationSpan = videoElement.parentElement.querySelector('.video-duration');
    
    // Set canvas dimensions
    canvas.width = 320;
    canvas.height = 480;
    
    const ctx = canvas.getContext('2d');
    
    // Capture first frame at 0.5 seconds
    videoElement.currentTime = 0.5;
    
    videoElement.addEventListener('seeked', function() {
        // Draw video frame on canvas
        ctx.drawImage(videoElement, 0, 0, canvas.width, canvas.height);
        
        // Convert canvas to data URL and set as thumbnail
        const thumbnailData = canvas.toDataURL('image/jpeg');
        img.src = thumbnailData;
        
        // Save thumbnail to localStorage for future use
        const videoSrc = videoElement.querySelector('source').src;
        localStorage.setItem(`thumbnail_${videoSrc}`, thumbnailData);
        
        // Set video duration
        if (durationSpan) {
            const duration = formatDuration(videoElement.duration);
            durationSpan.textContent = duration;
        }
    });
}

// Format seconds to MM:SS
function formatDuration(seconds) {
    if (!seconds || seconds === Infinity) return '0:00';
    
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = Math.floor(seconds % 60);
    return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
}

// Load thumbnail from localStorage if available
function loadThumbnailsFromCache() {
    const thumbnails = document.querySelectorAll('.reel-thumbnail');
    
    thumbnails.forEach(img => {
        const videoSrc = img.dataset.videoSrc;
        if (videoSrc) {
            const cachedThumbnail = localStorage.getItem(`thumbnail_${videoSrc}`);
            if (cachedThumbnail) {
                img.src = cachedThumbnail;
            }
        }
    });
}

// Initialize thumbnails when page loads
document.addEventListener('DOMContentLoaded', function() {
    loadThumbnailsFromCache();
    
    // Start loading videos for thumbnails
    const videoLoaders = document.querySelectorAll('.video-loader');
    videoLoaders.forEach(video => {
        video.load();
    });
    
    // Lazy load thumbnails for visible reels
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const video = entry.target.querySelector('.video-loader');
                if (video) {
                    video.load();
                    observer.unobserve(entry.target);
                }
            }
        });
    }, {
        rootMargin: '50px',
        threshold: 0.1
    });
    
    document.querySelectorAll('.reel-card').forEach(card => {
        observer.observe(card);
    });
});

// Update CSS for better thumbnail display
const thumbnailStyles = `
    .thumbnail-container {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 12px;
        overflow: hidden;
        background: #000;
    }
    
    .reel-thumbnail {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
        background: linear-gradient(45deg, #1a1a1a, #2a2a2a);
    }
    
    .reel-card:hover .reel-thumbnail {
        transform: scale(1.05);
    }
    
    .play-button-overlay {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 60px;
        height: 60px;
        background: rgba(255, 69, 0, 0.8);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        opacity: 0.9;
        transition: all 0.3s ease;
    }
    
    .reel-card:hover .play-button-overlay {
        background: rgba(255, 69, 0, 1);
        transform: translate(-50%, -50%) scale(1.1);
    }
    
    .video-duration {
        position: absolute;
        bottom: 10px;   
        right: 10px;
        background: rgba(0, 0, 0, 0.7);
        color: white;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .reel-user {
        position: absolute;
        bottom: 10px;
        left: 10px;
        color: #fff;
        font-size: 14px;
        font-weight: 500;
        background: rgba(0, 0, 0, 0.5);
        padding: 3px 10px;
        border-radius: 15px;
        backdrop-filter: blur(5px);
    }
`;

// Add styles to document
const styleSheet = document.createElement('style');
styleSheet.textContent = thumbnailStyles;
document.head.appendChild(styleSheet);


let currentStoryId = null;
let currentStoryData = null;
let selectedUser = null;

// Open story reply modal
function replyToStory() {
    // Get current story data (you need to pass this from your PHP)
    const storyElement = document.querySelector('.story-viewer.active');
    if (!storyElement) return;
    
    // Extract story data (update these based on your actual data structure)
    currentStoryId = storyElement.dataset.storyId;
    currentStoryData = {
        authorName: storyElement.dataset.authorName || 'Unknown',
        authorPic: storyElement.dataset.authorPic || 'default_profile.jpg',
        storyImage: storyElement.dataset.storyImage,
        postedTime: storyElement.dataset.postedTime || 'Just now'
    };
    
    // Update modal content
    document.getElementById('storyReplyAuthorPic').src = `../uploads/profile/${currentStoryData.authorPic}`;
    document.getElementById('storyReplyAuthorName').textContent = currentStoryData.authorName;
    document.getElementById('storyReplyTime').textContent = currentStoryData.postedTime;
    document.getElementById('storyReplyImage').src = `../uploads/stories/${currentStoryData.storyImage}`;
    
    // Show modal
    document.getElementById('storyReplyModal').style.display = 'flex';
    
    // Load users
    loadUsers();
}

// Close story reply modal
function closeStoryReply() {
    document.getElementById('storyReplyModal').style.display = 'none';
    clearSelectedUser();
    document.getElementById('storyReplyMessage').value = '';
    document.getElementById('replyCharCount').textContent = '0';
    document.querySelector('.btn-send-reply').disabled = true;
}


// Load users for selection
function loadUsers() {
    const usersGrid = document.getElementById('usersGrid');
    usersGrid.innerHTML = `
        <div class="loading-users">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading users...</p>
        </div>
    `;
    
    // AJAX request to get users - use simple version
    fetch('ajax/get_users_simple.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.users);
            } else {
                usersGrid.innerHTML = `
                    <div class="loading-users">
                        <i class="fas fa-exclamation-circle"></i>
                        <p>${data.message || 'Failed to load users'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading users:', error);
            usersGrid.innerHTML = `
                <div class="loading-users">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>Error loading users</p>
                </div>
            `;
        });
}
// Display users in grid
function displayUsers(users) {
    const usersGrid = document.getElementById('usersGrid');
    
    if (!users || users.length === 0) {
        usersGrid.innerHTML = `
            <div class="loading-users">
                <i class="fas fa-user-slash"></i>
                <p>No users found</p>
            </div>
        `;
        return;
    }
    
    usersGrid.innerHTML = '';
    
    users.forEach(user => {
        const userCard = document.createElement('div');
        userCard.className = 'user-card';
        userCard.dataset.userId = user.id;
        userCard.onclick = () => selectUser(user);
        
        userCard.innerHTML = `
            <img src="../uploads/profile/${user.profile_pic}" alt="${user.full_name}">
            <h5>${user.full_name}</h5>
            <p>@${user.username}</p>
        `;
        
        usersGrid.appendChild(userCard);
    });
}

// Search users with AJAX
function searchUsers() {
    const searchTerm = document.getElementById('userSearchInput').value.trim();
    const usersGrid = document.getElementById('usersGrid');
    
    usersGrid.innerHTML = `
        <div class="loading-users">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Searching users...</p>
        </div>
    `;
    
    // AJAX request with search term
    fetch(`ajax/get_users_search.php?search=${encodeURIComponent(searchTerm)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.users);
            } else {
                usersGrid.innerHTML = `
                    <div class="loading-users">
                        <i class="fas fa-exclamation-circle"></i>
                        <p>${data.message || 'Failed to search users'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error searching users:', error);
            usersGrid.innerHTML = `
                <div class="loading-users">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>Error searching users</p>
                </div>
            `;
        });
}
// Select a user
function selectUser(user) {
    selectedUser = user;
    
    // Update selected user preview
    document.getElementById('selectedUserPic').src = `../uploads/profile/${user.profile_pic}`;
    document.getElementById('selectedUserName').textContent = user.full_name;
    document.getElementById('selectedUserUsername').textContent = `@${user.username}`;
    document.getElementById('selectedUserPreview').style.display = 'flex';
    
    // Update user cards selection
    document.querySelectorAll('.user-card').forEach(card => {
        if (parseInt(card.dataset.userId) === user.id) {
            card.classList.add('selected');
        } else {
            card.classList.remove('selected');
        }
    });
    
    // Enable send button if message is not empty
    checkSendButton();
}

// Clear selected user
function clearSelectedUser() {
    selectedUser = null;
    document.getElementById('selectedUserPreview').style.display = 'none';
    document.querySelectorAll('.user-card').forEach(card => {
        card.classList.remove('selected');
    });
    checkSendButton();
}

// Check if send button should be enabled
function checkSendButton() {
    const message = document.getElementById('storyReplyMessage').value.trim();
    const sendButton = document.querySelector('.btn-send-reply');
    
    if (selectedUser && message.length > 0) {
        sendButton.disabled = false;
    } else {
        sendButton.disabled = true;
    }
}

// Character counter for reply message
document.getElementById('storyReplyMessage').addEventListener('input', function() {
    const charCount = this.value.length;
    const counter = document.getElementById('replyCharCount');
    counter.textContent = charCount;
    
    if (charCount > 180) {
        counter.classList.add('warning');
        counter.classList.remove('error');
    } else if (charCount > 200) {
        counter.classList.add('error');
        counter.classList.remove('warning');
    } else {
        counter.classList.remove('warning', 'error');
    }
    
    checkSendButton();
});

// Send story reply
function sendStoryReply() {
    if (!selectedUser || !currentStoryId) return;
    
    const message = document.getElementById('storyReplyMessage').value.trim();
    if (!message) return;
    
    const sendButton = document.querySelector('.btn-send-reply');
    const originalText = sendButton.innerHTML;
    sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    sendButton.disabled = true;
    
    // Create the message that will be sent
    const fullMessage = `Replying to ${currentStoryData.authorName}'s story: ${message}`;
    
    // Redirect to messages page with the user
    window.location.href = `../messages.php?user_id=${selectedUser.id}&message=${encodeURIComponent(fullMessage)}`;
    
    // Alternative: Send via AJAX first, then redirect
    /*
    fetch('../ajax/send_story_reply.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            story_id: currentStoryId,
            user_id: selectedUser.id,
            message: message
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Redirect to messages
            window.location.href = `../messages.php?user_id=${selectedUser.id}`;
        } else {
            alert('Failed to send reply: ' + data.message);
            sendButton.innerHTML = originalText;
            sendButton.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Network error occurred');
        sendButton.innerHTML = originalText;
        sendButton.disabled = false;
    });
    */
}

// View story views
function viewStoryViews() {
    // Get current story ID
    const storyElement = document.querySelector('.story-viewer.active');
    if (!storyElement) return;
    
    const storyId = storyElement.dataset.storyId;
    
    // Load story views
    fetch(`/ajax/get_story_views.php?story_id=${storyId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayStoryViews(data.views);
                document.getElementById('storyViewsModal').style.display = 'flex';
            } else {
                alert('Failed to load story views');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading story views');
        });
}

// Display story views
function displayStoryViews(views) {
    const viewsList = document.getElementById('storyViewsList');
    
    if (!views || views.length === 0) {
        viewsList.innerHTML = `
            <div style="text-align: center; padding: 40px; color: var(--dark-gray);">
                <i class="fas fa-eye-slash" style="font-size: 40px; margin-bottom: 10px;"></i>
                <p>No views yet</p>
            </div>
        `;
        return;
    }
    
    viewsList.innerHTML = '';
    
    views.forEach(view => {
        const viewerItem = document.createElement('div');
        viewerItem.className = 'viewer-item';
        
        viewerItem.innerHTML = `
            <div class="viewer-info">
                <img src="../uploads/profile/${view.profile_pic}" alt="${view.full_name}">
                <div>
                    <h5>${view.full_name}</h5>
                    <p>@${view.username}</p>
                </div>
            </div>
            <div class="viewer-time">${view.time_ago}</div>
        `;
        
        viewsList.appendChild(viewerItem);
    });
}

// Close story views modal
function closeStoryViews() {
    document.getElementById('storyViewsModal').style.display = 'none';
}

// Close modals on ESC key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeStoryReply();
        closeStoryViews();
    }
});

// Close modals on outside click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(event) {
        if (event.target === this) {
            closeStoryReply();
            closeStoryViews();
        }
    });
});


function refreshPost(postId) {
    const postElement = document.getElementById(`post-${postId}`);
    if (postElement) {
        // Reload post data
        fetch(`ajax/get_post.php?id=${postId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update post with co-authored UI
                    updatePostUI(postElement, data.post);
                }
            });
    }
};

// Update post UI for collaboration
    function updatePostUI(postElement, post) {
        if (post.is_collaboration && post.collaborators && post.collaborators.length > 0) {
            // Add co-authored badge
            const header = postElement.querySelector('.post-header');
            const badge = document.createElement('span');
            badge.className = 'co-authored-badge';
            badge.innerHTML = '<i class="fas fa-user-friends"></i> Co-authored';
            header.appendChild(badge);
            
            // Update author display
            const authorInfo = postElement.querySelector('.post-author-info');
            if (authorInfo) {
                const coAuthors = document.createElement('div');
                coAuthors.className = 'co-authors';
                
                // Add all collaborators
                const allAuthors = [post.author, ...post.collaborators];
                const authorNames = allAuthors.map(a => a.full_name).join(' & ');
                
                const authorText = document.createElement('div');
                authorText.className = 'post-author-name';
                authorText.innerHTML = `${authorNames} ${post.author.is_verified ? '<i class="fas fa-check-circle verified-badge"></i>' : ''}`;
                
                // Add avatars
                const avatars = document.createElement('div');
                avatars.className = 'co-author-avatars';
                allAuthors.forEach(author => {
                    const avatar = document.createElement('img');
                    avatar.className = 'co-author-avatar';
                    avatar.src = `uploads/profile/${author.profile_pic}`;
                    avatar.alt = author.full_name;
                    avatar.onerror = "this.src='https://via.placeholder.com/25x25?text=User'";
                    avatars.appendChild(avatar);
                });
                
                coAuthors.appendChild(authorText);
                coAuthors.appendChild(avatars);
                
                // Replace old author info
                const oldAuthor = authorInfo.querySelector('.post-author-name');
                if (oldAuthor) {
                    authorInfo.insertBefore(coAuthors, oldAuthor);
                    oldAuthor.remove();
                }
            }
        }
    };


// Create Post Element Function
function createPostElement(post) {
    const div = document.createElement('div');
    div.className = 'post-card';
    div.id = `post-${post.id}`;
    
    let mediaHTML = '';
    if (post.media_type === 'image' && post.image) {
        const images = Array.isArray(post.image) ? post.image : [post.image];
        if (images.length > 0) {
            mediaHTML = `<img src="uploads/posts/${images[0]}" class="post-image" alt="Post Image">`;
        }
    } else if (post.media_type === 'video' && post.video) {
        const videos = Array.isArray(post.video) ? post.video : [post.video];
        if (videos.length > 0) {
            const poster = post.thumbnail ? `uploads/posts/${post.thumbnail}` : 'assets/video-placeholder.png';
            mediaHTML = `
                <div class="video-container">
                    <video controls class="post-video" poster="${poster}">
                        <source src="uploads/posts/${videos[0]}" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </div>
            `;
        }
    }
    
    div.innerHTML = `
        <div class="post-header">
            <div class="post-author-pic">
                <img src="uploads/profile/${post.profile_pic}" alt="${post.full_name}">
            </div>
            <div class="post-author-info">
                <div class="post-author-name">
                    ${post.full_name}
                    ${post.is_verified ? '<i class="fas fa-check-circle verified-badge"></i>' : ''}
                </div>
                <div class="post-time">${post.time_ago}</div>
            </div>
        </div>
        
        <div class="post-content">
            <p class="post-text">${post.content}</p>
            ${mediaHTML}
        </div>
        
        <div class="post-stats">
            <span>${post.like_count} likes</span>
            <span>${post.comment_count} comments</span>
            <span>${post.view_count} views</span>
        </div>
        
        <div class="post-actions-bar">
            <button class="post-action-btn" onclick="likePost(${post.id}, this)">
                <i class="fas fa-thumbs-up"></i>
                <span>Like</span>
            </button>
            <button class="post-action-btn" onclick="focusComment(${post.id})">
                <i class="fas fa-comment"></i>
                <span>Comment</span>
            </button>
            <button class="post-action-btn" onclick="sharePost(${post.id})">
                <i class="fas fa-share"></i>
                <span>Share</span>
            </button>
        </div>
    `;
    
    return div;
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
}

// Reset collaboration section when closing modal


function resetCreateForm() {
    document.getElementById('postContentInput').value = '';
    document.getElementById('charCount').textContent = '0';
    document.getElementById('mediaPreviewArea').innerHTML = '';
    document.getElementById('mediaPreviewArea').style.display = 'none';
    
    // Reset media upload input
    const mediaInput = document.getElementById('mediaUploadInput');
    if (mediaInput) {
        mediaInput.value = '';
    }
    
    uploadedMedia = [];
    selectedFeeling = null;
    selectedLocation = null;
    taggedPeople = [];
    selectedPrivacy = 'public';
    
    // Reset privacy button
    selectPrivacy('public');

    selectedCollaborators = [];
    collaborationExpanded = false;
    
    const section = document.getElementById('collaborationSection');
    const body = document.getElementById('collaborationBody');
    const toggleBtn = document.querySelector('.toggle-collaboration');
    
    section.classList.remove('expanded');
    body.style.display = 'none';
    toggleBtn.classList.remove('rotated');
    document.getElementById('selectedCollaborators').innerHTML = '';
    document.getElementById('collaboratorsList').innerHTML = '';
}

// Close modals on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeCreatePostModal();
    }
});


// Close modals on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeCreatePostModal();
    }
});

// Update the form submission in your JavaScript
document.getElementById('createPostForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const content = document.getElementById('postContentInput').value.trim();
    const privacy = document.getElementById('postPrivacy').value;
    const feeling = document.getElementById('postFeeling').value;
    const location = document.getElementById('postLocation').value;
    const collaborators = document.getElementById('postCollaborators').value;
    const taggedUsers = document.getElementById('postTaggedUsers').value;
    
    if (!content && uploadedFiles.length === 0) {
        alert('Please add some content or media to your post');
        return;
    }
    
    // Disable submit button
    const submitBtn = document.getElementById('postSubmitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting...';
    
    try {
        // Create FormData
        const formData = new FormData();
        formData.append('content', content);
        formData.append('privacy', privacy);
        formData.append('feeling', feeling);
        formData.append('location', location);
        formData.append('collaborators', collaborators);
        formData.append('tagged_users', taggedUsers);
        
        // Append uploaded files
        uploadedFiles.forEach((file, index) => {
            formData.append('media[]', file);
        });
        
        // Send request
        const response = await fetch('ajax/create_post_with_media.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin' // Include session cookies
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Close modal
            closeCreatePostModal();
            
            // Show success message
            alert('Post created successfully!');
            
            // If we have a post object, add it to feed
            if (result.post && typeof window.addPostToFeed === 'function') {
                window.addPostToFeed(result.post);
            } else {
                // Reload page to see new post
                window.location.reload();
            }
        } else {
            alert('Error: ' + (result.message || 'Failed to create post'));
        }
        
    } catch (error) {
        console.error('Error:', error);
        alert('Network error occurred. Please try again.');
    } finally {
        // Re-enable button
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Post';
    }
});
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

function viewNotification(notificationId, type, referenceId) {
    // Mark as read
    fetch('ajax/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `notification_id=${notificationId}`
    });
    
    // Handle based on notification type
    switch(type) {
        case 'like':
        case 'comment':
            if (referenceId) {
                // Scroll to post
                const postElement = document.getElementById(`post-${referenceId}`);
                if (postElement) {
                    postElement.scrollIntoView({ behavior: 'smooth' });
                    // Highlight post
                    postElement.style.boxShadow = '0 0 0 3px var(--primary)';
                    setTimeout(() => {
                        postElement.style.boxShadow = '';
                    }, 2000);
                }
            }
            break;
        case 'follow':
            if (referenceId) {
                window.location.href = `profile.php?id=${referenceId}`;
            }
            break;
    }
    
    // Close notifications
    document.getElementById('notificationsOverlay').style.display = 'none';
};
// Collaboration Variables
let selectedCollaborators = [];
let collaborationExpanded = false;

// Toggle collaboration section
function toggleCollaborationSection() {
    const section = document.getElementById('collaborationSection');
    const body = document.getElementById('collaborationBody');
    const toggleBtn = document.querySelector('.toggle-collaboration');
    
    collaborationExpanded = !collaborationExpanded;
    
    if (collaborationExpanded) {
        section.classList.add('expanded');
        body.style.display = 'block';
        toggleBtn.classList.add('rotated');
        loadCollaboratorsList();
    } else {
        section.classList.remove('expanded');
        body.style.display = 'none';
        toggleBtn.classList.remove('rotated');
    }
};

// Load collaborators list (friends)
async function loadCollaboratorsList() {
    const list = document.getElementById('collaboratorsList');
    list.innerHTML = '<div class="loading">Loading friends...</div>';
    
    try {
        const response = await fetch('ajax/get_friends.php');
        const data = await response.json();
        
        if (data.success) {
            list.innerHTML = '';
            
            if (data.friends.length === 0) {
                list.innerHTML = `
                    <div class="no-collaborators">
                        <i class="fas fa-user-friends"></i>
                        <p>You need to follow people to collaborate</p>
                    </div>
                `;
                return;
            }
            
            data.friends.forEach(friend => {
                const isSelected = selectedCollaborators.some(c => c.id === friend.id);
                const item = document.createElement('div');
                item.className = `collaborator-item ${isSelected ? 'selected' : ''}`;
                item.onclick = () => toggleCollaboratorSelection(friend);
                item.innerHTML = `
                    <img src="uploads/profile/${friend.profile_pic}" 
                         alt="${friend.full_name}"
                         onerror="this.src='https://via.placeholder.com/40x40?text=User'">
                    <div class="collaborator-info">
                        <div class="collaborator-name">${friend.full_name}</div>
                        <div class="collaborator-username">@${friend.username}</div>
                    </div>
                    <div class="collaborator-checkbox">
                        <i class="fas fa-check"></i>
                    </div>
                `;
                list.appendChild(item);
            });
            
            updateSelectedCollaboratorsDisplay();
        }
    } catch (error) {
        list.innerHTML = '<div class="error">Failed to load friends</div>';
    }
};
// Search collaborators
async function searchCollaborators(query) {
    const list = document.getElementById('collaboratorsList');
    
    if (!query.trim()) {
        loadCollaboratorsList();
        return;
    }
    
    try {
        const response = await fetch(`search.php?q=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success) {
            list.innerHTML = '';
            
            data.users.forEach(user => {
                const isSelected = selectedCollaborators.some(c => c.id === user.id);
                const item = document.createElement('div');
                item.className = `collaborator-item ${isSelected ? 'selected' : ''}`;
                item.onclick = () => toggleCollaboratorSelection(user);
                item.innerHTML = `
                    <img src="uploads/profile/${user.profile_pic}" 
                         alt="${user.full_name}"
                         onerror="this.src='https://via.placeholder.com/40x40?text=User'">
                    <div class="collaborator-info">
                        <div class="collaborator-name">${user.full_name}</div>
                        <div class="collaborator-username">@${user.username}</div>
                    </div>
                    <div class="collaborator-checkbox">
                        <i class="fas fa-check"></i>
                    </div>
                `;
                list.appendChild(item);
            });
        }
    } catch (error) {
        console.error('Search error:', error);
    }
};

// Toggle collaborator selection
function toggleCollaboratorSelection(user) {
    const index = selectedCollaborators.findIndex(c => c.id === user.id);
    
    if (index === -1) {
        // Add collaborator
        selectedCollaborators.push(user);
    } else {
        // Remove collaborator
        selectedCollaborators.splice(index, 1);
    }
    
    // Update UI
    updateCollaboratorItem(user.id);
    updateSelectedCollaboratorsDisplay();
};

// Update collaborator item visual state
function updateCollaboratorItem(userId) {
    const items = document.querySelectorAll('.collaborator-item');
    items.forEach(item => {
        // Find user id from image src or data attribute
        const img = item.querySelector('img');
        const altText = img.alt;
        const userName = altText.split(' ')[0]; // Simple extraction
        
        // Check if this user is selected
        const isSelected = selectedCollaborators.some(c => 
            c.full_name.includes(userName) || c.id === userId
        );
        
        if (isSelected) {
            item.classList.add('selected');
        } else {
            item.classList.remove('selected');
        }
    });
};

// Update selected collaborators display
function updateSelectedCollaboratorsDisplay() {
    const container = document.getElementById('selectedCollaborators');
    
    if (selectedCollaborators.length === 0) {
        container.innerHTML = '<div style="color: #999; font-size: 13px; padding: 10px;">No collaborators selected</div>';
        return;
    }
    
    container.innerHTML = selectedCollaborators.map(collaborator => `
        <div class="collaborator-tag" data-user-id="${collaborator.id}">
            <img src="uploads/profile/${collaborator.profile_pic}" 
                 alt="${collaborator.full_name}"
                 onerror="this.src='https://via.placeholder.com/24x24?text=User'">
            <span>${collaborator.full_name}</span>
            <button class="remove-collaborator" onclick="removeCollaborator(${collaborator.id})">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `).join('');
};

// Remove collaborator
function removeCollaborator(userId) {
    selectedCollaborators = selectedCollaborators.filter(c => c.id !== userId);
    updateCollaboratorItem(userId);
    updateSelectedCollaboratorsDisplay();
}

// Update submitPost function to handle collaboration
async function submitPost() {
    const content = document.getElementById('postContentInput').value.trim();
    
    if (!content && uploadedMedia.length === 0) {
        showToast('Please add some content or media to your post', 'warning');
        return;
    }
    
    const postButton = document.querySelector('.post-submit-btn');
    const originalHTML = postButton.innerHTML;
    
    postButton.innerHTML = '<div class="loading-spinner"></div> Posting...';
    postButton.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('content', content);
        formData.append('privacy', selectedPrivacy);
        
        // Add collaborators if any
        if (selectedCollaborators.length > 0) {
            formData.append('collaborators', JSON.stringify(selectedCollaborators.map(c => c.id)));
        }
        
        // Add media files
        uploadedMedia.forEach(file => {
            formData.append('media[]', file);
        });
        
        // Add feeling if selected
        if (selectedFeeling) {
            formData.append('feeling', JSON.stringify(selectedFeeling));
        }
        
        // Add location if selected
        if (selectedLocation) {
            formData.append('location', selectedLocation);
        }
        
        const response = await fetch('ajax/create_post_with_media.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Post created successfully!', 'success');
            
            if (selectedCollaborators.length > 0) {
                showToast(`Collaboration requests sent to ${selectedCollaborators.length} user(s)`, 'info');
            }
            
            closeCreatePostModal();
            
            // Add post to feed
            if (typeof addPostToFeed === 'function') {
                addPostToFeed(data.post);
            }
        } else {
            showToast(data.message || 'Failed to create post', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    } finally {
        postButton.innerHTML = originalHTML;
        postButton.disabled = false;
    }
};

// Show collaboration invitation
function showCollaborationInvitation(notification) {
    const overlay = createCollaborationOverlay(notification);
    document.body.appendChild(overlay);
    overlay.classList.add('show');
    
    // Prevent body scrolling
    document.body.style.overflow = 'hidden';
};

// Create collaboration overlay
function createCollaborationOverlay(notification) {
    const overlay = document.createElement('div');
    overlay.className = 'collaboration-overlay';
    
    // Parse notification data
    const data = JSON.parse(notification.data || '{}');
    const postId = notification.reference_id;
    const inviterId = data.inviter_id;
    const inviterName = data.inviter_name || 'Someone';
    const postContent = data.post_content || '';
    
    overlay.innerHTML = `
        <div class="collaboration-popup">
            <div class="popup-header">
                <h3><i class="fas fa-user-plus"></i> Collaboration Invitation</h3>
            </div>
            <div class="popup-body">
                <img src="ajax/get_user_avatar.php?id=${inviterId}" 
                     class="collaborator-avatar"
                     alt="${inviterName}"
                     onerror="this.src='https://via.placeholder.com/80x80?text=User'">
                <h4>${inviterName} wants to collaborate with you!</h4>
                <p>You've been invited to collaborate on this post. Accepting will make you a co-author.</p>
                
                ${postContent ? `
                <div class="post-preview">
                    <p>"${postContent.substring(0, 150)}${postContent.length > 150 ? '...' : ''}"</p>
                </div>
                ` : ''}
                
                <div class="popup-actions">
                    <button class="popup-btn decline-btn" onclick="handleCollaborationResponse(${notification.id}, ${postId}, 'rejected')">
                        <i class="fas fa-times"></i> Decline
                    </button>
                    <button class="popup-btn accept-btn" onclick="handleCollaborationResponse(${notification.id}, ${postId}, 'accepted')">
                        <i class="fas fa-check"></i> Accept
                    </button>
                </div>
            </div>
        </div>
    `;
    
    // Close on overlay click
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
            closeCollaborationOverlay(overlay);
        }
    });
    
    // Close on ESC key
    const closeOnEsc = (e) => {
        if (e.key === 'Escape') {
            closeCollaborationOverlay(overlay);
        }
    };
    document.addEventListener('keydown', closeOnEsc);
    
    // Store reference for cleanup
    overlay._closeOnEsc = closeOnEsc;
    
    return overlay;
};

// Close collaboration overlay
function closeCollaborationOverlay(overlay) {
    overlay.classList.remove('show');
    setTimeout(() => {
        if (overlay.parentNode) {
            overlay.parentNode.removeChild(overlay);
        }
        document.body.style.overflow = 'auto';
        document.removeEventListener('keydown', overlay._closeOnEsc);
    }, 300);
};

// Handle collaboration response
async function handleCollaborationResponse(notificationId, postId, response) {
    try {
        const result = await fetch('ajax/handle_collaboration.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                notification_id: notificationId,
                post_id: postId,
                response: response
            })
        });
        
        const data = await result.json();
        
        if (data.success) {
            if (response === 'accepted') {
                showToast('Collaboration accepted! The post is now shared on your profile.', 'success');
                // Refresh the post if it's visible
                refreshPost(postId);
            } else {
                showToast('Collaboration declined.', 'info');
            }
            
            // Close overlay
            const overlay = document.querySelector('.collaboration-overlay.show');
            if (overlay) {
                closeCollaborationOverlay(overlay);
            }
            
            // Mark notification as read
            markNotificationAsRead(notificationId);
        } else {
            showToast(data.message || 'Failed to process request', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    }
};

// Refresh post after collaboration acceptance
function refreshPost(postId) {
    const postElement = document.getElementById(`post-${postId}`);
    if (postElement) {
        // Reload post data
        fetch(`ajax/get_post.php?id=${postId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update post with co-authored UI
                    updatePostUI(postElement, data.post);
                }
            });
    }
};

// Update post UI for collaboration
    function updatePostUI(postElement, post) {
        if (post.is_collaboration && post.collaborators && post.collaborators.length > 0) {
            // Add co-authored badge
            const header = postElement.querySelector('.post-header');
            const badge = document.createElement('span');
            badge.className = 'co-authored-badge';
            badge.innerHTML = '<i class="fas fa-user-friends"></i> Co-authored';
            header.appendChild(badge);
            
            // Update author display
            const authorInfo = postElement.querySelector('.post-author-info');
            if (authorInfo) {
                const coAuthors = document.createElement('div');
                coAuthors.className = 'co-authors';
                
                // Add all collaborators
                const allAuthors = [post.author, ...post.collaborators];
                const authorNames = allAuthors.map(a => a.full_name).join(' & ');
                
                const authorText = document.createElement('div');
                authorText.className = 'post-author-name';
                authorText.innerHTML = `${authorNames} ${post.author.is_verified ? '<i class="fas fa-check-circle verified-badge"></i>' : ''}`;
                
                // Add avatars
                const avatars = document.createElement('div');
                avatars.className = 'co-author-avatars';
                allAuthors.forEach(author => {
                    const avatar = document.createElement('img');
                    avatar.className = 'co-author-avatar';
                    avatar.src = `uploads/profile/${author.profile_pic}`;
                    avatar.alt = author.full_name;
                    avatar.onerror = "this.src='https://via.placeholder.com/25x25?text=User'";
                    avatars.appendChild(avatar);
                });
                
                coAuthors.appendChild(authorText);
                coAuthors.appendChild(avatars);
                
                // Replace old author info
                const oldAuthor = authorInfo.querySelector('.post-author-name');
                if (oldAuthor) {
                    authorInfo.insertBefore(coAuthors, oldAuthor);
                    oldAuthor.remove();
                }
            }
        }
    };


function toggleNotifications() {
    const overlay = document.getElementById('notificationsOverlay');
    if (overlay.style.display === 'block') {
        overlay.style.display = 'none';
    } else {
        overlay.style.display = 'block';
        loadNotifications();
    }
}; 





// Show search suggestions
function showSearchSuggestions() {
    const suggestions = document.getElementById('searchSuggestions');
    suggestions.classList.add('show');
    fetch('search.php')
    // Close when clicking outside
    document.addEventListener('click', function closeSuggestions(e) {
        if (!e.target.closest('.search-container')) {
            suggestions.classList.remove('show');
            document.removeEventListener('click', closeSuggestions);
        }
    });
}



function likePost(postId, buttonElement) {
    // Show loading state
    const originalHTML = buttonElement.innerHTML;
    buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Loading...</span>';
    buttonElement.disabled = true;
    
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
            const likeCountSpan = document.querySelector(`#post-${postId} .post-stats span:first-child`);
            const likeButton = buttonElement || document.querySelector(`#post-${postId} .post-action-btn`);
            
            if (data.liked) {
                likeButton.classList.add('liked');
                likeButton.innerHTML = '<i class="fas fa-thumbs-up"></i><span>Liked</span>';
                likeCountSpan.textContent = data.like_count + ' likes';
                
                // Show success toast
                showToast('Post liked!', 'success');
            } else {
                likeButton.classList.remove('liked');
                likeButton.innerHTML = '<i class="fas fa-thumbs-up"></i><span>Like</span>';
                likeCountSpan.textContent = data.like_count + ' likes';
                
                // Show info toast
                showToast('Post unliked', 'info');
            }
        } else {
            showToast(data.message || 'Failed to like post', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    })
    .finally(() => {
        // Reset button state
        if (buttonElement) {
            buttonElement.disabled = false;
        }
    });
}


// post upload



// Reset create form

// Close modal when clicking overlay
document.getElementById('createModalOverlay').addEventListener('click', function(e) {
    if (e.target === this) {
        closeCreatePostModal();
    }
});



        // Video Play Function
function playVideo(overlay) {
    const video = overlay.parentElement.querySelector('video');
    const icon = overlay.querySelector('i');
    
    if (video.paused) {
        video.play();
        overlay.style.display = 'none';
        icon.className = 'fas fa-play';
    } else {
        video.pause();
        overlay.style.display = 'flex';
        icon.className = 'fas fa-pause';
    }
}

// Image Modal
function openImageModal(src) {
    const modal = document.createElement('div');
    modal.className = 'media-modal';
    modal.innerHTML = `
        <div class="media-modal-content">
            <img src="${src}" class="media-modal-img" alt="Full size image">
            <button class="media-modal-close" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
            <button class="media-modal-download" onclick="downloadMedia('${src}')">
                <i class="fas fa-download"></i> Download
            </button>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close on ESC key
    const closeOnEsc = (e) => {
        if (e.key === 'Escape') {
            modal.remove();
            document.removeEventListener('keydown', closeOnEsc);
        }
    };
    document.addEventListener('keydown', closeOnEsc);
    
    // Close on click outside
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.remove();
            document.removeEventListener('keydown', closeOnEsc);
        }
    });
}

// Video Modal
function openVideoModal(src) {
    const modal = document.createElement('div');
    modal.className = 'media-modal';
    modal.innerHTML = `
        <div class="media-modal-content">
            <video controls class="media-modal-video" autoplay>
                <source src="${src}" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <button class="media-modal-close" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
            <button class="media-modal-download" onclick="downloadMedia('${src}')">
                <i class="fas fa-download"></i> Download
            </button>
        </div>
    `;
    document.body.appendChild(modal);
    
    const video = modal.querySelector('video');
    video.addEventListener('ended', () => {
        modal.remove();
    });
    
    // Close on ESC key
    const closeOnEsc = (e) => {
        if (e.key === 'Escape') {
            modal.remove();
            document.removeEventListener('keydown', closeOnEsc);
        }
    };
    document.addEventListener('keydown', closeOnEsc);
    
    // Close on click outside
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.remove();
            document.removeEventListener('keydown', closeOnEsc);
        }
    });
}

// Download Media
function downloadMedia(url) {
    const link = document.createElement('a');
    link.href = url;
    link.download = url.split('/').pop();
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Get video duration (optional enhancement)
function getVideoDuration(videoElement) {
    return new Promise((resolve) => {
        videoElement.addEventListener('loadedmetadata', () => {
            const duration = videoElement.duration;
            resolve(formatDuration(duration));
        });
    });
}

function formatDuration(seconds) {
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = Math.floor(seconds % 60);
    return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
}

// Initialize video durations
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.post-video').forEach(async (video) => {
        const duration = await getVideoDuration(video);
        const overlay = video.parentElement.querySelector('.video-overlay');
        if (overlay) {
            const durationBadge = document.createElement('div');
            durationBadge.className = 'video-duration';
            durationBadge.textContent = duration;
            overlay.appendChild(durationBadge);
        }
    });
});

// Show file upload progress (enhanced version)
function uploadWithProgress(formData, url, onProgress, onComplete) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                onProgress(percentComplete);
            }
        });
        
        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    onComplete(response);
                    resolve(response);
                } catch (e) {
                    reject(new Error('Invalid JSON response'));
                }
            } else {
                reject(new Error(`Upload failed: ${xhr.status}`));
            }
        });
        
        xhr.addEventListener('error', () => {
            reject(new Error('Network error'));
        });
        
        xhr.open('POST', url);
        xhr.send(formData);
    });
}

// Enhanced file upload for sidebar
function uploadPostWithProgress(content, mediaFile) {
    const formData = new FormData();
    formData.append('content', content);
    
    if (mediaFile) {
        formData.append('media', mediaFile);
    }
    
    // Show progress bar
    const progressBar = document.createElement('div');
    progressBar.className = 'upload-progress';
    progressBar.innerHTML = '<div class="upload-progress-bar"></div>';
    document.querySelector('.form-actions').prepend(progressBar);
    progressBar.style.display = 'block';
    
    const progressBarInner = progressBar.querySelector('.upload-progress-bar');
    
    return uploadWithProgress(
        formData,
        'ajax/create_post_with_media.php',
        (progress) => {
            progressBarInner.style.width = progress + '%';
        },
        (response) => {
            progressBar.style.display = 'none';
            return response;
        }
    );
}

// Variables
let selectedPrivacy = 'public';
let uploadedMedia = [];
let selectedFeeling = null;
let selectedLocation = null;
let taggedPeople = [];

// Open create post modal
function openCreatePostModal() {
    const overlay = document.getElementById('createModalOverlay');
    overlay.classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Initialize character counter
    document.getElementById('postContentInput').addEventListener('input', updateCharCounter);
}

// Close create post modal
function closeCreatePostModal() {
    const overlay = document.getElementById('createModalOverlay');
    overlay.classList.remove('show');
    document.body.style.overflow = 'auto';
    
    // Close all pickers
    closeAllPickers();
    
    // Reset form
    resetCreateForm();
}

// Update character counter
function updateCharCounter() {
    const textarea = document.getElementById('postContentInput');
    const count = textarea.value.length;
    document.getElementById('charCount').textContent = count;
}

// Toggle privacy options
function togglePrivacyOptions() {
    const options = document.getElementById('privacyOptions');
    options.classList.toggle('show');
    
    // Close when clicking outside
    document.addEventListener('click', function closeOptions(e) {
        if (!e.target.closest('.modal-privacy-selector')) {
            options.classList.remove('show');
            document.removeEventListener('click', closeOptions);
        }
    });
}

// Select privacy
function selectPrivacy(privacy) {
    selectedPrivacy = privacy;
    const privacyBtn = document.querySelector('.privacy-btn');
    const options = document.getElementById('privacyOptions');
    
    let icon = 'fa-globe-americas';
    let text = 'Public';
    
    switch(privacy) {
        case 'friends':
            icon = 'fa-user-friends';
            text = 'Friends';
            break;
        case 'only_me':
            icon = 'fa-lock';
            text = 'Only me';
            break;
    }
    
    privacyBtn.innerHTML = `
        <i class="fas ${icon}"></i>
        <span>${text}</span>
        <i class="fas fa-chevron-down"></i>
    `;
    
    options.classList.remove('show');
}

// Handle media upload
function handleMediaUpload(event) {
    const files = Array.from(event.target.files);
    
    files.forEach(file => {
        if (!validateMediaFile(file)) {
            return;
        }
        
        uploadedMedia.push(file);
        previewMediaFile(file);
    });
    
    event.target.value = '';
}

// Validate media file
function validateMediaFile(file) {
    const validImageTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    const validVideoTypes = ['video/mp4', 'video/mpeg', 'video/ogg', 'video/webm'];
    const maxSize = file.type.includes('video') ? 50 * 1024 * 1024 : 10 * 1024 * 1024; // 50MB for video, 10MB for images
    
    if (!validImageTypes.includes(file.type) && !validVideoTypes.includes(file.type)) {
        showToast('Invalid file type. Please upload images or videos only.', 'error');
        return false;
    }
    
    if (file.size > maxSize) {
        const maxMB = maxSize / (1024 * 1024);
        showToast(`File size too large. Maximum size is ${maxMB}MB.`, 'error');
        return false;
    }
    
    return true;
}

// Preview media file
function previewMediaFile(file) {
    const reader = new FileReader();
    const previewArea = document.getElementById('mediaPreviewArea');
    
    reader.onload = function(e) {
        const previewItem = document.createElement('div');
        previewItem.className = 'media-preview-item';
        
        if (file.type.includes('image')) {
            previewItem.innerHTML = `
                <img src="${e.target.result}" alt="Preview">
                <button class="remove-media-btn" onclick="removeMediaFile(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
        } else if (file.type.includes('video')) {
            previewItem.innerHTML = `
                <video controls>
                    <source src="${e.target.result}" type="${file.type}">
                </video>
                <button class="remove-media-btn" onclick="removeMediaFile(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
        }
        
        previewArea.appendChild(previewItem);
        previewArea.style.display = 'grid';
    };
    
    reader.readAsDataURL(file);
}

// Remove media file
function removeMediaFile(button) {
    const previewItem = button.closest('.media-preview-item');
    const index = Array.from(document.querySelectorAll('.media-preview-item')).indexOf(previewItem);
    
    uploadedMedia.splice(index, 1);
    previewItem.remove();
    
    if (uploadedMedia.length === 0) {
        document.getElementById('mediaPreviewArea').style.display = 'none';
    }
}

// Feeling picker
function openFeelingPicker() {
    const picker = document.getElementById('feelingPicker');
    picker.classList.add('show');
    loadFeelings('all');
}

function closeFeelingPicker() {
    document.getElementById('feelingPicker').classList.remove('show');
}

function loadFeelings(category) {
    const grid = document.getElementById('feelingsGrid');
    grid.innerHTML = '';
    
    // Update active category
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.category === category) {
            btn.classList.add('active');
        }
    });
    
    // Feelings data
    const feelings = getFeelingsByCategory(category);
    
    feelings.forEach(feeling => {
        const item = document.createElement('div');
        item.className = 'feeling-item';
        item.onclick = () => selectFeeling(feeling);
        item.innerHTML = `
            <div class="feeling-emoji">${feeling.emoji}</div>
        `;
        grid.appendChild(item);
    });
}

function getFeelingsByCategory(category) {
    const allFeelings = [
        { emoji: '😊', text: 'Happy', category: 'happy' },
        { emoji: '😂', text: 'Laughing', category: 'happy' },
        { emoji: '😍', text: 'Loving', category: 'love' },
        { emoji: '🥰', text: 'In Love', category: 'love' },
        { emoji: '😢', text: 'Sad', category: 'sad' },
        { emoji: '😭', text: 'Crying', category: 'sad' },
        { emoji: '🤣', text: 'ROFL', category: 'funny' },
        { emoji: '😎', text: 'Cool', category: 'happy' },
        { emoji: '🤔', text: 'Thinking', category: 'sad' },
        { emoji: '🥳', text: 'Celebrating', category: 'happy' }
    ];
    
    if (category === 'all') return allFeelings;
    return allFeelings.filter(f => f.category === category);
}

function selectFeeling(feeling) {
    selectedFeeling = feeling;
    const textarea = document.getElementById('postContentInput');
    textarea.value += ` is feeling ${feeling.emoji} ${feeling.text}`;
    closeFeelingPicker();
    updateCharCounter();
}

// Category button handlers
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            loadFeelings(this.dataset.category);
        });
    });
});

// Location picker
function openLocationPicker() {
    document.getElementById('locationPicker').classList.add('show');
}

function closeLocationPicker() {
    document.getElementById('locationPicker').classList.remove('show');
}

function searchLocations(query) {
    // In real app, you would fetch from API
    console.log('Searching for:', query);
}

function selectLocation(location) {
    selectedLocation = location;
    const textarea = document.getElementById('postContentInput');
    textarea.value += ` at ${location}`;
    closeLocationPicker();
    updateCharCounter();
}

// Tag picker
function openTagPicker() {
    showToast('Tag people feature coming soon!', 'info');
}

function openMoreOptions() {
    showToast('More options coming soon!', 'info');
}

// Close all pickers
function closeAllPickers() {
    document.querySelectorAll('.picker-modal.show').forEach(picker => {
        picker.classList.remove('show');
    });
}
// Quick menu toggle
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


// Close notifications when clicking outside
document.addEventListener('click', function(event) {
    const overlay = document.getElementById('notificationsOverlay');
    const bell = document.querySelector('.notification-bell');
    
    if (overlay.style.display === 'block' && 
        !overlay.contains(event.target) && 
        !bell.contains(event.target)) {
        overlay.style.display = 'none';
    }
});

// Load notifications count on page load
document.addEventListener('DOMContentLoaded', function() {
    fetch('ajax/get_notification_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.count > 0) {
                const bell = document.querySelector('.notification-bell');
                if (!bell.querySelector('.notification-count')) {
                    const countSpan = document.createElement('span');
                    countSpan.className = 'notification-count';
                    countSpan.textContent = data.count;
                    bell.appendChild(countSpan);
                }
            }
        });
});
    // Variables for container
let containerMediaFiles = [];
let containerPrivacy = 'public';

// Open create container from nav link
function openCreateContainer() {
    const container = document.getElementById('createContainer');
    const overlay = document.getElementById('containerOverlay');
    
    container.classList.add('show');
    overlay.classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Initialize character counter
    document.getElementById('containerPostContent').addEventListener('input', updateContainerCharCount);
}

// Close create container
function closeCreateContainer() {
    const container = document.getElementById('createContainer');
    const overlay = document.getElementById('containerOverlay');
    
    container.classList.remove('show');
    overlay.classList.remove('show');
    document.body.style.overflow = 'auto';
    
    // Reset form
    resetContainerForm();
}

// Update character count
function updateContainerCharCount() {
    const textarea = document.getElementById('containerPostContent');
    const count = textarea.value.length;
    document.getElementById('containerCharCount').textContent = count;
}

// Toggle privacy dropdown
function togglePrivacyDropdown() {
    const dropdown = document.getElementById('privacyDropdown');
    dropdown.classList.toggle('show');
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function closeDropdown(e) {
        if (!e.target.closest('.container-post-privacy') && !e.target.closest('.privacy-dropdown')) {
            dropdown.classList.remove('show');
            document.removeEventListener('click', closeDropdown);
        }
    });
}

// Set privacy
function setPrivacy(privacy) {
    containerPrivacy = privacy;
    const privacyText = document.getElementById('privacyText');
    const dropdown = document.getElementById('privacyDropdown');
    
    switch(privacy) {
        case 'public':
            privacyText.innerHTML = '<i class="fas fa-globe-americas"></i> Public';
            break;
        case 'friends':
            privacyText.innerHTML = '<i class="fas fa-user-friends"></i> Friends';
            break;
        case 'only_me':
            privacyText.innerHTML = '<i class="fas fa-lock"></i> Only me';
            break;
    }
    
    dropdown.classList.remove('show');
}

// Handle media upload for container
function handleContainerMediaUpload(input) {
    const files = Array.from(input.files);
    
    files.forEach(file => {
        const fileType = file.type;
        
        if (!isValidMediaType(fileType)) {
            showToast('Invalid file type. Only images and videos are allowed.', 'error');
            return;
        }
        
        if (!isValidFileSize(file, fileType.includes('video') ? 50 : 10)) {
            showToast(`File too large. Max ${fileType.includes('video') ? '50MB' : '10MB'} allowed.`, 'error');
            return;
        }
        
        containerMediaFiles.push(file);
        previewContainerMedia(file);
    });
    
    input.value = '';
}

// Preview media in container
function previewContainerMedia(file) {
    const preview = document.getElementById('containerMediaPreview');
    const reader = new FileReader();
    
    reader.onload = function(e) {
        const mediaItem = document.createElement('div');
        mediaItem.className = 'media-preview-item';
        
        if (file.type.includes('image')) {
            mediaItem.innerHTML = `
                <img src="${e.target.result}" alt="Preview">
                <button class="remove-preview" onclick="removeContainerMedia(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
        } else if (file.type.includes('video')) {
            mediaItem.innerHTML = `
                <video>
                    <source src="${e.target.result}" type="${file.type}">
                </video>
                <button class="remove-preview" onclick="removeContainerMedia(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
        }
        
        preview.appendChild(mediaItem);
    };
    
    reader.readAsDataURL(file);
}

// Remove single media from container
function removeContainerMedia(button) {
    const mediaItem = button.closest('.media-preview-item');
    const index = Array.from(document.querySelectorAll('.media-preview-item')).indexOf(mediaItem);
    
    containerMediaFiles.splice(index, 1);
    mediaItem.remove();
}

// Feeling selector for container
function openContainerFeelingSelector() {
    // You can reuse the same feeling modal from earlier
    openFeelingSelector();
}

// Location selector for container
function openContainerLocationSelector() {
    openLocationSelector();
}

// Tag friends for container
function openContainerTagFriends() {
    openTagFriends();
}

// Create post from container
async function createContainerPost() {
    const content = document.getElementById('containerPostContent').value.trim();
    
    if (!content && containerMediaFiles.length === 0) {
        showToast('Please add some content or media to your post', 'warning');
        return;
    }
    
    const postButton = document.querySelector('.container-post-btn');
    const originalHTML = postButton.innerHTML;
    
    postButton.innerHTML = '<div class="loading"></div> Posting...';
    postButton.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('content', content);
        
        // Add media files
        containerMediaFiles.forEach(file => {
            formData.append('media[]', file);
        });
        
        // Add privacy
        formData.append('privacy', containerPrivacy);
        
        const response = await fetch('ajax/create_post_with_media.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Post created successfully!', 'success');
            closeCreateContainer();
            
            // Add post to feed
            if (typeof addPostToFeed === 'function') {
                addPostToFeed(data.post);
            }
        } else {
            showToast(data.message || 'Failed to create post', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    } finally {
        postButton.innerHTML = originalHTML;
        postButton.disabled = false;
    }
}

// Reset container form
function resetContainerForm() {
    document.getElementById('containerPostContent').value = '';
    document.getElementById('containerCharCount').textContent = '0';
    
    containerMediaFiles = [];
    containerPrivacy = 'public';
    
    document.getElementById('containerMediaPreview').innerHTML = '';
    document.getElementById('privacyText').innerHTML = '<i class="fas fa-globe-americas"></i> Public';
}


document.getElementById('containerOverlay').addEventListener('click', closeCreateContainer);


document.addEventListener('DOMContentLoaded', function() {
    // Make Create nav link open the container
    const createLinks = document.querySelectorAll('.create-nav-link');
    createLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            openCreateContainer();
        });
    });
    
    // Initialize character counter
    document.getElementById('containerPostContent').addEventListener('input', updateContainerCharCount);
    
    // Close container on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeCreateContainer();
        }
    });
});



// Update sidebar post form submission
document.getElementById('sidebarPostForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const content = document.getElementById('sidebarPostContent').value.trim();
    const postButton = document.getElementById('sidebarPostButton');
    const originalHTML = postButton.innerHTML;
    
    postButton.innerHTML = '<div class="loading"></div> Posting...';
    postButton.disabled = true;
    
    try {
        const response = await uploadPostWithProgress(content, sidebarMediaFile);
        
        if (response.success) {
            // Reset form
            document.getElementById('sidebarPostContent').value = '';
            removeSidebarMedia();
            document.getElementById('sidebarCharCount').textContent = '0';
            
            // Show success message
            showToast('Post created successfully!', 'success');
            
            // Add post to feed
            addPostToFeed(response.post);
            
        } else {
            showToast(response.message || 'Failed to create post', 'error');
        }
    } catch (error) {
        console.error('Upload error:', error);
        showToast('Upload failed: ' + error.message, 'error');
    } finally {
        postButton.innerHTML = originalHTML;
        postButton.disabled = false;
    }
});
        // View Story
// View Story
function viewStory(imagePath) {
    const modal = document.getElementById('storyModal');
    const img = document.getElementById('storyModalImg');
    
    // Set image source with error handling
    img.src = 'uploads/stories/' + imagePath;
    img.onerror = function() {
        this.src = 'https://via.placeholder.com/400x600?text=Story+Not+Found';
    };
    
    modal.style.display = 'flex';
    
    // Auto-close after 7 seconds (story duration)
    setTimeout(() => {
        closeStoryModal();
    }, 7000);
}
        function closeStoryModal() {
            document.getElementById('storyModal').style.display = 'none';
        }

        // Add Story
        function openAddStoryModal() {
            document.getElementById('addStoryModal').style.display = 'flex';
        }

        function closeAddStoryModal() {
            document.getElementById('addStoryModal').style.display = 'none';
        }

        function previewStoryImage(input) {
            const preview = document.getElementById('storyPreviewImg');
            const icon = document.querySelector('#storyPreview i');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    icon.style.display = 'none';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Post Image Preview
        function previewPostImage(input) {
            const previewDiv = document.getElementById('post-image-preview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewDiv.innerHTML = `
                        <img src="${e.target.result}" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 10px;">
                    `;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }



        // Follow User


        // Comments
        function focusComment(postId) {
            const commentsSection = document.getElementById(`comments-${postId}`);
            const commentInput = document.getElementById(`comment-input-${postId}`);
            
            if (commentsSection.style.display === 'none') {
                commentsSection.style.display = 'block';
                loadComments(postId);
                commentInput.focus();
            } else {
                commentsSection.style.display = 'none';
            }
        }



// Enhanced Follow User Function
function followUser(userId, buttonElement) {
    // Show loading state
    const originalText = buttonElement.textContent;
    buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    buttonElement.disabled = true;
    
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
                buttonElement.innerHTML = '<i class="fas fa-user-check"></i> Following';
                buttonElement.classList.add('following');
                showToast('User followed successfully', 'success');
            } else {
                buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> Follow';
                buttonElement.classList.remove('following');
                showToast('User unfollowed', 'info');
            }
            
            // Update follower count if on profile page
            const followerCountElement = document.querySelector('.profile-stat .stat-value:nth-child(2)');
            if (followerCountElement && data.follower_count !== undefined) {
                followerCountElement.textContent = data.follower_count;
            }
        } else {
            showToast(data.message || 'Failed to follow user', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    })
    .finally(() => {
        buttonElement.disabled = false;
    });
}

// Enhanced Add Comment Function
function submitComment(event, postId) {
    event.preventDefault();
    
    const input = document.getElementById(`comment-input-${postId}`);
    const content = input.value.trim();
    
    if (!content) {
        showToast('Please enter a comment', 'warning');
        return;
    }
    
    if (content.length > 1000) {
        showToast('Comment is too long (max 1000 characters)', 'error');
        return;
    }
    
    const submitButton = event.target.querySelector('button[type="submit"]');
    const originalText = submitButton.textContent;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting...';
    submitButton.disabled = true;
    
    fetch('ajax/add_comment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `post_id=${postId}&content=${encodeURIComponent(content)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            input.value = '';
            
            // Add comment to UI
            const commentsList = document.getElementById(`comments-list-${postId}`);
            const commentDiv = document.createElement('div');
            commentDiv.className = 'comment-item';
            commentDiv.style.padding = '10px 0';
            commentDiv.style.borderBottom = '1px solid var(--gray)';
            commentDiv.innerHTML = `
                <div style="display: flex; align-items: center; margin-bottom: 5px;">
                    <img src="uploads/profile/${data.comment.profile_pic}" 
                         alt="${data.comment.full_name}" 
                         style="width: 30px; height: 30px; border-radius: 50%; margin-right: 10px;"
                         onerror="this.src='https://via.placeholder.com/30x30?text=User'">
                    <div style="flex: 1;">
                        <strong>${data.comment.full_name}</strong>
                        ${data.comment.is_verified ? '<i class="fas fa-check-circle verified-badge" style="font-size: 12px;"></i>' : ''}
                        <small style="margin-left: auto; color: var(--dark-gray);">${data.comment.time_ago}</small>
                    </div>
                </div>
                <div style="margin-left: 40px;">${data.comment.content}</div>
            `;
            
            // Add to top of comments list
            if (commentsList.firstChild) {
                commentsList.insertBefore(commentDiv, commentsList.firstChild);
            } else {
                commentsList.appendChild(commentDiv);
            }
            
            // Update comment count
            const commentCount = document.querySelector(`#post-${postId} .post-stats span:last-child`);
            if (commentCount) {
                commentCount.textContent = data.comment_count + ' comments';
            }
            
            showToast('Comment added successfully', 'success');
        } else {
            showToast(data.message || 'Failed to add comment', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    })
    .finally(() => {
        submitButton.textContent = originalText;
        submitButton.disabled = false;
    });
}

// Enhanced Load Comments Function
function loadComments(postId, loadMore = false) {
    const commentsList = document.getElementById(`comments-list-${postId}`);
    const offset = loadMore ? document.querySelectorAll(`#comments-list-${postId} .comment-item`).length : 0;
    
    if (!loadMore) {
        commentsList.innerHTML = '<div class="loading-comments"><i class="fas fa-spinner fa-spin"></i> Loading comments...</div>';
    } else {
        const loadMoreBtn = commentsList.querySelector('.load-more-comments');
        if (loadMoreBtn) {
            loadMoreBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading more...';
        }
    }
    
    fetch(`ajax/get_comments.php?post_id=${postId}&limit=10&offset=${offset}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (!loadMore) {
                    commentsList.innerHTML = '';
                } else {
                    const loadMoreBtn = commentsList.querySelector('.load-more-comments');
                    if (loadMoreBtn) {
                        loadMoreBtn.remove();
                    }
                }
                
                if (data.comments.length === 0 && !loadMore) {
                    commentsList.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--dark-gray);">No comments yet</div>';
                    return;
                }
                
                data.comments.forEach(comment => {
                    const commentDiv = document.createElement('div');
                    commentDiv.className = 'comment-item';
                    commentDiv.style.padding = '10px 0';
                    commentDiv.style.borderBottom = '1px solid var(--gray)';
                    commentDiv.innerHTML = `
                        <div style="display: flex; align-items: center; margin-bottom: 5px;">
                            <img src="uploads/profile/${comment.profile_pic}" 
                                 alt="${comment.full_name}" 
                                 style="width: 30px; height: 30px; border-radius: 50%; margin-right: 10px;"
                                 onerror="this.src='https://via.placeholder.com/30x30?text=User'">
                            <div style="flex: 1;">
                                <strong>${comment.full_name}</strong>
                                ${comment.is_verified ? '<i class="fas fa-check-circle verified-badge" style="font-size: 12px;"></i>' : ''}
                                <small style="margin-left: auto; color: var(--dark-gray);">${comment.time_ago}</small>
                            </div>
                        </div>
                        <div style="margin-left: 40px;">${comment.content}</div>
                    `;
                    commentsList.appendChild(commentDiv);
                });
                
                // Add load more button if there are more comments
                if (data.has_more) {
                    const loadMoreDiv = document.createElement('div');
                    loadMoreDiv.className = 'load-more-comments';
                    loadMoreDiv.style.textAlign = 'center';
                    loadMoreDiv.style.padding = '10px';
                    loadMoreDiv.innerHTML = `
                        <button onclick="loadComments(${postId}, true)" 
                                style="background: var(--primary); color: white; border: none; padding: 8px 20px; border-radius: 20px; cursor: pointer;">
                            Load More Comments
                        </button>
                    `;
                    commentsList.appendChild(loadMoreDiv);
                }
            }
        })
        .catch(error => {
            console.error('Error loading comments:', error);
            if (!loadMore) {
                commentsList.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--danger);">Failed to load comments</div>';
            }
        });
}

// Toast Notification System
function showToast(message, type = 'info') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.toast-notification');
    existingToasts.forEach(toast => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    });
    
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Show toast
    setTimeout(() => {
        toast.classList.add('show');
    }, 10);
    
    // Auto-remove after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }, 3000);
}

function getToastIcon(type) {
    switch(type) {
        case 'success': return 'check-circle';
        case 'error': return 'exclamation-circle';
        case 'warning': return 'exclamation-triangle';
        case 'info': return 'info-circle';
        default: return 'bell';
    }
}

// Add CSS for toast notifications
const toastCSS = `
    <style>
        .toast-notification {
            position: fixed;
            top: 200px;
            right: 20px;
            background: white;
            border-radius: 10px;
            padding: 15px 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 9999;
            transform: translateX(100%);
            opacity: 0;
            transition: all 0.3s ease;
            max-width: 350px;
            z-index:9999999999999999;
            min-width: 250px;
        }
        
        .toast-notification.show {
            transform: translateX(0);
            opacity: 1;
        }
        
        .toast-content {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .toast-content i {
            font-size: 20px;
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
        
        .toast-success i { color: #28a745; }
        .toast-error i { color: #dc3545; }
        .toast-warning i { color: #ffc107; }
        .toast-info i { color: #17a2b8; }
        
        .loading-comments {
            text-align: center;
            padding: 20px;
            color: var(--dark-gray);
        }
    </style>
`;

// Add toast CSS to document
document.head.insertAdjacentHTML('beforeend', toastCSS);
        // Share Post
        function sharePost(postId) {
            const url = window.location.origin + window.location.pathname + '?shared_post=' + postId;
            
            if (navigator.share) {
                navigator.share({
                    title: 'Check out this post doopher',
                    url: url
                });
            } else {
                navigator.clipboard.writeText(url).then(() => {
                    alert('Post link copied to clipboard!');
                });
            }
        }

        // Close modals on outside click
        window.onclick = function(event) {
            const storyModal = document.getElementById('storyModal');
            const addStoryModal = document.getElementById('addStoryModal');
            
            if (event.target === storyModal) {
                closeStoryModal();
            }
            if (event.target === addStoryModal) {
                closeAddStoryModal();
            }
        }
// Open messenger
function openMessenger() {
    showToast('Messenger feature coming soon!', 'info');
}



// Loading spinner CSS
const spinnerCSS = `
    <style>
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
`;

// Add to your existing JavaScript

// Toggle user select for notifications
function toggleUserSelect() {
    const userSelect = document.getElementById('userSelectContainer');
    const specificRadio = document.querySelector('input[name="target_type"][value="specific"]');
    
    if (specificRadio.checked) {
        userSelect.style.display = 'block';
        userSelect.querySelector('select').required = true;
    } else {
        userSelect.style.display = 'none';
        userSelect.querySelector('select').required = false;
    }
}

// Character counter for notification message
function updateCharCount() {
    const textarea = document.querySelector('textarea[name="notification_message"]');
    const charCount = document.getElementById('charCount');
    if (textarea && charCount) {
        charCount.textContent = textarea.value.length;
        if (textarea.value.length > 450) {
            charCount.style.color = 'var(--danger)';
        } else if (textarea.value.length > 400) {
            charCount.style.color = 'var(--warning)';
        } else {
            charCount.style.color = 'var(--dark-gray)';
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Character counter
    const textarea = document.querySelector('textarea[name="notification_message"]');
    if (textarea) {
        textarea.addEventListener('input', updateCharCount);
        updateCharCount(); // Initial count
    }
    
    // Toggle user select
    const specificRadio = document.querySelector('input[name="target_type"][value="specific"]');
    if (specificRadio) {
        toggleUserSelect(); // Initial state
        specificRadio.addEventListener('change', toggleUserSelect);
        document.querySelector('input[name="target_type"][value="all"]').addEventListener('change', toggleUserSelect);
    }
});



// Add spinner CSS to document
document.head.insertAdjacentHTML('beforeend', spinnerCSS);

function handleQuickPost(event) {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    formData.append('privacy', 'public');
    
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting...';
    btn.disabled = true;
    
    fetch('ajax/create_post_with_media.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Post created successfully!', 'success');
            form.reset();
            document.getElementById('post-image-preview').innerHTML = '';
            // Add post to feed dynamically if function exists
            if (typeof addPostToFeed === 'function') {
                addPostToFeed(data.post);
            } else {
                setTimeout(() => window.location.reload(), 1000);
            }
        } else {
            showToast(data.message || 'Failed to create post', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    })
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
};



function openMessenger() {
    document.getElementById('messengerModal').style.display = 'block';
    document.getElementById('messengerOverlay').style.display = 'block';
    updateMessageCount(); // Refresh count when opening
}

function closeMessenger() {
    document.getElementById('messengerModal').style.display = 'none';
    document.getElementById('messengerOverlay').style.display = 'none';
}

function goToConversation(userId) {
    window.location.href = 'messages.php?user_id=' + userId;
}

// Advanced: WebSocket for real-time notifications
function initWebSocket() {
    const ws = new WebSocket('ws://yourdomain.com:8080');
    
    ws.onmessage = function(event) {
        const data = JSON.parse(event.data);
        if (data.type === 'new_message') {
            updateMessageCount();
            
            // Show desktop notification
            if (Notification.permission === 'granted') {
                new Notification('New Message', {
                    body: data.sender + ': ' + data.message,
                    icon: data.sender_avatar
                });
            }
        }
    };
    
    // Ask for notification permission
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
}


function updateMessageCount() {
    fetch('ajax/get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('messageNotification');
            if (data.unread_count > 0) {
                if (!badge) {
                    // Create badge if it doesn't exist
                    const icon = document.querySelector('.header-action .action-icon');
                    if (icon) {
                        const newBadge = document.createElement('span');
                        newBadge.id = 'messageNotification';
                        newBadge.className = 'notification-badge';
                        newBadge.textContent = data.unread_count > 9 ? '9+' : data.unread_count;
                        icon.appendChild(newBadge);
                    }
                } else {
                    badge.textContent = data.unread_count > 9 ? '9+' : data.unread_count;
                }
            } else if (badge) {
                badge.remove();
            }
        })
        .catch(error => console.error('Error updating message count:', error));
}

// Auto-refresh message count every 30 seconds
setInterval(updateMessageCount, 40000);

// Close messenger when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('messengerModal');
    const overlay = document.getElementById('messengerOverlay');
    const icon = document.querySelector('.header-action');
    
    if (modal && modal.style.display === 'block' && 
        !modal.contains(event.target) && 
        !icon.contains(event.target)) {
        closeMessenger();
    }
});

// Search functionality in messenger
document.getElementById('messengerSearch')?.addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const items = document.querySelectorAll('.messenger-item');
    
    items.forEach(item => {
        const name = item.querySelector('.messenger-name').textContent.toLowerCase();
        const preview = item.querySelector('.messenger-preview').textContent.toLowerCase();
        
        if (name.includes(searchTerm) || preview.includes(searchTerm)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
});

