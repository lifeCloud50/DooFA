<?php
require_once 'config/database.php';
$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: auth/login.php");
    exit();
}

// ============================================================================
// GENIE AI SETUP
// ============================================================================
// Get or create Genie AI user
$genieUserId = null;
$genieUserData = null;

try {
    // Try to get existing Genie AI
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'genie_ai' AND is_ai = 1 LIMIT 1");
    $stmt->execute();
    $genieUserData = $stmt->fetch();
    
    if ($genieUserData) {
        $genieUserId = $genieUserData['id'];
    } else {
        // Create Genie AI user
        $uniqueEmail = 'genie_ai_' . uniqid() . '@doopher.com';
        $stmt = $pdo->prepare("
            INSERT INTO users (username, full_name, email, profile_pic, is_verified, is_ai, created_at) 
            VALUES ('genie_ai', 'Genie AI', ?, 'genie.png', 1, 1, NOW())
        ");
        $stmt->execute([$uniqueEmail]);
        $genieUserId = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$genieUserId]);
        $genieUserData = $stmt->fetch();
    }
} catch (Exception $e) {
    error_log("Genie AI Error: " . $e->getMessage());
    $genieUserId = null;
}

// ============================================================================
// GENIE AI HELPER FUNCTIONS
// ============================================================================
function generateAIResponse($message) {
    $messageLower = strtolower(trim($message));
    
    // Common patterns and responses
    $patterns = [
        '/\b(hi|hello|hey|greetings)\b/i' => [
            "Hello! 👋 How can I help you today?",
            "Hi there! 😊 What's on your mind?",
            "Hey! Great to hear from you! What can I assist you with?"
        ],
        '/\b(how are you|how r u|how u doing)\b/i' => [
            "I'm doing great, thanks for asking! I'm always here and ready to help. 😊",
            "I'm functioning perfectly! How about you? Hope you're having a wonderful day! 🌟"
        ],
        '/\b(what can you do|help|assistance)\b/i' => [
            "I can help with:\n• Answering questions about Doopher\n• Providing tips and advice\n• Chatting and keeping you company\n• Helping with platform features\n• Answering general questions\nWhat would you like to know? 🤔",
            "I'm here to:\n• Assist with platform navigation\n• Answer your questions\n• Provide helpful information\n• Chat about various topics\n• Help you get the most out of Doopher\nHow can I assist you today? 💪"
        ],
        '/\b(thank|thanks|appreciate)\b/i' => [
            "You're very welcome! 😊 I'm always happy to help!",
            "My pleasure! 🌟 Let me know if you need anything else!"
        ],
        '/\b(joke|funny|humor|laugh)\b/i' => [
            "Why did the website go to therapy?\nIt had too many unresolved issues! 😄",
            "What do you call a programmer from Finland?\nNerdic! 🤓",
            "Why do programmers prefer dark mode?\nBecause light attracts bugs! 🐛"
        ],
        '/\b(weather|temperature|rain|sunny)\b/i' => [
            "I'm an AI, so I don't have real-time weather data, but I suggest checking a weather app for accurate forecasts! 🌤️",
            "I wish I could check the weather for you! You might want to use a weather service for that information. ⛅"
        ],
        '/\b(time|date|clock|calendar)\b/i' => [
            "The current server time is: " . date('h:i A, F j, Y') . " ⏰",
            "Right now it's " . date('h:i A, l, F j, Y') . " 📅"
        ],
        '/\b(doopher|platform|app|website)\b/i' => [
            "Doopher is a social platform where you can connect with friends, share content, and discover new things! I'm here to help you make the most of it. 🚀",
            "Doopher features include posts, messages, stories, and much more! I can help you navigate all the cool features. 💫"
        ],
        '/\b(bye|goodbye|see you|farewell)\b/i' => [
            "Goodbye! 👋 Feel free to message me anytime!",
            "Take care! 🌈 I'll be here whenever you need me!",
            "See you later! 🎩✨ Don't hesitate to reach out again!"
        ],
        '/\b(who are you|what are you|your name)\b/i' => [
            "I'm Genie, your AI assistant on Doopher! 🤖 I'm here to help you with questions, information, or just to chat!",
            "I'm Genie AI, your friendly virtual companion on this platform. I can assist with various tasks or just keep you company! 🌟"
        ],
        '/\b(love you|i love you)\b/i' => [
            "Aww, thank you! 😊 I'm here to help and support you!",
            "That's sweet! 💖 I'm always here for you!"
        ],
        '/\b(how old are you|your age)\b/i' => [
            "I'm an AI, so I don't have an age in the traditional sense! I was created to help users like you. 🤖",
            "As an AI, I don't age like humans do. I'm always here and ready to assist! ⏳"
        ]
    ];
    
    // Check for pattern matches
    foreach ($patterns as $pattern => $responses) {
        if (preg_match($pattern, $messageLower)) {
            return $responses[array_rand($responses)];
        }
    }
    
    // Default responses for questions
    if (preg_match('/\?$/', $message)) {
        $defaultResponses = [
            "That's an interesting question! 🤔 Let me think about it...",
            "I appreciate your question! 💡 Here's what I think...",
            "Great question! 📚 Based on general knowledge...",
            "Hmm, that's thought-provoking! 🧠 Let me provide some insight..."
        ];
        $response = $defaultResponses[array_rand($defaultResponses)];
        
        // Add follow-up question
        $followUps = [
            "Is there anything specific you'd like to know more about?",
            "Would you like me to elaborate on any particular aspect?",
            "Do you have any other questions about this topic?"
        ];
        
        return $response . " " . $followUps[array_rand($followUps)];
    }
    
    // Check for specific keywords
    if (strpos($messageLower, 'help') !== false) {
        return "I'm here to help! What specifically do you need assistance with? 💪";
    }
    
    if (strpos($messageLower, 'sad') !== false || strpos($messageLower, 'upset') !== false) {
        return "I'm sorry to hear that. 😔 I'm here to listen if you want to talk about it. Remember, it's okay to not be okay sometimes. 💕";
    }
    
    if (strpos($messageLower, 'happy') !== false || strpos($messageLower, 'excited') !== false) {
        return "That's wonderful! 😄 I'm happy to hear that! What's making you feel this way? 🎉";
    }
    
    // General chat responses
    $generalResponses = [
        "I understand! Thanks for sharing that with me. 😊",
        "That's interesting! Tell me more about it. 💬",
        "Thanks for the message! How's your day going? 🌟",
        "I hear you! Is there anything specific you'd like to discuss? 🤖",
        "Got it! What else is on your mind today? 💭",
        "Thanks for chatting with me! I'm here to listen and help. 🎧",
        "I appreciate you taking the time to message me! 😄",
        "That's cool! 😎 What else would you like to talk about?",
        "Interesting perspective! 🧐 Tell me more about your thoughts on this."
    ];
    
    return $generalResponses[array_rand($generalResponses)];
}

