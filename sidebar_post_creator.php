<?php
// sidebar_post_creator.php
require_once 'config/database.php';
$currentUser = getCurrentUser($pdo);
?>

<!-- Sidebar Post Creator -->
<div class="sidebar-post-creator">
    <div class="creator-header">
        <h3><i class="fas fa-plus-circle"></i> Create Post</h3>
    </div>
    
    <div class="creator-content">
        <!-- Quick Post Form -->
        <form id="sidebarPostForm" class="quick-post-form">
            <div class="form-group">
                <textarea id="sidebarPostContent" 
                          placeholder="What's on your mind, <?php echo htmlspecialchars(explode(' ', $currentUser['full_name'])[0]); ?>?"
                          maxlength="2000"></textarea>
                <div class="char-count">
                    <span id="sidebarCharCount">0</span>/2000
                </div>
            </div>
            
            <!-- Media Preview -->
            <div class="media-preview" id="sidebarMediaPreview" style="display: none;">
                <div class="preview-container">
                    <img id="sidebarImagePreview" alt="Image preview" style="display: none;">
                    <video id="sidebarVideoPreview" controls style="display: none;"></video>
                    <button type="button" class="remove-media" onclick="removeSidebarMedia()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <!-- Media Upload Buttons -->
            <div class="media-options">
                <label class="media-option photo-option">
                    <i class="fas fa-image"></i>
                    <span>Photo</span>
                    <input type="file" 
                           accept="image/*" 
                           id="sidebarPhotoInput" 
                           style="display: none;"
                           onchange="handleSidebarMediaUpload(this, 'image')">
                </label>
                
                <label class="media-option video-option">
                    <i class="fas fa-video"></i>
                    <span>Video</span>
                    <input type="file" 
                           accept="video/*" 
                           id="sidebarVideoInput" 
                           style="display: none;"
                           onchange="handleSidebarMediaUpload(this, 'video')">
                </label>
                
                <button type="button" class="media-option feeling-option" onclick="openFeelingModal()">
                    <i class="fas fa-smile"></i>
                    <span>Feeling</span>
                </button>
                
                <button type="button" class="media-option location-option" onclick="openLocationModal()">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Location</span>
                </button>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="post-button" id="sidebarPostButton">
                    <i class="fas fa-paper-plane"></i> Post
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Feeling Modal -->
<div class="modal-overlay" id="feelingModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>How are you feeling?</h3>
            <button type="button" class="close-modal" onclick="closeFeelingModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="feelings-grid">
                <?php
                $feelings = [
                    '😊' => 'Happy', '😂' => 'Laughing', '😍' => 'Loving',
                    '😢' => 'Sad', '😡' => 'Angry', '😴' => 'Sleepy',
                    '😎' => 'Cool', '🤔' => 'Thinking', '😷' => 'Sick',
                    '🥳' => 'Celebrating', '😇' => 'Blessed', '🤩' => 'Starstruck',
                    '🥰' => 'In Love', '😜' => 'Playful', '🤗' => 'Hugging'
                ];
                
                foreach ($feelings as $emoji => $text) {
                    echo "
                    <div class='feeling-option' onclick='selectFeeling(\"$emoji\", \"$text\")'>
                        <span class='emoji'>$emoji</span>
                        <span class='feeling-text'>$text</span>
                    </div>
                    ";
                }
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Location Modal -->
<div class="modal-overlay" id="locationModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Location</h3>
            <button type="button" class="close-modal" onclick="closeLocationModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="location-search">
                <input type="text" 
                       id="locationSearch" 
                       placeholder="Search for a location..."
                       onkeyup="searchLocation(this.value)">
                <i class="fas fa-search"></i>
            </div>
            <div class="location-results" id="locationResults">
                <div class="location-option" onclick="selectLocation('Current Location')">
                    <i class="fas fa-location-arrow"></i>
                    <span>Use Current Location</span>
                </div>
                <div class="location-option" onclick="selectLocation('Home')">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </div>
                <div class="location-option" onclick="selectLocation('Work')">
                    <i class="fas fa-briefcase"></i>
                    <span>Work</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CSS Styles -->
