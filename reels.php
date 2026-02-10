<?php
require_once 'config/database.php';

$currentUser = getCurrentUser($pdo);
if (!$currentUser) {
    header("Location: auth/login.php");
    exit();
}

/* FETCH VIDEO REELS WITH COMPLETE USER DATA */
$stmt = $pdo->prepare("
    SELECT p.*, 
           u.username, 
           u.full_name, 
           u.profile_pic,
           u.is_verified,
           p.content as reel_caption,
           p.created_at,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
           p.thumbnail,
           p.media_type
    FROM posts p
    JOIN users u ON u.id = p.user_id
    WHERE (p.media_type = 'video' OR p.video IS NOT NULL)
    AND p.video IS NOT NULL
    ORDER BY p.created_at DESC
    LIMIT 50
");
$stmt->execute();
$reels = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reels - DOOPHER</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="assets/video-placeholder.png">
<link rel="stylesheet" href="responsive.css">
<!-- FONT AWESOME -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
    background: #ffffff;
    color: white;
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

.header-logo img{
    max-width: 10%;
}
@media (max-width: 768px){
    .header-logo img{
        max-width: 100%;
    }
    .logo-link span{
        display: none;
    }
    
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

/* Main Content */
.main {
    margin-top: 8em;
    padding: 0;
}

/* Reels Grid */
.reels-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 0.4rem;
    padding: 20px;
    margin-top:2em;
}

@media (max-width: 768px) {
    .reels-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 15px;
        padding: 15px;
    }
}

/* Reel Card */
.reel-card {
    position: relative;
    border-radius: 5px;
    overflow: hidden;
    cursor: pointer;
    background: #1a1a1a;
    box-shadow: 0 0 10px #d3d3d354;
    border: 1px solid transparent;
    transition: transform 0.3s ease;
    height: 370px;
}

.reel-card:hover {
    transform: scale(1.01);
    border: 1px solid white;
    box-shadow: 2px 2px 10px #f3761054;
}

.thumbnail-container {
    position: relative;
    width: 100%;
    height: 100%;
}

.reel-thumbnail {
    width: 100%;
    height: 100%;
    object-fit: cover;
    background: linear-gradient(45deg, #1a1a1a, #2a2a2a);
}

.play-button-overlay {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 60px;
    height: 60px;
    background: rgba(255, 69, 0, 0.9);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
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
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
}

.reel-user {
    position: absolute;
    bottom: 10px;
    left: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    background: rgba(0, 0, 0, 0.7);
    padding: 5px 12px;
    border-radius: 20px;
    backdrop-filter: blur(5px);
}

.user-avatar-small {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--primary);
}

.username-small {
    font-size: 14px;
    font-weight: 500;
    color: white;
}

/* Watch Overlay */
.watch-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: #000;
    display: none;
    z-index: 2000;
}

.video-container {
    position: relative;
    width: 100%;
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
}

#watchVideo {
    max-width: 500px;
    max-height: 90vh;
    border-radius: 10px;
    background: #000;
}

/* Profile Section in Overlay */
.profile-overlay {
    position: absolute;
    bottom: 10px;
    left: 50%;
    transform: translateX(-50%);
    width: 90%;
    max-width: 500px;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    z-index: 100;
}

.profile-image {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--primary);
}

.profile-info {
    flex: 1;
}

.profile-name {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 5px;
}

.profile-username {
    font-size: 14px;
    color: #ccc;
    margin-bottom: 8px;
}

.reel-caption {
    font-size: 14px;
    color: #fff;
    line-height: 1.4;
    margin-bottom: 5px;
}

.reel-time {
    font-size: 12px;
    color: #999;
}

/* Actions in Overlay */
.actions-overlay {
    position: absolute;
    right: 20px;
    bottom: 150px;
    display: flex;
    flex-direction: column;
    gap: 25px;
    align-items: center;
}

.action-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    color: white;
    cursor: pointer;
}

.action-icon-large {
    width: 50px;
    height: 50px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    transition: all 0.3s;
}

.action-item:hover .action-icon-large {
    background: var(--primary);
    transform: scale(1.1);
}