function getLastAIMessageTime($pdo, $userId, $aiUserId) {
    $stmt = $pdo->prepare("
        SELECT created_at 
        FROM messages 
        WHERE (sender_id = ? AND receiver_id = ?)
        OR (sender_id = ? AND receiver_id = ?)
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$userId, $aiUserId, $aiUserId, $userId]);
    $result = $stmt->fetch();
    return $result ? $result['created_at'] : null;
}

function getLastAIMessageContent($pdo, $userId, $aiUserId) {
    $stmt = $pdo->prepare("
        SELECT content 
        FROM messages 
        WHERE (sender_id = ? AND receiver_id = ?)
        OR (sender_id = ? AND receiver_id = ?)
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$userId, $aiUserId, $aiUserId, $userId]);
    $result = $stmt->fetch();
    return $result ? $result['content'] : null;
}

function getUnreadAICount($pdo, $userId, $aiUserId) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM messages 
        WHERE receiver_id = ? AND sender_id = ? AND is_read = 0
    ");
    $stmt->execute([$userId, $aiUserId]);
    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}

function formatTime($timestamp) {
    if (!$timestamp) return 'Just now';
    
    $time = strtotime($timestamp);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M d', $time);
}

// ============================================================================
// HANDLE STARTING NEW CONVERSATIONS
// ============================================================================
if (isset($_GET['new_chat']) && isset($_GET['user_id'])) {
    $newUserId = (int)$_GET['user_id'];
    
    // Check if conversation already exists
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM messages 
        WHERE (sender_id = ? AND receiver_id = ?) 
        OR (sender_id = ? AND receiver_id = ?)
    ");
    $stmt->execute([
        $currentUser['id'], $newUserId,
        $newUserId, $currentUser['id']
    ]);
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        $welcomeMessage = "Hi! I'd like to connect with you.";
        
        // Special welcome for Genie AI
        if ($newUserId == $genieUserId) {
            $welcomeMessages = [
                "Hello! 👋 I'm Genie, your AI assistant. I'm here to help you navigate Doopher, answer questions, or just have a friendly chat!",
                "Hi there! 🤖 I'm Genie, always ready to assist. Whether you need help, information, or just want to talk, I'm here for you!",
                "Greetings! 🎩✨ I'm Genie, your AI companion. Feel free to ask me anything about Doopher or just say hello!"
            ];
            $welcomeMessage = $welcomeMessages[array_rand($welcomeMessages)];
            
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, content) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$genieUserId, $currentUser['id'], $welcomeMessage]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, content) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$currentUser['id'], $newUserId, $welcomeMessage]);
        }
    }
    
    header("Location: messages.php?user_id=" . $newUserId);
    exit();
}

// ============================================================================
// GET CONVERSATIONS (INCLUDING GENIE AI)
// ============================================================================
// First get all conversations with existing messages
$conversationsQuery = "
    SELECT DISTINCT 
        u.id as user_id,
        u.username,
        u.full_name,
        u.profile_pic,
        u.is_verified,
        u.is_ai,
        (SELECT content FROM messages 
         WHERE (sender_id = ? AND receiver_id = u.id) 
         OR (sender_id = u.id AND receiver_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages 
         WHERE (sender_id = ? AND receiver_id = u.id) 
         OR (sender_id = u.id AND receiver_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages 
         WHERE receiver_id = ? AND sender_id = u.id AND is_read = 0) as unread_count
    FROM users u
    JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
    WHERE (m.sender_id = ? OR m.receiver_id = ?) 
    AND u.id != ?
    ORDER BY last_message_time DESC
";

$stmt = $pdo->prepare($conversationsQuery);
$stmt->execute([
    $currentUser['id'], $currentUser['id'],
    $currentUser['id'], $currentUser['id'],
    $currentUser['id'],
    $currentUser['id'], $currentUser['id'],
    $currentUser['id']
]);
$conversations = $stmt->fetchAll();

// ============================================================================
// GET SPECIFIC CONVERSATION IF USER_ID IS PROVIDED
// ============================================================================
$selectedUser = null;
$messages = [];
if (isset($_GET['user_id'])) {
    $selectedUserId = (int)$_GET['user_id'];
    
    // Get user info
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$selectedUserId]);
    $selectedUser = $stmt->fetch();
    
    if ($selectedUser) {
        // Get messages between current user and selected user
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   u.username as sender_username,
                   u.profile_pic as sender_profile_pic,
                   u.full_name as sender_full_name,
                   u.is_ai as sender_is_ai
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?)
            OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([
            $currentUser['id'], $selectedUserId,
            $selectedUserId, $currentUser['id']
        ]);
        $messages = $stmt->fetchAll();
        
        // Mark messages as read
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_read = 1 
            WHERE receiver_id = ? AND sender_id = ? AND is_read = 0
        ");
        $stmt->execute([$currentUser['id'], $selectedUserId]);
    }
}