<style>
    /* Sidebar Post Creator */
    .sidebar-post-creator {
        background: white;
        border-radius: 15px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        overflow: hidden;
    }
    
    .creator-header {
        padding: 15px 20px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .creator-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .creator-header i {
        color: var(--primary);
    }
    
    .creator-content {
        padding: 20px;
    }
    
    /* Quick Post Form */
    .quick-post-form {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    
    .form-group {
        position: relative;
    }
    
    #sidebarPostContent {
        width: 100%;
        min-height: 100px;
        padding: 15px;
        border: 2px solid #f0f0f0;
        border-radius: 10px;
        resize: vertical;
        font-size: 14px;
        font-family: inherit;
        transition: border-color 0.3s;
    }
    
    #sidebarPostContent:focus {
        outline: none;
        border-color: var(--primary);
    }
    
    .char-count {
        position: absolute;
        bottom: 10px;
        right: 10px;
        font-size: 12px;
        color: #999;
        background: white;
        padding: 2px 5px;
        border-radius: 3px;
    }
    
    /* Media Preview */
    .media-preview {
        position: relative;
        border-radius: 10px;
        overflow: hidden;
        background: #f8f9fa;
    }
    
    .preview-container {
        position: relative;
        width: 100%;
        height: 200px;
    }
    
    .preview-container img,
    .preview-container video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 10px;
    }
    
    .remove-media {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(0,0,0,0.7);
        color: white;
        border: none;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.3s;
    }
    
    .remove-media:hover {
        background: rgba(0,0,0,0.9);
    }
    
    /* Media Options */
    .media-options {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    
    .media-option {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px;
        border: 2px solid #f0f0f0;
        border-radius: 8px;
        background: white;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 14px;
        font-weight: 500;
    }
    
    .media-option:hover {
        background: #f8f9fa;
        border-color: #ddd;
    }
    
    .photo-option {
        color: #28a745;
        border-color: #d4edda;
    }
    
    .photo-option:hover {
        background: #d4edda;
    }
    
    .video-option {
        color: #dc3545;
        border-color: #f8d7da;
    }
    
    .video-option:hover {
        background: #f8d7da;
    }
    
    .feeling-option {
        color: #ffc107;
        border-color: #fff3cd;
    }
    
    .feeling-option:hover {
        background: #fff3cd;
    }
    
    .location-option {
        color: #17a2b8;
        border-color: #d1ecf1;
    }
    
    .location-option:hover {
        background: #d1ecf1;
    }
    
    .media-option i {
        font-size: 16px;
    }
    
    /* Form Actions */
    .form-actions {
        display: flex;
        justify-content: flex-end;
    }
    
    .post-button {
        background: linear-gradient(to right, var(--primary), var(--secondary));
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 25px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
    }
    
    .post-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(255, 69, 0, 0.3);
    }
    
    .post-button:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    /* Modals */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
    }
    
    .modal-content {
        background: white;
        border-radius: 15px;
        width: 90%;
        max-width: 500px;
        max-height: 80vh;
        overflow: hidden;
        animation: modalSlideIn 0.3s ease;
    }
    
    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-50px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .modal-header {
        padding: 20px;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 600;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 20px;
        color: #999;
        cursor: pointer;
        padding: 5px;
    }
    
    .close-modal:hover {
        color: var(--primary);
    }
    
    .modal-body {
        padding: 20px;
        max-height: 60vh;
        overflow-y: auto;
    }
    
    /* Feelings Grid */
    .feelings-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }
    
    .feeling-option {
        padding: 15px;
        border: 2px solid #f0f0f0;
        border-radius: 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .feeling-option:hover {
        background: #f8f9fa;
        border-color: var(--primary);
    }
    
    .emoji {
        font-size: 24px;
        display: block;
        margin-bottom: 5px;
    }
    
    .feeling-text {
        font-size: 12px;
        color: #666;
    }
    
    /* Location Search */
    .location-search {
        position: relative;
        margin-bottom: 20px;
    }
    
    #locationSearch {
        width: 100%;
        padding: 12px 40px 12px 15px;
        border: 2px solid #f0f0f0;
        border-radius: 25px;
        font-size: 14px;
    }
    
    .location-search i {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
    }
    
    .location-results {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .location-option {
        padding: 12px 15px;
        border: 2px solid #f0f0f0;
        border-radius: 10px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
    }
    
    .location-option:hover {
        background: #f8f9fa;
        border-color: #ddd;
    }
    
    /* Loading Animation */
    .loading {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 2px solid #f3f3f3;
        border-top: 2px solid var(--primary);
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<!-- JavaScript -->
<script>
// Variables
let sidebarMediaFile = null;
let sidebarMediaType = null;
let selectedFeeling = null;
let selectedLocation = null;

// Initialize character count
document.getElementById('sidebarPostContent').addEventListener('input', function() {
    const count = this.value.length;
    document.getElementById('sidebarCharCount').textContent = count;
});

// Handle media upload
function handleSidebarMediaUpload(input, type) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        sidebarMediaFile = file;
        sidebarMediaType = type;
        
        const preview = document.getElementById('sidebarMediaPreview');
        const imagePreview = document.getElementById('sidebarImagePreview');
        const videoPreview = document.getElementById('sidebarVideoPreview');
        
        // Reset previews
        imagePreview.style.display = 'none';
        videoPreview.style.display = 'none';
        
        if (type === 'image') {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                preview.style.display = 'block';
            }
            reader.readAsDataURL(file);
        } else if (type === 'video') {
            videoPreview.src = URL.createObjectURL(file);
            videoPreview.style.display = 'block';
            preview.style.display = 'block';
        }
    }
}