.action-count {
    font-size: 12px;
    font-weight: 600;
}

/* Navigation Buttons */
.nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(0, 0, 0, 0.5);
    color: white;
    border: none;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100;
    transition: all 0.3s;
}

.nav-btn:hover {
    background: rgba(255, 69, 0, 0.8);
}

.nav-btn.prev {
    left: 20px;
}

.nav-btn.next {
    right: 20px;
}

.close-btn {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(0, 0, 0, 0.5);
    color: white;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100;
    transition: all 0.3s;
}

.close-btn:hover {
    background: rgba(255, 69, 0, 0.8);
    transform: rotate(90deg);
}

/* Follow Button */
.follow-btn {
    background: var(--primary);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s;
    margin-top: 10px;
}

.follow-btn:hover {
    background: var(--secondary);
    transform: translateY(-2px);
}

.follow-btn.following {
    background: transparent;
    border: 1px solid #fff;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .header {
        height: 55px;
    }
    
    .nav-text {
        display: none;
    }
    .reels-grid {
    display: grid;
    grid-template-columns: repeat(2,1fr);
    gap: 0.4rem;
    padding: 10px;
    margin-top:2em;
}
.profile-overlay{
    bottom: -50px;
}
.play-button-overlay {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 40px;
    height: 40px;
}
.video-duration{
    display: none;
}
    
    .reel-card {
        height: 200px;
    }
    .reel-thumbnail{
        border-radius: 0;
    }
    
    .profile-overlay {
        bottom: 80px;
        width: 95%;
        padding: 15px;
    }
    
    .actions-overlay {
        right: 15px;
        bottom: 120px;
    }
    
    .nav-btn {
        width: 40px;
        height: 40px;
        font-size: 20px;
    }
    
    .nav-btn.prev {
        left: 10px;
    }
    
    .nav-btn.next {
        right: 10px;
    }
}

/* Loading State */
.loading {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-size: 18px;
}

/* Verified Badge */
.verified-badge {
    color: var(--primary);
    font-size: 14px;
}
</style>
</head>

<body>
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
                <li class="nav-item active">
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
                        <span class="nav-text">MarketPlace</span>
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
<div class="main">
    <div class="reels-grid" id="reelsGrid">
        <?php foreach ($reels as $i => $reel): ?>
        <div class="reel-card" onclick="openReel(<?= $i ?>)"
             data-reel-id="<?= $reel['id'] ?>"
             data-user-id="<?= $reel['user_id'] ?>"
             data-username="<?= htmlspecialchars($reel['username']) ?>"
             data-fullname="<?= htmlspecialchars($reel['full_name']) ?>"
             data-profilepic="<?= htmlspecialchars($reel['profile_pic']) ?>"
             data-caption="<?= htmlspecialchars($reel['reel_caption'] ?? '') ?>"
             data-created="<?= $reel['created_at'] ?>"
             data-verified="<?= $reel['is_verified'] ? '1' : '0' ?>"
             data-like-count="<?= $reel['like_count'] ?>"
             data-comment-count="<?= $reel['comment_count'] ?>"
             data-video-src="uploads/posts/<?= htmlspecialchars($reel['video']) ?>">
            
            <div class="thumbnail-container">
                <img src="<?php 
                    // Use thumbnail if exists, otherwise use placeholder
                    if (!empty($reel['thumbnail'])) {
                        echo 'uploads/posts/' . htmlspecialchars($reel['thumbnail']);
                    } else {
                        echo 'assets/video-placeholder.png';
                    }
                ?>" 
                alt="Thumbnail" 
                class="reel-thumbnail"
                data-video-src="uploads/posts/<?= htmlspecialchars($reel['video']) ?>">
                
                <div class="play-button-overlay">
                    <i class="fas fa-play"></i>
                </div>
                
                <div class="video-duration" id="duration-<?= $i ?>">
                    <!-- Filled by JavaScript -->
                </div>
                
                <a href="profile.php?id=<?php echo $currentUser['id']; ?>">
                <div class="reel-user">
                    <img src="uploads/profile/<?= htmlspecialchars($reel['profile_pic']) ?>" 
                         alt="<?= htmlspecialchars($reel['full_name']) ?>" 
                         class="user-avatar-small">
                    <span class="username-small">@<?= htmlspecialchars($reel['username']) ?></span>
                </div>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($reels)): ?>
        <div style="grid-column: 1 / -1; text-align: center; padding: 100px 20px; color: #666;">
            <i class="fas fa-video" style="font-size: 60px; margin-bottom: 20px; opacity: 0.5;"></i>
            <h3>No reels yet</h3>
            <p>Be the first to upload a video!</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Watch Overlay -->
