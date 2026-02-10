<?php
class GenieAI {
    private $pdo;
    private $aiUserId;
    private $aiUserData;
    private $profilePic = 'genie.png'; // Profile picture filename
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->initializeAIAssistant();
    }
    
    private function initializeAIAssistant() {
        // Try to get AI assistant user by username first
        $stmt = $this->pdo->prepare("
            SELECT id, username, full_name, profile_pic, is_verified, email, is_ai
            FROM users 
            WHERE username = 'genie_ai' 
            LIMIT 1
        ");
        $stmt->execute();
        $this->aiUserData = $stmt->fetch();
        
        if (!$this->aiUserData) {
            // Try to get by email
            $stmt = $this->pdo->prepare("
                SELECT id, username, full_name, profile_pic, is_verified, email, is_ai
                FROM users 
                WHERE email LIKE '%genie%' OR full_name LIKE '%Genie%'
                LIMIT 1
            ");
            $stmt->execute();
            $this->aiUserData = $stmt->fetch();
        }
        
        if (!$this->aiUserData) {
            // Generate unique email
            $uniqueEmail = 'genie_ai_' . uniqid() . '@doopher.com';
            
            // Create AI assistant user
            $stmt = $this->pdo->prepare("
                INSERT INTO users (username, full_name, email, profile_pic, is_verified, is_ai, created_at) 
                VALUES ('genie_ai', 'Genie AI', ?, ?, 1, 1, NOW())
            ");
            $stmt->execute([$uniqueEmail, $this->profilePic]);
            $this->aiUserId = $this->pdo->lastInsertId();
            
            $stmt = $this->pdo->prepare("
                SELECT id, username, full_name, profile_pic, is_verified, email, is_ai 
                FROM users WHERE id = ?
            ");
            $stmt->execute([$this->aiUserId]);
            $this->aiUserData = $stmt->fetch();
            
        } else {
            $this->aiUserId = $this->aiUserData['id'];
            
            // Update user as AI if not already marked
            if (!$this->aiUserData['is_ai']) {
                $stmt = $this->pdo->prepare("
                    UPDATE users SET is_ai = 1 WHERE id = ?
                ");
                $stmt->execute([$this->aiUserId]);
                $this->aiUserData['is_ai'] = 1;
            }
            
            // Update profile picture if not set correctly
            if ($this->aiUserData['profile_pic'] !== $this->profilePic) {
                $stmt = $this->pdo->prepare("
                    UPDATE users SET profile_pic = ? WHERE id = ?
                ");
                $stmt->execute([$this->profilePic, $this->aiUserId]);
                $this->aiUserData['profile_pic'] = $this->profilePic;
            }
        }
        
    }
    

    

    
    public function getAIUserId() {
        return $this->aiUserId;
    }
    
    public function getAIUserData() {
        return $this->aiUserData;
    }
    
    public function getProfilePicPath() {
        return 'uploads/profile/' . $this->profilePic;
    }
    
    public function ensureConversationExists($userId) {
        // Check if conversation exists
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM messages 
            WHERE (sender_id = ? AND receiver_id = ?) 
            OR (sender_id = ? AND receiver_id = ?)
        ");
        $stmt->execute([$userId, $this->aiUserId, $this->aiUserId, $userId]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            // Create initial conversation
            $welcomeMessage = $this->getWelcomeMessage();
            $stmt = $this->pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, content, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$this->aiUserId, $userId, $welcomeMessage]);
            return true;
        }
        return false;
    }
    
    private function getWelcomeMessage() {
        $welcomeMessages = [
            "Hello! 👋 I'm Genie, your AI assistant. I'm here to help you navigate Doopher, answer questions, or just have a friendly chat!",
            "Hi there! 🤖 I'm Genie, always ready to assist. Whether you need help, information, or just want to talk, I'm here for you!",
            "Greetings! 🎩✨ I'm Genie, your AI companion. Feel free to ask me anything about Doopher or just say hello!",
            "Welcome! 🌟 I'm Genie, your helpful AI assistant. I can help with questions, provide tips, or just chat with you!",
            "Hello friend! 😊 I'm Genie, your AI buddy. Let me know how I can assist you today!"
        ];
        
        return $welcomeMessages[array_rand($welcomeMessages)];
    }
    
    public function processMessage($userId, $message) {
        // Clean the message
        $cleanedMessage = trim($message);
        
        if (empty($cleanedMessage)) {
            return [
                'success' => false,
                'response' => "I received an empty message. Please type something!",
                'message_id' => null
            ];
        }
        
        // Generate response based on message content
        $response = $this->generateResponse($cleanedMessage);
        
        // Insert AI response
        $stmt = $this->pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, content, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$this->aiUserId, $userId, $response]);
        $messageId = $this->pdo->lastInsertId();
        
        return [
            'success' => true,
            'response' => $response,
            'message_id' => $messageId
        ];
    }
    
    private function generateResponse($message) {
        $messageLower = strtolower($message);
        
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
    
    public function getConversationWithAI($userId, $limit = 50) {
        $stmt = $this->pdo->prepare("
            SELECT m.*, 
                   u.username as sender_username,
                   u.full_name as sender_full_name,
                   u.profile_pic as sender_profile_pic,
                   u.is_ai as sender_is_ai,
                   u.is_verified as sender_is_verified
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?)
            OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
            LIMIT ?
        ");
        $stmt->execute([$userId, $this->aiUserId, $this->aiUserId, $userId, $limit]);
        return $stmt->fetchAll();
    }
    
    public function isUserConversingWithAI($userId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM messages 
            WHERE (sender_id = ? AND receiver_id = ?)
            OR (sender_id = ? AND receiver_id = ?)
        ");
        $stmt->execute([$userId, $this->aiUserId, $this->aiUserId, $userId]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    public function getLastAIMessageTime($userId) {
        $stmt = $this->pdo->prepare("
            SELECT created_at 
            FROM messages 
            WHERE sender_id = ? AND receiver_id = ?
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$this->aiUserId, $userId]);
        $result = $stmt->fetch();
        return $result ? $result['created_at'] : null;
    }
    
    public function getUnreadAICount($userId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM messages 
            WHERE receiver_id = ? AND sender_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId, $this->aiUserId]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
    
    public function markAIMessagesAsRead($userId) {
        $stmt = $this->pdo->prepare("
            UPDATE messages 
            SET is_read = 1 
            WHERE receiver_id = ? AND sender_id = ? AND is_read = 0
        ");
        return $stmt->execute([$userId, $this->aiUserId]);
    }
    
    // Static method to get AI user ID
    public static function getAIUserIdStatic($pdo) {
        try {
            $stmt = $pdo->prepare("
                SELECT id FROM users 
                WHERE username = 'genie_ai' OR is_ai = 1 
                LIMIT 1
            ");
            $stmt->execute();
            $result = $stmt->fetch();
            return $result ? $result['id'] : null;
        } catch (Exception $e) {
            error_log("Error getting AI user ID: " . $e->getMessage());
            return null;
        }
    }
}

// Helper function to initialize AI safely
function initializeGenieAI($pdo) {
    try {
        return new GenieAI($pdo);
    } catch (Exception $e) {
        // Log error but return a dummy object
        error_log("Genie AI Initialization Error: " . $e->getMessage());
        
        return new class($pdo) {
            private $pdo;
            private $aiUserData = [
                'id' => 0,
                'username' => 'genie_ai',
                'full_name' => 'Genie AI',
                'profile_pic' => 'genie.png',
                'is_verified' => 1,
                'is_ai' => 1
            ];
            
            public function __construct($pdo) { $this->pdo = $pdo; }
            public function getAIUserId() { return 0; }
            public function getAIUserData() { return $this->aiUserData; }
            public function ensureConversationExists($userId) { return false; }
            public function processMessage($userId, $message) { 
                return [
                    'success' => false, 
                    'response' => 'AI is temporarily unavailable. Please try again later.',
                    'message_id' => null
                ]; 
            }
            public function getConversationWithAI($userId, $limit = 50) { return []; }
            public function getProfilePicPath() { return 'uploads/profile/genie.png'; }
        };
    }
}

// Initialize Genie AI safely
$genieAI = initializeGenieAI($pdo);
?>