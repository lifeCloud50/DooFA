<?php
session_start();
require_once 'config/database.php';

// Example: get current user info
$currentUserId = $_SESSION['user_id'] ?? null;

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$currentUserId]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings - CLOSPHER</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --primary-color: #ff4500;
    --secondary-color: #ff8c00;
    --bg-color: #f5f5f5;
    --text-color: #333;
    --card-bg: #fff;
}

body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background-color: var(--bg-color);
    color: var(--text-color);
}

.settings-container {
    display: flex;
    min-height: 100vh;
}

/* Left side menu */
.settings-sidebar {
    width: 250px;
    background-color: var(--card-bg);
    padding: 30px 20px;
    border-right: 1px solid #ddd;
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.settings-sidebar h2 {
    font-size: 22px;
    margin-bottom: 10px;
    color: var(--primary-color);
}

.settings-sidebar p {
    font-size: 14px;
    color: #666;
    margin-bottom: 20px;
}

.settings-links {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.settings-links button {
    background: none;
    border: none;
    padding: 10px 15px;
    text-align: left;
    font-size: 16px;
    cursor: pointer;
    border-radius: 8px;
    transition: 0.2s;
}

.settings-links button:hover {
    background: var(--bg-color);
}

/* Right side content */
.settings-content {
    flex: 1;
    padding: 30px;
    background-color: var(--bg-color);
}

.setting-section {
    display: none;
}

.setting-section.active {
    display: block;
}

.setting-section h3 {
    margin-bottom: 20px;
    color: var(--primary-color);
}

.setting-section label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    font-weight: 500;
}

.setting-section input[type="text"],
.setting-section input[type="email"] {
    width: 100%;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
    margin-top: 5px;
}

.toggle-switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}

.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0;
    right: 0; bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

.toggle-switch input:checked + .slider {
    background-color: var(--primary-color);
}

.toggle-switch input:checked + .slider:before {
    transform: translateX(26px);
}

/* Responsive */
@media (max-width: 768px) {
    .settings-container {
        flex-direction: column;
    }
    .settings-sidebar {
        width: 100%;
        flex-direction: row;
        overflow-x: auto;
    }
    .settings-links button {
        flex: 1;
        white-space: nowrap;
    }
}
</style>
</head>
<body>

<div class="settings-container">
    <!-- Left Sidebar -->
    <div class="settings-sidebar">
        <div>
            <h2>CLOSPHER</h2>
            <p>Account Centers</p>
        </div>
        <div class="settings-links">
            <button data-target="profile">Profile</button>
            <button data-target="account">Account</button>
            <button data-target="privacy">Privacy</button>
            <button data-target="notifications">Notifications</button>
            <button data-target="theme">Theme</button>
        </div>
    </div>

    <!-- Right Content -->
    <div class="settings-content">
        <!-- Profile -->
        <div class="setting-section" id="profile">
            <h3>Profile Settings</h3>
            <form method="POST" enctype="multipart/form-data">
                <label>Full Name
                    <input type="text" name="full_name" value="<?php echo $user['full_name']; ?>">
                </label>
                <label>Username
                    <input type="text" name="username" value="<?php echo $user['username']; ?>">
                </label>
                <label>Email
                    <input type="email" name="email" value="<?php echo $user['email']; ?>">
                </label>
                <label>Profile Picture
                    <input type="file" name="profile_pic">
                </label>
                <button type="submit">Update Profile</button>
            </form>
        </div>

        <!-- Account -->
        <div class="setting-section" id="account">
            <h3>Account Settings</h3>
            <label>Change Password
                <input type="password" name="password" placeholder="New Password">
            </label>
            <label>Enable Two-Factor Auth
                <label class="toggle-switch">
                    <input type="checkbox">
                    <span class="slider"></span>
                </label>
            </label>
        </div>

        <!-- Privacy -->
        <div class="setting-section" id="privacy">
            <h3>Privacy Settings</h3>
            <label>Show Profile to Public
                <label class="toggle-switch">
                    <input type="checkbox" <?php echo $user['is_verified'] ? 'checked' : ''; ?>>
                    <span class="slider"></span>
                </label>
            </label>
            <label>Share Last Seen
                <label class="toggle-switch">
                    <input type="checkbox">
                    <span class="slider"></span>
                </label>
            </label>
        </div>

        <!-- Notifications -->
        <div class="setting-section" id="notifications">
            <h3>Notification Settings</h3>
            <label>Email Notifications
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="slider"></span>
                </label>
            </label>
            <label>Push Notifications
                <label class="toggle-switch">
                    <input type="checkbox">
                    <span class="slider"></span>
                </label>
            </label>
        </div>

        <!-- Theme -->
        <div class="setting-section" id="theme">
            <h3>Theme Settings</h3>
            <label>Dark Mode
                <label class="toggle-switch">
                    <input type="checkbox" id="theme-toggle">
                    <span class="slider"></span>
                </label>
            </label>
        </div>
    </div>
</div>

<script>
// Tab switching
const buttons = document.querySelectorAll('.settings-links button');
const sections = document.querySelectorAll('.setting-section');

buttons.forEach(btn => {
    btn.addEventListener('click', () => {
        sections.forEach(sec => sec.classList.remove('active'));
        document.getElementById(btn.dataset.target).classList.add('active');
    });
});

// Theme toggle
const themeToggle = document.getElementById('theme-toggle');
themeToggle.addEventListener('change', () => {
    if (themeToggle.checked) {
        document.documentElement.style.setProperty('--bg-color', '#1a1a1a');
        document.documentElement.style.setProperty('--text-color', '#f5f5f5');
        document.documentElement.style.setProperty('--card-bg', '#2c2c2c');
    } else {
        document.documentElement.style.setProperty('--bg-color', '#f5f5f5');
        document.documentElement.style.setProperty('--text-color', '#333');
        document.documentElement.style.setProperty('--card-bg', '#fff');
    }
});

// Show first section by default
document.getElementById('profile').classList.add('active');
</script>
</body>
</html>
