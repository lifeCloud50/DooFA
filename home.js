// Post Menu Functions
function togglePostMenu(postId) {
    const menu = document.getElementById(`post-menu-${postId}`);
    const isVisible = menu.style.display === 'block';
    
    // Close all other menus
    document.querySelectorAll('.post-menu-overlay').forEach(m => {
        m.style.display = 'none';
    });
    
    // Toggle current menu
    menu.style.display = isVisible ? 'none' : 'block';
    
    if (!isVisible) {
        // Close menu when clicking outside
        setTimeout(() => {
            const closeMenu = (e) => {
                if (!menu.contains(e.target) && !e.target.closest('.post-menu-btn')) {
                    menu.style.display = 'none';
                    document.removeEventListener('click', closeMenu);
                }
            };
            document.addEventListener('click', closeMenu);
        }, 10);
    }
}

// Save Post Function
function toggleSavePost(postId, button) {
    fetch('/ajax/save-post.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            post_id: postId,
            action: 'toggle'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const icon = button.querySelector('i');
            const text = button.querySelector('span');
            
            if (data.saved) {
                icon.className = 'fas fa-bookmark';
                icon.style.color = '#ff4500';
                text.textContent = 'Unsave Post';
                showToast('Post saved to your collection!', 'success');
            } else {
                icon.className = 'fas fa-bookmark';
                icon.style.color = '';
                text.textContent = 'Save Post';
                showToast('Post removed from saved', 'info');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Failed to save post', 'error');
    });
}

// Report Modal Functions
function openReportModal(postId, userId) {
    document.getElementById('reportPostId').value = postId;
    document.getElementById('reportUserId').value = userId;
    document.getElementById('reportModal').style.display = 'flex';
    togglePostMenu(postId); // Close the menu
}

function closeReportModal() {
    document.getElementById('reportModal').style.display = 'none';
    document.getElementById('reportForm').reset();
}

function submitReport(event) {
    event.preventDefault();
    
    const postId = document.getElementById('reportPostId').value;
    const userId = document.getElementById('reportUserId').value;
    const reason = document.getElementById('reportReason').value;
    const description = document.getElementById('reportDescription').value;
    
    fetch('ajax/report-post.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            post_id: postId,
            user_id: userId,
            reason: reason,
            description: description
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Report submitted successfully. Thank you!', 'success');
            closeReportModal();
        } else {
            showToast(data.message || 'Failed to submit report', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Failed to submit report', 'error');
    });
}

// Toast Notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: black;
        font-weight: 500;
        z-index: 1100;
        animation: slideIn 0.3s ease;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    
    if (type === 'success') toast.style.background = 'var(--success)';
    else if (type === 'error') toast.style.background = 'var(--danger)';
    else if (type === 'warning') toast.style.background = 'var(--warning)';
    else toast.style.background = 'var(--info)';
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Close report modal on outside click
document.getElementById('reportModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeReportModal();
    }
});

// Preview post media
function previewMedia(src, type) {
    const modal = document.createElement('div');
    modal.className = 'preview-modal';
    modal.innerHTML = `
        <div class="preview-content">
            ${type === 'video' ? 
                `<video controls autoplay>
                    <source src="${src}" type="video/mp4">
                </video>` : 
                `<img src="${src}" alt="Preview">`
            }
            <button onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    document.body.appendChild(modal);
    modal.style.display = 'flex';
    
    // Close on outside click
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.remove();
        }
    });
}

// Block User

// Delete Post
function deletePost(postId) {
    if (confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
        fetch('/api/delete-post.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                post_id: postId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Post deleted successfully', 'success');
                document.getElementById(`post-${postId}`).remove();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Failed to delete post', 'error');
        });
    }
}