// Remove media
function removeSidebarMedia() {
    sidebarMediaFile = null;
    sidebarMediaType = null;
    
    document.getElementById('sidebarMediaPreview').style.display = 'none';
    document.getElementById('sidebarImagePreview').style.display = 'none';
    document.getElementById('sidebarVideoPreview').style.display = 'none';
    document.getElementById('sidebarPhotoInput').value = '';
    document.getElementById('sidebarVideoInput').value = '';
}

// Feeling modal
function openFeelingModal() {
    document.getElementById('feelingModal').style.display = 'flex';
}

function closeFeelingModal() {
    document.getElementById('feelingModal').style.display = 'none';
}

function selectFeeling(emoji, text) {
    const textarea = document.getElementById('sidebarPostContent');
    const currentText = textarea.value;
    
    if (currentText.includes(' is feeling ')) {
        // Remove existing feeling
        const parts = currentText.split(' is feeling ');
        textarea.value = parts[0] + ' is feeling ' + emoji + ' ' + text;
    } else {
        // Add feeling to text
        const feelingText = ` is feeling ${emoji} ${text}`;
        
        if (currentText.trim() === '') {
            textarea.value = feelingText.trim();
        } else {
            textarea.value = currentText + feelingText;
        }
    }
    
    selectedFeeling = { emoji, text };
    closeFeelingModal();
    updateCharCount();
}

// Location modal
function openLocationModal() {
    document.getElementById('locationModal').style.display = 'flex';
}

function closeLocationModal() {
    document.getElementById('locationModal').style.display = 'none';
}

