<script>
// Global variables
let isLoading = false;
let page = 1;
let hasMorePosts = true;

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    setupEventListeners();
    addRefreshButton();
});

// Setup event listeners
function setupEventListeners() {
    // Infinite scroll
    window.addEventListener('scroll', handleScroll);
    
    // Post menu buttons
    document.addEventListener('click', function(e) {
        if (e.target.closest('.post-menu-btn')) {
            const postCard = e.target.closest('.post-card');
            if (postCard) {
                const postId = postCard.id.replace('post-', '');
                togglePostMenu(postId);
            }
        }
        
        // Close menu when clicking outside
        if (!e.target.closest('.post-menu-overlay') && !e.target.closest('.post-menu-btn')) {
            document.querySelectorAll('.post-menu-overlay').forEach(menu => {
                menu.style.display = 'none';
            });
        }
    });
}

// Handle scroll for infinite loading
function handleScroll() {
    if (isLoading || !hasMorePosts) return;
    
    const scrollPosition = window.innerHeight + window.scrollY;
    const pageHeight = document.documentElement.scrollHeight;
    const threshold = 100; // Load when 100px from bottom
    
    if (scrollPosition >= pageHeight - threshold) {
        loadMorePosts();
    }
}

// Load more posts
async function loadMorePosts() {
    if (isLoading || !hasMorePosts) return;
    
    isLoading = true;
    page++;
    
    // Show loading indicator
    const loadingDiv = document.createElement('div');
    loadingDiv.className = 'loading-indicator';
    loadingDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading more posts...';
    document.querySelector('.posts-feed').appendChild(loadingDiv);
    
    try {
        const response = await fetch(`load_more_posts.php?page=${page}`);
        const data = await response.json();
        
        if (data.success) {
            loadingDiv.remove();
            
            if (data.html.includes('no-more-posts')) {
                hasMorePosts = false;
            }
            
            document.querySelector('.posts-feed').insertAdjacentHTML('beforeend', data.html);
            
            if (data.count === 0) {
                hasMorePosts = false;
            }
        } else {
            loadingDiv.innerHTML = '<span class="error">' + (data.error || 'Failed to load') + '</span>';
            setTimeout(() => loadingDiv.remove(), 3000);
        }
    } catch (error) {
        console.error('Error:', error);
        loadingDiv.innerHTML = '<span class="error">Network error</span>';
        setTimeout(() => loadingDiv.remove(), 3000);
    }
    
    isLoading = false;
}

// Add refresh button
function addRefreshButton() {
    const postsContainer = document.querySelector('.posts-feed');
    if (!postsContainer) return;
    
    const refreshBtn = document.createElement('button');
    refreshBtn.className = 'refresh-posts-btn';
    refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh Feed';
    refreshBtn.onclick = refreshFeed;
    
    postsContainer.parentNode.insertBefore(refreshBtn, postsContainer);
}