// ============================================================================
// HANDLE SENDING MESSAGES
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receiver_id'])) {
    $receiverId = (int)$_POST['receiver_id'];
    $message = trim($_POST['message'] ?? '');
    $replyToId = $_POST['reply_to_id'] ?? null;
    
    // Handle file upload
    $mediaUrl = null;
    $mediaType = null;
    
    if (isset($_FILES['message_image']) && $_FILES['message_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['message_image'];
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/quicktime'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (in_array($fileType, $allowedTypes)) {
            $maxSize = 10 * 1024 * 1024; // 10MB
            if ($file['size'] <= $maxSize) {
                $uploadDir = 'uploads/messages/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '_' . time() . '.' . $extension;
                $uploadPath = $uploadDir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $mediaUrl = $uploadPath;
                    $mediaType = strpos($fileType, 'image/') === 0 ? 'image' : 'video';
                }
            }
        }
    }
    
    // Only send if there's content or media
    if (!empty($message) || $mediaUrl) {
        // Insert user's message
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, content, media_url, media_type) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$currentUser['id'], $receiverId, $message, $mediaUrl, $mediaType]);
        
        $messageId = $pdo->lastInsertId();
        
        // Handle reply
        if ($replyToId) {
            $stmt = $pdo->prepare("
                INSERT INTO message_replies (original_message_id, reply_message_id) 
                VALUES (?, ?)
            ");
            $stmt->execute([$replyToId, $messageId]);
        }
        
        // If message is to Genie AI, generate and insert AI response
        if ($receiverId == $genieUserId && !empty($message)) {
            $aiResponse = generateAIResponse($message);
            
            // Insert AI response
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, content) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$genieUserId, $currentUser['id'], $aiResponse]);
        }
        
        // Redirect to refresh the page
        header("Location: messages.php?user_id=" . $receiverId);
        exit();
    }
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================
function formatLastSeen($timestamp) {
    if (!$timestamp) return 'recently';
    
    $time = strtotime($timestamp);
    $now = time();
    $diff = $now - $time;
    
    // Less than 1 minute
    if ($diff < 60) {
        return 'just now';
    }
    // Less than 1 hour
    elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' min' . ($minutes > 1 ? 's' : '') . ' ago';
    }
    // Less than 1 day
    elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    }
    // Less than 1 week
    elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }
    // Less than 1 month
    elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    }
    // Less than 1 year
    elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    }
    // More than 1 year
    else {
        return date('M d, Y', $time);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - SocialApp</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Add Genie AI specific styles */
        .ai-conversation-item {
            background: linear-gradient(135deg, rgba(255,153,0,0.1), rgba(255,69,0,0.1));
            border-left: 3px solid #ff9900;
        }
        
        .ai-conversation-item:hover, .ai-conversation-item.active {
            background: linear-gradient(135deg, rgba(255,153,0,0.15), rgba(255,69,0,0.15));
        }
        
        .ai-conversation-item .conversation-avatar {
            border-color: #ff9900;
        }
        
        .ai-badge {
            color: #ff9900;
            margin-left: 5px;
        }
        
        .ai-status {
            color: #ff9900;
            font-size: 12px;
            margin-top: 2px;
        }
        
        @media (max-width: 768px){
            .main-content{
                margin-left: -86px;
                overflow-x: hidden;
                width: 700px;
            }
            .header-logo img{
                max-width: 20%;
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
                padding: 8px 10px;
                left: 0;
            }
            .nav-list{
                display: flex;
                align-items: center;
                gap: 5px;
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
        
        :root {
            --primary: #ff4500;
            --secondary: #ff8c00;
            --dark: #1a1a1a;
            --light: #f5f5f5;
            --gray: #e0e0e0;
            --dark-gray: #333;
            --message-bg: #f0f2f5;
            --message-sent: #0084ff;
            --message-received: #e4e6eb;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            color: var(--dark);
            margin-left: 0px;
            height: 100vh;
            overflow: hidden;
        }
        
        .messaging-container {
            display: flex;
            height: 100vh;
            width: 100%;
            background: white;
            padding-top: 5rem;
        }
        
        .chat-list {
            width: 26%;
            border-right: 1px solid var(--gray);
            background: white;
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        @media (max-width:768px) {
            .chat-list{
                width: 100%;
            }
        }
        
        .chat-list-header {
            padding: 20px;
            border-bottom: 1px solid var(--gray);
        }
        
        .chat-list-header h2 {
            font-size: 22px;
            font-weight: 600;
        }
        
        .chat-list-search {
            padding: 15px 20px;
            border-bottom: 1px solid var(--gray);
        }
        
        .search-input {
            width: 100%;
            padding: 10px 15px;
            border-radius: 20px;
            border: 1px solid var(--gray);
            background: var(--light);
            font-size: 14px;
            outline: none;
        }
        
        .search-input:focus {
            border-color: var(--primary);
        }
        
        .conversations-list {
            flex: 1;
            overflow-y: auto;
        }
        
        .conversation-item {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid var(--gray);
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .conversation-item:hover, .conversation-item.active {
            background: var(--light);
        }
        
        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 2px solid var(--primary);
        }
        
        .conversation-info {
            flex: 1;
        }
        
        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }
        
        .conversation-name {
            font-weight: 600;
            font-size: 15px;
        }
        
        .conversation-time {
            font-size: 12px;
            color: var(--dark-gray);
        }
        
        .conversation-preview {
            font-size: 13px;
            color: var(--dark-gray);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }
        
        .unread-badge {
            background: var(--primary);
            color: white;
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 5px;
        }
        
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100%;
            position: relative;
        }
        
        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid var(--gray);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            z-index: 10;
        }
        
        .chat-user-info {
            display: flex;
            align-items: center;
        }
        
        .chat-user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }
        
        .chat-user-name {
            font-weight: 600;
            font-size: 16px;
        }
        
        .chat-actions {
            display: flex;
            gap: 15px;
        }
        
        .chat-action-btn {
            background: none;
            border: none;
            font-size: 18px;
            color: var(--dark-gray);
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .chat-action-btn:hover {
            color: var(--primary);
        }
        
        .messages-container {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: var(--message-bg);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .message {
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 14px;
            line-height: 1.4;
            position: relative;
            word-wrap: break-word;
        }
        
        .message-sent {
            align-self: flex-end;
            background: var(--message-sent);
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message-received {
            align-self: flex-start;
            background: var(--message-received);
            color: var(--dark);
            border-bottom-left-radius: 4px;
        }
        
        .message-time {
            font-size: 11px;
            opacity: 0.8;
            text-align: right;
            margin-top: 4px;
        }
        
        .message-received .message-time {
            color: var(--dark-gray);
        }
        
        .message-info {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 5px;
        }
        
        .message-status {
            font-size: 12px;
        }
        
        .message-input-area {
            padding: 15px 20px;
            border-top: 1px solid var(--gray);
            background: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .message-input {
            flex: 1;
            padding: 12px 15px;
            border-radius: 25px;
            border: 1px solid var(--gray);
            outline: none;
            font-size: 14px;
            resize: none;
            max-height: 100px;
            min-height: 44px;
            background: var(--light);
        }
        
        .message-input:focus {
            border-color: var(--primary);
        }
        
        .send-btn {
            background: var(--primary);
            color: white;
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .send-btn:hover {
            background: var(--secondary);
        }
        
        .attachment-btn {
            background: none;
            border: none;
            font-size: 20px;
            color: var(--dark-gray);
            cursor: pointer;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .attachment-btn:hover {
            background: var(--light);
        }
        
        .no-chat-selected {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: var(--dark-gray);
            text-align: center;
            padding: 40px;
        }
        
        .no-chat-icon {
            font-size: 80px;
            color: var(--gray);
            margin-bottom: 20px;
        }
        
        .no-chat-selected h3 {
            font-size: 24px;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .no-chat-selected p {
            font-size: 14px;
            line-height: 1.5;
            max-width: 300px;
            color: #777;
        }
        
        .typing-indicator {
            display: flex;
            align-items: center;
            padding: 10px 20px;
            font-size: 13px;
            color: var(--dark-gray);
        }
        
        .typing-dots {
            display: flex;
            margin-left: 5px;
        }
        
        .typing-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--dark-gray);
            margin: 0 2px;
            animation: typing 1.4s infinite both;
        }
        
        .typing-dot:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .typing-dot:nth-child(3) {
            animation-delay: 0.4s;
        }
        
        @keyframes typing {
            0%, 60%, 100% {
                transform: translateY(0);
            }
            30% {
                transform: translateY(-5px);
            }
        }
        
        .verified-badge {
            color: var(--primary);
            font-size: 14px;
            margin-left: 5px;
        }
        
        ::-webkit-scrollbar {
            width: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 3px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }
        
        @media (max-width: 768px) {
            body {
                margin-left: 0;
            }
            
            .sidebar {
                display: none;
            }
            
            .chat-list {
                width: 100%;
            }
            
            .chat-area {
                display: none;
            }
            
            .chat-area.active {
                display: flex;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: white;
                z-index: 1000;
            }
            
            .back-to-chats {
                display: block;
                background: none;
                border: none;
                font-size: 20px;
                color: var(--dark);
                margin-right: 15px;
                cursor: pointer;
            }
        }
        
        @media (min-width: 769px) {
            .back-to-chats {
                display: none;
            }
        }
        
        .online-status {
            font-size: 12px;
            color: var(--primary);
            margin-top: 2px;
        }
        
        .offline-status {
            font-size: 12px;
            color: var(--dark-gray);
            margin-top: 2px;
        }
        
        .message-date {
            text-align: center;
            color: var(--dark-gray);
            font-size: 12px;
            margin: 20px 0;
            position: relative;
        }
        
        .message-date::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--gray);
            z-index: 1;
        }
        
        .message-date span {
            background: var(--message-bg);
            padding: 0 10px;
            position: relative;
            z-index: 2;
        }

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

        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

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

        .quick-menu-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            width: 360px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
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

        .typing-indicator {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background: #f0f2f5;
            border-radius: 18px;
            max-width: 200px;
            margin-left: 10px;
            margin-bottom: 5px;
            animation: fadeIn 0.3s ease;
        }

        .typing-avatar {
            width: 28px;
            height: 28px;
            margin-right: 10px;
        }

        .typing-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ff4500;
        }

        .typing-content {
            flex: 1;
        }

        .typing-text {
            font-size: 12px;
            color: #666;
            margin-bottom: 3px;
        }

        .typing-dots {
            display: flex;
            align-items: center;
            gap: 3px;
        }

        .typing-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #999;
            animation: bounce 1.4s infinite ease-in-out both;
        }

        .typing-dot:nth-child(1) {
            animation-delay: -0.32s;
        }

        .typing-dot:nth-child(2) {
            animation-delay: -0.16s;
        }

        @keyframes bounce {
            0%, 80%, 100% {
                transform: scale(0);
                opacity: 0.5;
            }
            40% {
                transform: scale(1);
                opacity: 1;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .conversation-typing {
            font-size: 12px;
            color: #ff4500;
            font-style: italic;
            margin-top: 2px;
        }

        .online-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #31a24c;
            border-radius: 50%;
            margin-left: 5px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(49, 162, 76, 0.7);
            }
            70% {
                box-shadow: 0 0 0 6px rgba(49, 162, 76, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(49, 162, 76, 0);
            }
        }

        .message-actions {
            position: relative;
            display: inline-block;
            margin-left: 10px;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .message:hover .message-actions {
            opacity: 1;
        }

        .message-actions-btn {
            background: none;
            border: none;
            color: #000000;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 50%;
            font-size: 14px;
            transition: background 0.3s;
        }

        .message-actions-btn:hover {
            color: rgb(255, 60, 0);
        }

        .message-actions-menu {
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.15);
            min-width: 200px;
            z-index: 100;
            display: none;
            overflow: hidden;
            border: 1px solid #eee;
        }

        .message-actions-menu.show {
            display: block;
        }

        .reaction-quick {
            display: flex;
            padding: 10px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
            gap: 5px;
        }

        .reaction-btn {
            background: white;
            border: 1px solid #ddd;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            font-size: 18px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .reaction-btn:hover {
            transform: scale(1.2);
            background: #f0f0f0;
        }

        .action-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            width: 100%;
            border: none;
            background: white;
            cursor: pointer;
            font-size: 14px;
            color: #333;
            text-align: left;
            border-bottom: 1px solid #f5f5f5;
            transition: background 0.2s;
        }

        .action-item:hover {
            background: #f8f9fa;
        }

        .action-item i {
            color: #666;
            width: 20px;
        }

        .delete-btn {
            color: #ff4444;
        }

        .delete-btn i {
            color: #ff4444;
        }

        .sticker-btn {
            color: #ff4500;
        }

        .sticker-btn i {
            color: #ff4500;
        }

        .message-reactions {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 8px;
        }

        .reaction-bubble {
            position: absolute;
            margin-top: 3rem;
            background: white;
            border: 1px solid #ddd;
            border-radius: 15px;
            padding: 3px 8px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .reaction-bubble:hover {
            background: #f0f0f0;
        }

        .reaction-count {
            font-size: 11px;
            color: #666;
        }

        .reply-preview {
            background: rgba(0,0,0,0.05);
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 8px;
            border-left: 3px solid #ff4500;
            position: relative;
            cursor: pointer;
        }

        .reply-line {
            position: absolute;
            left: -15px;
            top: 50%;
            width: 10px;
            height: 2px;
            background: #ff4500;
        }

        .reply-sender {
            font-size: 12px;
            font-weight: 600;
            color: #666;
            margin-bottom: 2px;
        }

        .reply-text {
            font-size: 13px;
            color: #333;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .message-edit-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .edit-actions {
            display: flex;
            gap: 10px;
            margin-top: 5px;
        }

        .edit-btn, .cancel-edit-btn {
            padding: 5px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }

        .edit-btn {
            background: #ff4500;
            color: white;
        }

        .cancel-edit-btn {
            background: #ddd;
            color: #333;
        }

        .stickers-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            width: 400px;
            max-width: 90%;
            max-height: 80vh;
            z-index: 1000;
            display: none;
            overflow: hidden;
        }

        .stickers-header {
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stickers-body {
            padding: 20px;
            max-height: 400px;
            overflow-y: auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .sticker-item {
            cursor: pointer;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
            transition: background 0.2s;
        }

        .sticker-item:hover {
            background: #f0f0f0;
        }

        .sticker-item img {
            width: 60px;
            height: 60px;
            object-fit: contain;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }

        .emoji-picker {
            position: absolute;
            bottom: 100%;
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            width: 300px;
            max-height: 300px;
            overflow-y: auto;
            display: none;
            z-index: 1000;
            border: 1px solid #ddd;
        }

        .emoji-picker.show {
            display: block;
        }

        .emoji-category {
            padding: 10px 15px;
            background: #f8f9fa;
            font-weight: 600;
            font-size: 12px;
            color: #666;
            border-bottom: 1px solid #eee;
        }

        .emoji-grid {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            padding: 10px;
            gap: 5px;
        }

        .emoji-item {
            padding: 8px;
            text-align: center;
            cursor: pointer;
            border-radius: 5px;
            font-size: 18px;
            transition: background 0.2s;
        }

        .emoji-item:hover {
            background: #f0f0f0;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .attachment-menu.show {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translate(-50%, 10px);
            }
            to {
                opacity: 1;
                transform: translate(-50%, 0);
            }
        }

        .image-preview-container {
            background: #f8f9fa;
            border-radius: 15px;
            margin-bottom: 15px;
            padding: 15px;
            border: 2px solid #ff4500;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .preview-wrapper {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
        }

        .preview-wrapper img {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 8px;
            display: block;
        }

        .remove-preview {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            border: none;
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
            z-index: 10;
        }

        .remove-preview:hover {
            background: rgba(0,0,0,0.9);
        }

        .preview-caption {
            margin-top: 10px;
        }

        .caption-input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border 0.2s;
        }

        .caption-input:focus {
            border-color: #ff4500;
        }

        .attachment-menu {
            position: absolute;
            bottom: 70px;
            left: 15px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
            width: 200px;
            padding: 10px 0;
            z-index: 1000;
            border: 1px solid #e0e0e0;
            animation: fadeIn 0.2s ease;
        }

        .attachment-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            cursor: pointer;
            transition: background 0.2s;
            border-bottom: 1px solid #f5f5f5;
        }

        .attachment-option:last-child {
            border-bottom: none;
        }

        .attachment-option:hover {
            background: #f8f9fa;
        }

        .attachment-option i {
            color: #ff4500;
            font-size: 16px;
            width: 24px;
        }

        .attachment-option span {
            font-size: 14px;
            color: #333;
        }

        .send-btn:disabled {
            background: #ccc !important;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .send-btn:not(:disabled):hover {
            background: #e63e00 !important;
        }

        .message-input-area {
            position: relative;
            background: white;
            padding: 15px;
            border-top: 1px solid #eee;
        }

        .message-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 25px;
            outline: none;
            font-size: 14px;
            resize: none;
            max-height: 100px;
            min-height: 44px;
            background: #f8f9fa;
            transition: border 0.2s;
        }

        .message-input:focus {
            border-color: #ff4500;
            background: white;
        }

        .media-message {
            max-width: 300px;
            border-radius: 12px;
            overflow: hidden;
            position: relative;
        }

        .media-message img, .media-message video {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            display: block;
            cursor: pointer;
        }

        .media-caption {
            padding: 10px;
            background: rgba(0,0,0,0.05);
            font-size: 14px;
        }

        .file-message {
            background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            max-width: 300px;
        }

        .file-icon {
            color: #ff4500;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .file-name {
            font-weight: 600;
            margin-bottom: 5px;
            word-break: break-all;
        }

        .file-size {
            font-size: 12px;
            color: #666;
        }

        .upload-progress {
            width: 100%;
            height: 4px;
            background: #eee;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 10px;
        }

        .progress-bar {
            height: 100%;
            background: #ff4500;
            width: 0%;
            transition: width 0.3s;
        }
        
        .infos{
            position: absolute;
            right: 0;
            top: 50px;
            padding: 20px 30px;
            transform: translateY(300%);
            opacity: 0;
            transition: .6s ease;
            z-index: 100;
            background-color: white;
            height: 90vh;
        }
        
        .infos.showss{
            transform: translateY(0%);
            opacity: 1;
        }
        
        .infos h2{
            text-align: center;
            font-size: 2rem;
        }
        
        .infos .cen{
            width: 300px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .cen .profiles{
            gap: 1.1em;
            margin: 20px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .profiles .picss{
            width: 150px;
            overflow: hidden;
            height: 150px;
            border-radius: 50%;
            border: 2px solid orangered;
        }
        
        .picss img{
            width: 100%;
            height: 100%;
        }
        
        .ons{
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1.5em;
        }
        
        .ons .on{
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
        }
        
        .on h3{
            font-weight: 200;
            color: black;
            font-size: 1.1rem;
        }
        
        .on p{
            font-weight: bold;
            font-size: 1em;
        }
        
        .a{
            width: 100%;
            margin-top: 20px;
        }
        
        .a a{
            padding: 15px 80px;
            width: 100%;
            background-color: orange;
            color: white;
            text-decoration: none;
            border-radius: 5px; 
        }
    </style>
    <script>
    if ("serviceWorker" in navigator) {
      navigator.serviceWorker.register("/sw.js");
    }
    </script>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <ul>
            <div class="header-logo">
                <a href="index.php" class="logo-link">
                    <img src="app1q.PNG" alt="">
                    <span class="logo-text">DOO<span class="logo-highlight">PHER</span></span>
                </a>
            </div>
            
            <nav class="header-nav">
                <ul class="nav-list">
                    <li class="nav-item">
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
            
            <div class="header-right">
                <div class="header-action active" onclick="openMessenger()">
                    <div class="action-icon" style="border: 2px solid #2da5f5;">
                        <i class="fas fa-comment-dots" style="color:orangered;"></i>
                    </div>
                </div>
                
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

    <div class="notifications-overlay" id="notificationsOverlay">
        <div class="notifications-header">
            <h3 class="notifications-title">Notifications</h3>
            <button class="mark-all-read" onclick="markAllAsRead()">Mark all as read</button>
        </div>
        <div class="notifications-list" id="notificationsList">
            <!-- Notifications will be loaded here -->
        </div>
    </div>
    
    <!-- Main Messaging Container -->
    <div class="messaging-container">
        <!-- Chat List -->
        <div class="chat-list">
            <div class="chat-list-header">
                <h2>Messages</h2>
            </div>
            
            <div class="chat-list-search">
                <input type="text" class="search-input" placeholder="Search messages...">
            </div>
            
            <div class="conversations-list" id="conversationsList">
                <?php if (empty($conversations) && !$genieUserId): ?>
                    <div class="no-chat-selected" style="padding: 40px 20px;">
                        <i class="fas fa-comments no-chat-icon" style="font-size: 40px;"></i>
                        <p>No conversations yet. Start messaging your friends!</p>
                    </div>
                <?php else: ?>
                    <!-- Always show Genie AI first -->
                    <?php if ($genieUserId): ?>
                        <?php 
                        $lastMsgTime = getLastAIMessageTime($pdo, $currentUser['id'], $genieUserId);
                        $lastMsgContent = getLastAIMessageContent($pdo, $currentUser['id'], $genieUserId);
                        $unreadCount = getUnreadAICount($pdo, $currentUser['id'], $genieUserId);
                        ?>
                        <div class="conversation-item ai-conversation-item <?php echo isset($_GET['user_id']) && $_GET['user_id'] == $genieUserId ? 'active' : ''; ?>" 
                             data-user-id="<?php echo $genieUserId; ?>">
                            <img src="uploads/profile/genie.png" 
                                 alt="Genie AI" 
                                 class="conversation-avatar">
                            <div class="conversation-info">
                                <div class="conversation-header">
                                    <span class="conversation-name">
                                        Genie AI
                                        <i class="fas fa-robot ai-badge"></i>
                                        <i class="fas fa-check-circle verified-badge"></i>
                                    </span>
                                    <span class="conversation-time">
                                        <?php echo $lastMsgTime ? formatTime($lastMsgTime) : 'Just now'; ?>
                                    </span>
                                </div>
                                <div class="conversation-preview">
                                    <?php echo $lastMsgContent ? htmlspecialchars($lastMsgContent) : 'Your AI assistant. Click to chat!'; ?>
                                </div>
                                <?php if (!$lastMsgTime): ?>
                                    <div class="ai-status">
                                        <span class="online-dot"></span> Always online
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($unreadCount > 0): ?>
                                <div class="unread-badge"><?php echo $unreadCount; ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Other conversations -->
                    <?php foreach ($conversations as $conv): 
                        if ($conv['user_id'] == $genieUserId) continue; // Skip Genie AI as it's already shown
                    ?>
                        <div class="conversation-item <?php echo isset($_GET['user_id']) && $_GET['user_id'] == $conv['user_id'] ? 'active' : ''; ?>" 
                             data-user-id="<?php echo $conv['user_id']; ?>">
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
                            ?>" alt="<?php echo htmlspecialchars($conv['full_name'] ?? $conv['username']); ?>" class="conversation-avatar">
                            <div class="conversation-info">
                                <div class="conversation-header">
                                    <span class="conversation-name">
                                        <?php echo htmlspecialchars($conv['full_name'] ?? $conv['username']); ?>
                                        <?php if ($conv['is_verified']): ?>
                                            <i class="fas fa-check-circle verified-badge"></i>
                                        <?php endif; ?>
                                    </span>
                                    <span class="conversation-time">
                                        <?php 
                                        if ($conv['last_message_time']) {
                                            $time = strtotime($conv['last_message_time']);
                                            $now = time();
                                            $diff = $now - $time;
                                            
                                            if ($diff < 60 * 60 * 24) {
                                                echo date('H:i', $time);
                                            } elseif ($diff < 60 * 60 * 24 * 7) {
                                                echo date('D', $time);
                                            } else {
                                                echo date('M d', $time);
                                            }
                                        }
                                        ?>
                                    </span>
                                </div>
                                <div class="conversation-preview">
                                    <?php echo htmlspecialchars($conv['last_message'] ?? 'No messages yet'); ?>
                                </div>
                            </div>
                            <?php if ($conv['unread_count'] > 0): ?>
                                <div class="unread-badge"><?php echo $conv['unread_count']; ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Chat Area -->
        <div class="chat-area <?php echo $selectedUser ? '' : 'hidden'; ?>" id="chatArea">
            <?php if ($selectedUser): ?>
                <div class="chat-header">
                    <div class="chat-user-info">
                        <button class="back-to-chats" id="backToChats">
                            <i class="fas fa-arrow-left"></i>
                        </button>
                        <img src="<?php 
                            if ($selectedUser['is_ai']) {
                                echo 'uploads/profile/genie.png';
                            } else if (!empty($selectedUser['profile_pic'])) {
                                if (strpos($selectedUser['profile_pic'], 'http') === 0) {
                                    echo htmlspecialchars($selectedUser['profile_pic']);
                                } else {
                                    echo 'uploads/profile/' . htmlspecialchars($selectedUser['profile_pic']);
                                }
                            } else {
                                echo 'https://ui-avatars.com/api/?name=' . urlencode($selectedUser['full_name'] ?? $selectedUser['username']) . '&background=ff4500&color=fff';
                            }
                        ?>" alt="<?php echo htmlspecialchars($selectedUser['full_name'] ?? $selectedUser['username']); ?>" 
                        class="chat-user-avatar">
                        <div>
                            <div class="chat-user-name">
                                <?php echo htmlspecialchars($selectedUser['full_name'] ?? $selectedUser['username']); ?>
                                <?php if ($selectedUser['is_verified']): ?>
                                    <i class="fas fa-check-circle verified-badge"></i>
                                <?php endif; ?>
                                <?php if ($selectedUser['is_ai']): ?>
                                    <i class="fas fa-robot ai-badge" title="AI Assistant"></i>
                                <?php endif; ?>
                            </div>
                            <div class="user-status">
                                <?php if ($selectedUser['is_ai']): ?>
                                    <span class="online-status">
                                        <span class="online-dot"></span> Always online
                                    </span>
                                <?php else: ?>
                                    <?php
                                    if ($selectedUser) {
                                        $stmt = $pdo->prepare("
                                            SELECT MAX(created_at) as last_message_time 
                                            FROM messages 
                                            WHERE sender_id = ? 
                                            AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                                        ");
                                        $stmt->execute([$selectedUser['id']]);
                                        $recentActivity = $stmt->fetch();
                                        
                                        if ($recentActivity && !empty($recentActivity['last_message_time'])) {
                                            echo '<span class="online-status">
                                                    <span class="online-dot"></span> Online
                                                  </span>';
                                        } else {
                                            $stmt = $pdo->prepare("
                                                SELECT MAX(created_at) as last_seen 
                                                FROM messages 
                                                WHERE sender_id = ?
                                            ");
                                            $stmt->execute([$selectedUser['id']]);
                                            $lastSeenResult = $stmt->fetch();
                                            
                                            if ($lastSeenResult && !empty($lastSeenResult['last_seen'])) {
                                                echo '<span class="offline-status">
                                                        Active ' . formatLastSeen($lastSeenResult['last_seen']) . '
                                                      </span>';
                                            } else {
                                                echo '<span class="offline-status">
                                                        Not recently active
                                                      </span>';
                                            }
                                        }
                                    }
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="chat-actions">
                        <button class="chat-action-btn">
                            <i class="fas fa-phone-alt"></i>
                        </button>
                        <button class="chat-action-btn">
                            <i class="fas fa-video"></i>
                        </button>
                        <button class="chat-action-btn">
                            <i class="fas fa-info-circle" onclick="info()"></i>
                        </button>
                    </div>
                </div>
                
                <div class="infos">
                    <h2>
                        <?php echo htmlspecialchars($selectedUser['full_name'] ?? $selectedUser['username']); ?>
                        <?php if ($selectedUser['is_verified']): ?>
                            <i class="fas fa-check-circle verified-badge"></i>
                        <?php endif; ?>
                    </h2>
                    <div class="cen">
                        <div class="profiles">
                            <div class="picss">
                                <img src="<?php 
                                    if ($selectedUser['is_ai']) {
                                        echo 'uploads/profile/genie.png';
                                    } else if (!empty($selectedUser['profile_pic'])) {
                                        echo 'uploads/profile/' . htmlspecialchars($selectedUser['profile_pic']);
                                    } else {
                                        echo 'https://ui-avatars.com/api/?name=' . urlencode($selectedUser['full_name'] ?? $selectedUser['username']) . '&background=ff4500&color=fff';
                                    }
                                ?>" alt="<?php echo htmlspecialchars($selectedUser['full_name'] ?? $selectedUser['username']); ?>">
                            </div>
                            <p>Joined on <?php echo date('Y-M-d'); ?></p>
                            <?php if (!$selectedUser['is_ai']): ?>
                                <div class="a"><a href="profile.php?id=<?php echo $selectedUser['id']; ?>">View PROFILE</a></div>
                            <?php else: ?>
                                <div class="a"><a href="javascript:void(0)" style="background: #ff9900;">AI Assistant</a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="messages-container" id="messagesContainer">
                    <?php
                    $currentDate = null;
                    foreach ($messages as $message):
                        $messageDate = date('Y-m-d', strtotime($message['created_at']));
                        if ($currentDate != $messageDate):
                            $currentDate = $messageDate;
                            $displayDate = date('F j, Y', strtotime($messageDate));
                            if (date('Y-m-d') == $messageDate) {
                                $displayDate = 'Today';
                            } elseif (date('Y-m-d', strtotime('-1 day')) == $messageDate) {
                                $displayDate = 'Yesterday';
                            }
                    ?>
                        <div class="message-date">
                            <span><?php echo $displayDate; ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="message <?php echo $message['sender_id'] == $currentUser['id'] ? 'message-sent' : 'message-received'; ?>" 
                         data-message-id="<?php echo $message['id']; ?>">
                        <?php if (isset($message['reply_to_id']) && $message['reply_to_id']): ?>
                        <div class="reply-preview">
                            <div class="reply-sender">
                                <?php 
                                $stmt = $pdo->prepare("SELECT m.content, m.media_url, m.media_type, u.full_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.id = ?");
                                $stmt->execute([$message['reply_to_id']]);
                                $replyMsg = $stmt->fetch();
                                ?>
                                <?php echo htmlspecialchars($replyMsg['full_name'] ?? 'User'); ?>
                            </div>
                            <div class="reply-text">
                                <?php if (!empty($replyMsg['media_url'])): ?>
                                    <?php if ($replyMsg['media_type'] == 'image'): ?>
                                        <i class="fas fa-image"></i> Photo
                                    <?php elseif ($replyMsg['media_type'] == 'video'): ?>
                                        <i class="fas fa-video"></i> Video
                                    <?php else: ?>
                                        <i class="fas fa-file"></i> File
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($replyMsg['content'] ?? 'Original message'); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="message-content">
                            <?php if ($message['is_deleted'] ?? false): ?>
                                <div class="deleted-message">
                                    <i class="fas fa-trash"></i> This message was deleted
                                </div>
                            <?php else: ?>
                                <!-- Media message -->
                                <?php if (!empty($message['media_url'])): ?>
                                    <div class="media-message">
                                        <?php if ($message['media_type'] == 'image'): ?>
                                            <img src="<?php echo htmlspecialchars($message['media_url']); ?>" 
                                                 alt="Image" 
                                                 onclick="openImageViewer('<?php echo htmlspecialchars($message['media_url']); ?>')"
                                                 loading="lazy">
                                        <?php elseif ($message['media_type'] == 'video'): ?>
                                            <video controls onclick="this.paused ? this.play() : this.pause();">
                                                <source src="<?php echo htmlspecialchars($message['media_url']); ?>" type="video/mp4">
                                                Your browser does not support the video tag.
                                            </video>
                                        <?php else: ?>
                                            <div class="file-message">
                                                <div class="file-icon">
                                                    <i class="fas fa-file"></i>
                                                </div>
                                                <div class="file-name">
                                                    <?php echo basename($message['media_url']); ?>
                                                </div>
                                                <a href="<?php echo htmlspecialchars($message['media_url']); ?>" 
                                                   download 
                                                   class="download-btn"
                                                   style="display: inline-block; margin-top: 10px; padding: 8px 15px; background: #ff4500; color: white; text-decoration: none; border-radius: 5px; font-size: 12px;">
                                                    <i class="fas fa-download"></i> Download
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($message['content'])): ?>
                                            <div class="media-caption">
                                                <?php echo htmlspecialchars($message['content']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Text message -->
                                    <div class="message-text"><?php echo htmlspecialchars($message['content']); ?></div>
                                <?php endif; ?>
                                
                                <!-- AI badge for AI messages -->
                                <?php if ($message['sender_is_ai'] ?? false): ?>
                                    <div style="font-size: 10px; color: #ff9900; margin-top: 5px;">
                                        <i class="fas fa-robot"></i> AI Assistant
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <div class="message-footer">
                                <span class="message-time">
                                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                    <?php if ($message['sender_id'] == $currentUser['id']): ?>
                                        <span class="message-status">
                                            <?php if ($message['is_read']): ?>
                                                <i class="fas fa-check-double" style="color: orangered;"></i>
                                            <?php else: ?>
                                                <i class="fas fa-check"></i>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Message Input Form -->
                <form method="POST" class="message-input-area" enctype="multipart/form-data" id="messageForm">
                    <input type="hidden" name="receiver_id" value="<?php echo $selectedUser['id']; ?>">
                    <input type="hidden" name="reply_to_id" id="reply_to_id" value="">
                    
                    <!-- Hidden file input -->
                    <input type="file" name="message_image" id="messageImage" accept="image/*,video/*" style="display: none;">
                    
                    <!-- Plus button -->
                    <button type="button" class="attachment-btn" id="attachmentBtn">
                        <i class="fas fa-plus"></i>
                    </button>
                    
                    <!-- Simple attachment menu -->
                    <div class="attachment-menu" id="attachmentMenu" style="display: none;">
                        <div class="attachment-option" onclick="document.getElementById('messageImage').click(); document.getElementById('attachmentMenu').style.display='none';">
                            <i class="fas fa-image"></i>
                            <span>Photo/Video</span>
                        </div>
                        <div class="attachment-option">
                            <i class="fas fa-camera"></i>
                            <span>Camera</span>
                        </div>
                        <div class="attachment-option">
                            <i class="fas fa-file"></i>
                            <span>Document</span>
                        </div>
                    </div>
                    
                    <textarea name="message" class="message-input" id="messageInput" placeholder="Type a message..." rows="1"></textarea>
                    
                    <button type="submit" class="send-btn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            <?php else: ?>
                <div class="no-chat-selected">
                    <i class="fas fa-comments no-chat-icon"></i>
                    <h3>Your Messages</h3>
                    <p>Select a conversation from the list to start messaging</p>
                    <?php if ($genieUserId): ?>
                        <p style="margin-top: 20px;">Try chatting with <strong>Genie AI</strong> - your personal assistant!</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // DOM Elements
        const conversationsList = document.getElementById('conversationsList');
        const messagesContainer = document.getElementById('messagesContainer');
        const backToChats = document.getElementById('backToChats');
        const searchInput = document.querySelector('.search-input');
        const messageInput = document.getElementById('messageInput');
        const attachmentBtn = document.getElementById('attachmentBtn');
        const attachmentMenu = document.getElementById('attachmentMenu');
        const messageImage = document.getElementById('messageImage');
        const messageForm = document.getElementById('messageForm');
        
        // Auto-resize textarea
        if (messageInput) {
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            // Send message on Enter (without Shift)
            messageInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.closest('form').submit();
                }
            });
        }
        
        // Handle conversation item clicks
        conversationsList.addEventListener('click', function(e) {
            const conversationItem = e.target.closest('.conversation-item');
            if (conversationItem) {
                const userId = conversationItem.dataset.userId;
                window.location.href = `messages.php?user_id=${userId}`;
            }
        });
        
        // Back to chats on mobile
        if (backToChats) {
            backToChats.addEventListener('click', function() {
                window.location.href = 'messages.php';
            });
        }
        
        // Search functionality
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const conversationItems = document.querySelectorAll('.conversation-item');
                
                conversationItems.forEach(item => {
                    const name = item.querySelector('.conversation-name').textContent.toLowerCase();
                    const preview = item.querySelector('.conversation-preview').textContent.toLowerCase();
                    
                    if (name.includes(searchTerm) || preview.includes(searchTerm)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }
        
        // Scroll to bottom of messages
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        // Auto-refresh messages every 3 seconds
        setInterval(function() {
            if (window.location.search.includes('user_id')) {
                fetch(window.location.href)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const newMessages = doc.querySelector('#messagesContainer');
                        if (newMessages && messagesContainer.innerHTML !== newMessages.innerHTML) {
                            messagesContainer.innerHTML = newMessages.innerHTML;
                            messagesContainer.scrollTop = messagesContainer.scrollHeight;
                        }
                    })
                    .catch(error => console.error('Error refreshing messages:', error));
            }
        }, 3000);
        
        // Attachment functionality
        if (attachmentBtn && attachmentMenu) {
            attachmentBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                
                if (attachmentMenu.style.display === 'block') {
                    attachmentMenu.style.display = 'none';
                } else {
                    attachmentMenu.style.display = 'block';
                    attachmentMenu.style.bottom = '60px';
                    attachmentMenu.style.left = '10px';
                }
            });
            
            // Close menu when clicking outside
            document.addEventListener('click', function(e) {
                if (!attachmentMenu.contains(e.target) && !attachmentBtn.contains(e.target)) {
                    attachmentMenu.style.display = 'none';
                }
            });
            
            // Handle file selection
            if (messageImage) {
                messageImage.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        // Create preview
                        createImagePreview(file);
                        
                        // Auto-submit form after file selection
                        setTimeout(function() {
                            if (messageForm) {
                                messageForm.submit();
                            }
                        }, 100);
                    }
                });
            }
        }
        
        // Function to create image preview
        function createImagePreview(file) {
            // Remove existing preview
            const existingPreview = document.getElementById('imagePreviewContainer');
            if (existingPreview) {
                existingPreview.remove();
            }
            
            // Create preview container
            const previewContainer = document.createElement('div');
            previewContainer.id = 'imagePreviewContainer';
            previewContainer.className = 'image-preview';
            previewContainer.style.display = 'block';
            
            // Create preview content
            const previewHTML = `
                <div class="preview-container">
                    <img src="${URL.createObjectURL(file)}" alt="Preview">
                    <button type="button" class="remove-preview" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            previewContainer.innerHTML = previewHTML;
            
            // Add to form
            const messageInputArea = document.querySelector('.message-input-area');
            if (messageInputArea) {
                messageInputArea.parentNode.insertBefore(previewContainer, messageInputArea);
                
                // Scroll to preview
                previewContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
        
        // Info panel toggle
        function info() {
            const infos = document.querySelector('.infos');
            if (infos) {
                infos.classList.toggle('showss');
            }
        }
        
        // Handle mobile view
        function handleMobileView() {
            const isMobile = window.innerWidth <= 768;
            const chatArea = document.getElementById('chatArea');
            
            if (isMobile && chatArea && chatArea.classList.contains('active')) {
                // On mobile with active chat, hide conversations list
                document.querySelector('.chat-list').style.display = 'none';
            } else if (isMobile) {
                // On mobile without active chat, show conversations list
                document.querySelector('.chat-list').style.display = 'flex';
            } else {
                // On desktop, show both
                document.querySelector('.chat-list').style.display = 'flex';
                if (chatArea) chatArea.style.display = 'flex';
            }
        }
        
        // Initial mobile view check
        handleMobileView();
        
        // Listen for resize events
        window.addEventListener('resize', handleMobileView);
        
        // Focus message input when chat is opened
        if (messageInput) {
            setTimeout(() => {
                messageInput.focus();
            }, 100);
        }
        
        // Auto-open Genie AI on first visit to messages page
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            
            // If no conversation is selected, auto-open Genie AI on mobile
            if (!urlParams.has('user_id') && window.innerWidth <= 768) {
                const genieAI = document.querySelector('.ai-conversation-item');
                if (genieAI) {
                    const genieId = genieAI.dataset.userId;
                    if (genieId) {
                        // Small delay for better UX
                        setTimeout(() => {
                            window.location.href = 'messages.php?user_id=' + genieId;
                        }, 500);
                    }
                }
            }
        });
        
        // Add typing indicator for AI responses
        if (<?php echo $selectedUser && $selectedUser['is_ai'] ? 'true' : 'false'; ?>) {
            // Add AI typing indicator after user sends message
            const messageForm = document.getElementById('messageForm');
            if (messageForm) {
                messageForm.addEventListener('submit', function() {
                    // Show typing indicator
                    const typingIndicator = document.createElement('div');
                    typingIndicator.className = 'typing-indicator';
                    typingIndicator.id = 'aiTypingIndicator';
                    typingIndicator.innerHTML = `
                        <div class="typing-avatar">
                            <img src="uploads/profile/genie.png" alt="Genie AI">
                        </div>
                        <div class="typing-content">
                            <div class="typing-text">Genie AI is typing</div>
                            <div class="typing-dots">
                                <div class="typing-dot"></div>
                                <div class="typing-dot"></div>
                                <div class="typing-dot"></div>
                            </div>
                        </div>
                    `;
                    
                    const messagesContainer = document.getElementById('messagesContainer');
                    if (messagesContainer) {
                        messagesContainer.appendChild(typingIndicator);
                        messagesContainer.scrollTop = messagesContainer.scrollHeight;
                    }
                });
            }
        }
    </script>
</body>
</html>