<div class="watch-overlay" id="watchOverlay">
    <button class="close-btn" onclick="closeReel()">×</button>
    <button class="nav-btn prev" onclick="prevReel()">❮</button>
    <button class="nav-btn next" onclick="nextReel()">❯</button>
    
    <div class="video-container">
        <video id="watchVideo" controls autoplay playsinline></video>
        
        <div class="profile-overlay" id="profileOverlay">
            <img src="" alt="Profile" class="profile-image" id="profileImage">
            <div class="profile-info">
                <div class="profile-name">
                    <span id="profileFullName"></span>
                    <span id="verifiedBadge" class="verified-badge" style="display: none;">
                        <i class="fas fa-check-circle"></i>
                    </span>
                </div>
                <div class="profile-username" id="profileUsername"></div>
                <div class="reel-caption" id="reelCaption"></div>
                <div class="reel-time" id="reelTime"></div>
            </div>
                <button class="follow-btn" id="followButton" onclick="toggleFollow()">
                    <i class="fas fa-user-plus"></i> Follow
                </button>
        </div>
        
        <div class="actions-overlay">
            <div class="action-item" onclick="toggleLike()">
                <div class="action-icon-large">
                    <i class="fas fa-heart-circle-check" id="likeIcon"></i>
                </div>
                <span class="action-count" id="likeCount">0</span>
            </div>
            <div class="action-item" onclick="openComments()">
                <div class="action-icon-large">
                    <i class="fas fa-comment"></i>
                </div>
                <span class="action-count" id="commentCount">0</span>
            </div>
            <div class="action-item" onclick="shareReel()">
                <div class="action-icon-large">
                    <i class="fas fa-share"></i>
                </div>
                <span class="action-count" id="shareCount">0</span>
            </div>
        </div>
    </div>
</div>

<script>
    function checkFollowStatus(userId) {
    // You would make an AJAX call here
    // For now, we'll assume not following
    isFollowing = false;
    const btn = document.getElementById('followButton');
    if (btn) {
        btn.innerHTML = '<i class="fas fa-user-plus"></i> Follow';
        btn.classList.remove('following');
    }
};

// Toggle follow
function toggleFollow() {
    const reel = reels[currentReelIndex];
    const btn = document.getElementById('followButton');
    
    if (!isFollowing) {
        // Follow user
        fetch('ajax/follow_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ user_id: reel.user_id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                isFollowing = true;
                btn.innerHTML = '<i class="fas fa-check"></i> Following';
                btn.classList.add('following');
            }
        })
        .catch(error => {
            console.error('Error following user:', error);
        });
    } else {
        // Unfollow user
        fetch('ajax/unfollow_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ user_id: reel.user_id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                isFollowing = false;
                btn.innerHTML = '<i class="fas fa-user-plus"></i> Follow';
                btn.classList.remove('following');
            }
        })
        .catch(error => {
            console.error('Error unfollowing user:', error);
        });
    }
}

// Check like status
function checkLikeStatus(postId) {
    // You would make an AJAX call here
    // For now, we'll assume not liked
    isLiked = false;
    const icon = document.getElementById('likeIcon');
    if (icon) {
        icon.classList.remove('fas', 'fa-heart');
        icon.classList.add('far', 'fa-heart');
    }
}