// Refresh feed
async function refreshFeed() {
    const refreshBtn = document.querySelector('.refresh-posts-btn');
    const originalHTML = refreshBtn.innerHTML;
    
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
    refreshBtn.disabled = true;
    
    try {
        const response = await fetch('refresh_feed.php');
        const data = await response.json();
        
        if (data.success) {
            // Replace posts
            document.querySelector('.posts-feed').innerHTML = data.html;
            
            // Reset pagination
            page = 1;
            hasMorePosts = true;
            
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
            
            showNotification('Feed refreshed!', 'success');
        } else {
            showNotification(data.error || 'Failed to refresh', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Network error', 'error');
    }
    
    refreshBtn.innerHTML = originalHTML;
    refreshBtn.disabled = false;
}

// Follow user
async function followUser(userId, button) {
    try {
        const formData = new FormData();
        formData.append('user_id', userId);
        
        const response = await fetch('follow_user.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            if (data.action === 'followed') {
                button.innerHTML = '<i class="fas fa-check"></i> Following';
                button.style.background = '#666';
                button.onclick = function() { followUser(userId, this); };
                
                showNotification('Followed successfully!', 'success');
            } else {
                button.innerHTML = '<i class="fas fa-plus"></i> Follow';
                button.style.background = '#ff4500';
                button.onclick = function() { followUser(userId, this); };
                
                showNotification('Unfollowed', 'info');
            }
        } else {
            showNotification(data.error || 'Error', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Network error', 'error');
    }
}

// Toggle post menu
function togglePostMenu(postId) {
    const menu = document.getElementById(`post-menu-${postId}`);
    if (!menu) return;
    
    if (menu.style.display === 'block') {
        menu.style.display = 'none';
    } else {
        // Close all other menus first
        document.querySelectorAll('.post-menu-overlay').forEach(m => {
            m.style.display = 'none';
        });
        menu.style.display = 'block';
    }
}

// Like post
function likePost(postId, button) {
    const isLiked = button.classList.contains('liked');
    const likeIcon = button.querySelector('i');
    const likeText = button.querySelector('span');
    const postCard = document.getElementById(`post-${postId}`);
    const likeCountSpan = postCard.querySelector('.post-stats span:first-child');
    
    if (isLiked) {
        // Unlike
        button.classList.remove('liked');
        likeText.textContent = 'Like';
        
        // Update count
        let count = parseInt(likeCountSpan.textContent) || 0;
        likeCountSpan.textContent = Math.max(0, count - 1) + ' likes';
    } else {
        // Like
        button.classList.add('liked');
        likeText.textContent = 'Liked';
        
        // Update count
        let count = parseInt(likeCountSpan.textContent) || 0;
        likeCountSpan.textContent = (count + 1) + ' likes';
    }
}

// Focus comment
function focusComment(postId) {
    const commentsSection = document.getElementById(`comments-${postId}`);
    if (!commentsSection) return;
    
    commentsSection.style.display = commentsSection.style.display === 'none' ? 'block' : 'none';
    
    if (commentsSection.style.display === 'block') {
        const input = commentsSection.querySelector('input');
        if (input) input.focus();
    }
}

// Submit comment
function submitComment(event, postId) {
    event.preventDefault();
    
    const input = document.getElementById(`comment-input-${postId}`);
    const comment = input.value.trim();
    
    if (!comment) return false;
    
    // Update comment count
    const postCard = document.getElementById(`post-${postId}`);
    const commentCountSpan = postCard.querySelector('.post-stats span:nth-child(2)');
    if (commentCountSpan) {
        let count = parseInt(commentCountSpan.textContent) || 0;
        commentCountSpan.textContent = (count + 1) + ' comments';
    }
    
    // Clear input
    input.value = '';
    
    showNotification('Comment posted!', 'success');
    return false;
}

// Share post
function sharePost(postId) {
    if (navigator.share) {
        navigator.share({
            title: 'Check this post',
            text: 'Interesting post from our platform',
            url: window.location.href
        });
    } else {
        // Fallback: copy URL
        navigator.clipboard.writeText(window.location.href)
            .then(() => showNotification('Link copied!', 'success'))
            .catch(() => showNotification('Failed to copy', 'error'));
    }
}

// Show notification
function showNotification(message, type) {
    // Remove existing notifications
    document.querySelectorAll('.notification').forEach(n => n.remove());
    
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation' : 'info'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Add CSS styles
const style = document.createElement('style');
style.textContent = `
    .refresh-posts-btn {
        display: block;
        margin: 20px auto;
        padding: 12px 24px;
        background: #ff4500;
        color: white;
        border: none;
        border-radius: 25px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .refresh-posts-btn:hover {
        background: #ff8c00;
        transform: translateY(-2px);
    }
    
    .refresh-posts-btn:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }
    
    .loading-indicator {
        text-align: center;
        padding: 30px;
        color: #666;
        font-size: 14px;
        grid-column: 1 / -1;
    }
    
    .loading-indicator .error {
        color: #ff4500;
    }
    
    .no-more-posts {
        text-align: center;
        padding: 40px 20px;
        color: #666;
        grid-column: 1 / -1;
    }
    
    .no-more-posts i {
        font-size: 48px;
        color: #4CAF50;
        margin-bottom: 15px;
    }
    
    .no-more-posts h3 {
        margin: 10px 0;
        font-weight: 600;
    }
    
    .discovery-badge {
        color: #ff4500;
        font-weight: 600;
        font-size: 12px;
        background: rgba(255, 69, 0, 0.1);
        padding: 2px 8px;
        border-radius: 10px;
        margin-left: 10px;
    }
    
    .follow-btn-mini {
        margin-left: 10px;
        padding: 3px 10px;
        font-size: 12px;
        border-radius: 15px;
        background: #ff4500;
        color: white;
        border: none;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .follow-btn-mini:hover {
        background: #ff8c00;
        transform: scale(1.05);
    }
    
    .notification {
        position: fixed;
        top: 100px;
        right: 20px;
        padding: 15px 20px;
        background: #333;
        color: white;
        border-radius: 8px;
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        transition: opacity 0.3s;
    }
    
    .notification.success {
        background: #4CAF50;
    }
    
    .notification.error {
        background: #ff4500;
    }
    
    .notification.info {
        background: #2196F3;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
`;
document.head.appendChild(style);
</script>