function searchLocation(query) {
    // In a real app, you would fetch locations from an API
    const results = document.getElementById('locationResults');
    
    if (query.trim() === '') {
        results.innerHTML = `
            <div class="location-option" onclick="selectLocation('Current Location')">
                <i class="fas fa-location-arrow"></i>
                <span>Use Current Location</span>
            </div>
            <div class="location-option" onclick="selectLocation('Home')">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </div>
            <div class="location-option" onclick="selectLocation('Work')">
                <i class="fas fa-briefcase"></i>
                <span>Work</span>
            </div>
        `;
        return;
    }
    
    // Simulate search results
    results.innerHTML = `
        <div class="location-option" onclick="selectLocation('${query}')">
            <i class="fas fa-map-marker-alt"></i>
            <span>${query}</span>
        </div>
        <div class="location-option" onclick="selectLocation('${query} Cafe')">
            <i class="fas fa-coffee"></i>
            <span>${query} Cafe</span>
        </div>
        <div class="location-option" onclick="selectLocation('${query} Park')">
            <i class="fas fa-tree"></i>
            <span>${query} Park</span>
        </div>
    `;
}

function selectLocation(location) {
    const textarea = document.getElementById('sidebarPostContent');
    const currentText = textarea.value;
    
    if (currentText.includes(' at ')) {
        // Remove existing location
        const parts = currentText.split(' at ');
        textarea.value = parts[0] + ' at ' + location;
    } else {
        // Add location to text
        const locationText = ` at ${location}`;
        
        if (currentText.trim() === '') {
            textarea.value = locationText.trim();
        } else {
            textarea.value = currentText + locationText;
        }
    }
    
    selectedLocation = location;
    closeLocationModal();
    updateCharCount();
}

// Update character count
function updateCharCount() {
    const textarea = document.getElementById('sidebarPostContent');
    const count = textarea.value.length;
    document.getElementById('sidebarCharCount').textContent = count;
}

// Submit post
document.getElementById('sidebarPostForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const content = document.getElementById('sidebarPostContent').value.trim();
    
    if (!content && !sidebarMediaFile) {
        showToast('Please add some content or media to your post', 'warning');
        return;
    }
    
    const formData = new FormData();
    formData.append('content', content);
    
    if (sidebarMediaFile) {
        formData.append('media', sidebarMediaFile);
    }
    
    const postButton = document.getElementById('sidebarPostButton');
    const originalHTML = postButton.innerHTML;
    postButton.innerHTML = '<div class="loading"></div> Posting...';
    postButton.disabled = true;
    
    fetch('ajax/create_post_with_media.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reset form
            document.getElementById('sidebarPostContent').value = '';
            removeSidebarMedia();
            selectedFeeling = null;
            selectedLocation = null;
            document.getElementById('sidebarCharCount').textContent = '0';
            
            // Show success message
            showToast('Post created successfully!', 'success');
            
            // Add post to feed (you would implement this based on your feed structure)
            addPostToFeed(data.post);
            
        } else {
            showToast(data.message || 'Failed to create post', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    })
    .finally(() => {
        postButton.innerHTML = originalHTML;
        postButton.disabled = false;
    });
});

// Add post to feed function (implementation depends on your feed structure)
function addPostToFeed(post) {
    // This function should add the new post to the top of the feed
    // Implementation depends on how your feed is structured
    
    // Example implementation:
    const feed = document.querySelector('.posts-feed');
    if (feed) {
        const postElement = createPostElement(post);
        if (feed.firstChild) {
            feed.insertBefore(postElement, feed.firstChild);
        } else {
            feed.appendChild(postElement);
        }
    }
}

// Create post element (simplified version)
function createPostElement(post) {
    const div = document.createElement('div');
    div.className = 'post-card';
    div.id = `post-${post.id}`;
    
    let mediaHTML = '';
    if (post.media_type === 'image' && post.image) {
        mediaHTML = `<img src="uploads/posts/${post.image}" class="post-image" alt="Post Image">`;
    } else if (post.media_type === 'video' && post.video) {
        mediaHTML = `
            <div class="video-container">
                <video controls class="post-video">
                    <source src="uploads/posts/${post.video}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        `;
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
}

// Close modals when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
    }
});

// Toast notification (reuse your existing showToast function)
function showToast(message, type) {
    // Your existing toast implementation
    console.log(`${type}: ${message}`);
}
</script>