// Toggle like
function toggleLike() {
    const reel = reels[currentReelIndex];
    const icon = document.getElementById('likeIcon');
    const countSpan = document.getElementById('likeCount');
    let currentCount = parseInt(countSpan.textContent) || 0;
    
    if (!isLiked) {
        // Like the post
        fetch('ajax/like_post.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ post_id: reel.id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                isLiked = true;
                icon.classList.remove('far', 'fa-heart');
                icon.classList.add('fas', 'fa-heart');
                icon.style.color = '#ff4500';
                countSpan.textContent = currentCount + 1;
            }
        })
        .catch(error => {
            console.error('Error liking post:', error);
        });
    } else {
        // Unlike the post
        fetch('ajax/unlike_post.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ post_id: reel.id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                isLiked = false;
                icon.classList.remove('fas', 'fa-heart');
                icon.classList.add('far', 'fa-heart');
                icon.style.color = 'white';
                countSpan.textContent = currentCount - 1;
            }
        })
        .catch(error => {
            console.error('Error unliking post:', error);
        });
    }
}

// Open comments
function openComments() {
    const reel = reels[currentReelIndex];
    // You would open a comments modal here
    alert('Comments feature coming soon!');
}

    // Quick thumbnail capture on video load
function quickThumbnailCapture() {
    document.querySelectorAll('.reel-card').forEach(card => {
        const videoSrc = card.dataset.videoSrc;
        if (!videoSrc) return;
        
        // Create a temporary video element
        const tempVideo = document.createElement('video');
        tempVideo.crossOrigin = 'anonymous';
        tempVideo.preload = 'metadata';
        
        tempVideo.addEventListener('loadeddata', function() {
            // Create canvas
            const canvas = document.createElement('canvas');
            canvas.width = 320;
            canvas.height = 480;
            const ctx = canvas.getContext('2d');
            
            // Seek to first frame
            tempVideo.currentTime = 0.1;
            
            tempVideo.addEventListener('seeked', function() {
                // Draw to canvas
                ctx.drawImage(tempVideo, 0, 0, canvas.width, canvas.height);
                
                // Find and update thumbnail image
                const thumbnail = card.querySelector('.reel-thumbnail');
                if (thumbnail) {
                    thumbnail.src = canvas.toDataURL('image/jpeg');
                }
                
                // Clean up
                tempVideo.remove();
                canvas.remove();
            });
        });
        
        tempVideo.src = videoSrc;
    });
}

// Call this after page loads
window.addEventListener('load', quickThumbnailCapture);
// Global variables
const reels = <?= json_encode($reels) ?>;
let currentReelIndex = 0;
let isFollowing = false;
let isLiked = false;

// Format duration function
function formatDuration(seconds) {
    if (!seconds || seconds === Infinity) return '0:00';
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = Math.floor(seconds % 60);
    return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
}

// Get video duration for thumbnails
function loadVideoDurations() {
    reels.forEach((reel, index) => {
        const video = document.createElement('video');
        video.preload = 'metadata';
        video.onloadedmetadata = function() {
            const durationSpan = document.getElementById(`duration-${index}`);
            if (durationSpan) {
                durationSpan.textContent = formatDuration(video.duration);
            }
        };
        video.src = 'uploads/posts/' + reel.video;
    });
}

// Open reel in fullscreen
function openReel(index) {
    currentReelIndex = index;
    const reel = reels[index];
    
    // Update video
    const video = document.getElementById('watchVideo');
    video.src = 'uploads/posts/' + reel.video;
    video.load();
    
    // Update profile info
    document.getElementById('profileImage').src = 'uploads/profile/' + (reel.profile_pic || 'default_profile.jpg');
    document.getElementById('profileFullName').textContent = reel.full_name;
    document.getElementById('profileUsername').textContent = '@' + reel.username;
    
    // Show verified badge
    const verifiedBadge = document.getElementById('verifiedBadge');
    verifiedBadge.style.display = reel.is_verified ? 'inline-block' : 'none';
    
    // Update caption
    const caption = reel.reel_caption || 'Check out this reel!';
    document.getElementById('reelCaption').textContent = caption;
    
    // Format and update time
    const createdTime = new Date(reel.created_at);
    const now = new Date();
    const diffMs = now - createdTime;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    let timeAgo;
    if (diffMins < 1) {
        timeAgo = 'Just now';
    } else if (diffMins < 60) {
        timeAgo = `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;
    } else if (diffHours < 24) {
        timeAgo = `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
    } else if (diffDays < 7) {
        timeAgo = `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
    } else {
        timeAgo = createdTime.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }
    document.getElementById('reelTime').textContent = timeAgo;
    
    // Update counts
    document.getElementById('likeCount').textContent = reel.like_count || 0;
    document.getElementById('commentCount').textContent = reel.comment_count || 0;
    
    // Check if user is following
    checkFollowStatus(reel.user_id);
    
    // Check if user has liked
    checkLikeStatus(reel.id);
    
    // Show overlay
    document.getElementById('watchOverlay').style.display = 'block';
    document.body.style.overflow = 'hidden';
    
    // Play video
    video.play().catch(e => {
        console.log('Autoplay prevented:', e);
        // Show play button
        video.controls = true;
    });
}

// Close reel
function closeReel() {
    const video = document.getElementById('watchVideo');
    video.pause();
    video.src = '';
    
    document.getElementById('watchOverlay').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Navigation functions
function nextReel() {
    currentReelIndex = (currentReelIndex + 1) % reels.length;
    openReel(currentReelIndex);
}

function prevReel() {
    currentReelIndex = (currentReelIndex - 1 + reels.length) % reels.length;
    openReel(currentReelIndex);
}

// Check follow status

// Share reel
function shareReel() {
    const reel = reels[currentReelIndex];
    const shareUrl = window.location.origin + '/reels.php?reel=' + reel.id;
    
    if (navigator.share) {
        navigator.share({
            title: 'Check out this reel on DOOPHER!',
            text: reel.reel_caption || 'Awesome reel!',
            url: shareUrl,
        })
        .catch(error => console.log('Error sharing:', error));
    } else {
        // Fallback: Copy to clipboard
        navigator.clipboard.writeText(shareUrl)
            .then(() => alert('Link copied to clipboard!'))
            .catch(err => console.error('Copy failed:', err));
    }
}

// Keyboard navigation
document.addEventListener('keydown', function(event) {
    const overlay = document.getElementById('watchOverlay');
    if (overlay.style.display === 'block') {
        switch(event.key) {
            case 'Escape':
                closeReel();
                break;
            case 'ArrowRight':
                nextReel();
                break;
            case 'ArrowLeft':
                prevReel();
                break;
            case ' ':
                event.preventDefault();
                const video = document.getElementById('watchVideo');
                video.paused ? video.play() : video.pause();
                break;
        }
    }
});

// Swipe navigation for mobile
let touchStartX = 0;
let touchEndX = 0;

document.getElementById('watchOverlay').addEventListener('touchstart', function(e) {
    touchStartX = e.changedTouches[0].screenX;
});

document.getElementById('watchOverlay').addEventListener('touchend', function(e) {
    touchEndX = e.changedTouches[0].screenX;
    handleSwipe();
});

function handleSwipe() {
    const swipeThreshold = 50;
    const diff = touchStartX - touchEndX;
    
    if (Math.abs(diff) > swipeThreshold) {
        if (diff > 0) {
            // Swipe left - next reel
            nextReel();
        } else {
            // Swipe right - previous reel
            prevReel();
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadVideoDurations();
    
    // Add click to profile image to go to user profile
    document.getElementById('profileImage').addEventListener('click', function(e) {
        e.stopPropagation();
        const reel = reels[currentReelIndex];
        window.location.href = 'profile.php?id=' + reel.user_id;
    });
    
    document.getElementById('profileFullName').addEventListener('click', function(e) {
        e.stopPropagation();
        const reel = reels[currentReelIndex];
        window.location.href = 'profile.php?id=' + reel.user_id;
    });
});
</script>

<!-- Quick Menu Dropdown (from your other files) -->
<div class="quick-menu-dropdown" id="quickMenu" style="display: none;">
    <!-- Your quick menu content here -->
</div>
</body>
</html>