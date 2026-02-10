<?php
// add_story.php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to create stories']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$userId = $_SESSION['user_id'];
$storyType = $_POST['story_type'] ?? 'image';
$caption = $_POST['story_caption'] ?? '';
$spotifyTrackId = $_POST['spotify_track'] ?? '';
$spotifyTrackData = $_POST['spotify_track_data'] ?? '';

try {
    // Check if user already has an active story
    $stmt = $pdo->prepare("SELECT id FROM stories WHERE user_id = ? AND is_active = TRUE");
    $stmt->execute([$userId]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'You already have an active story']);
        exit();
    }
    
    if ($storyType === 'image') {
        // Handle image story
        if (!isset($_FILES['story_image'])) {
            echo json_encode(['success' => false, 'message' => 'Please select an image']);
            exit();
        }
        
        $file = $_FILES['story_image'];
        
        // Validate file
        $maxSize = 10 * 1024 * 1024; // 10MB for stories
        if ($file['size'] > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'File too large (max 10MB)']);
            exit();
        }
        
        // Check file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Only JPG, PNG and GIF images are allowed for stories']);
            exit();
        }
        
        // Create upload directory
        $uploadDir = '../uploads/stories/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Generate filename
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fileName = uniqid() . '_' . time() . '.' . $fileExt;
        $targetFile = $uploadDir . $fileName;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
            exit();
        }
        
        // Insert image story
        $stmt = $pdo->prepare("
            INSERT INTO stories (user_id, image, caption, story_type, expires_at, created_at) 
            VALUES (?, ?, ?, 'image', DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())
        ");
        $stmt->execute([$userId, $fileName, $caption]);
        
    } elseif ($storyType === 'music') {
        // Handle music story
        if (empty($spotifyTrackId)) {
            echo json_encode(['success' => false, 'message' => 'Please select a song']);
            exit();
        }
        
        // Parse Spotify track data
        $trackData = json_decode($spotifyTrackData, true);
        
        // Generate story image from track data
        $storyImage = generateMusicStoryImage($trackData);
        
        // Create upload directory
        $uploadDir = '../uploads/stories/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Save the generated image
        $fileName = 'music_' . uniqid() . '_' . time() . '.jpg';
        $targetFile = $uploadDir . $fileName;
        
        // Save image data to file
        if (!file_put_contents($targetFile, $storyImage)) {
            echo json_encode(['success' => false, 'message' => 'Failed to create story image']);
            exit();
        }
        
        // Insert music story
        $stmt = $pdo->prepare("
            INSERT INTO stories (user_id, image, caption, story_type, spotify_track_id, spotify_track_data, expires_at, created_at) 
            VALUES (?, ?, ?, 'music', ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())
        ");
        $stmt->execute([
            $userId, 
            $fileName, 
            $caption,
            $spotifyTrackId,
            $spotifyTrackData
        ]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid story type']);
        exit();
    }
    
    $storyId = $pdo->lastInsertId();
    
    // Get story data for response
    $stmt = $pdo->prepare("
        SELECT s.*, 
               u.username, 
               u.full_name, 
               u.profile_pic,
               u.is_verified
        FROM stories s
        JOIN users u ON s.user_id = u.id
        WHERE s.id = ?
    ");
    $stmt->execute([$storyId]);
    $story = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Format time ago
    $createdTime = strtotime($story['created_at']);
    $currentTime = time();
    $timeDiff = $currentTime - $createdTime;
    
    if ($timeDiff < 60) {
        $timeAgo = 'Just now';
    } elseif ($timeDiff < 3600) {
        $minutes = floor($timeDiff / 60);
        $timeAgo = $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($timeDiff < 86400) {
        $hours = floor($timeDiff / 3600);
        $timeAgo = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } else {
        $timeAgo = date('M d, Y', $createdTime);
    }
    
    $story['time_ago'] = $timeAgo;
    
    // Add Spotify data if music story
    if ($storyType === 'music' && !empty($spotifyTrackData)) {
        $story['spotify_data'] = json_decode($spotifyTrackData, true);
    }
    
    echo json_encode([
        'success' => true,
        'story_id' => $storyId,
        'story' => $story,
        'message' => ucfirst($storyType) . ' story created successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Create story error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

// Function to generate music story image
function generateMusicStoryImage($trackData) {
    $width = 1080;
    $height = 1920;
    
    // Create image with GD
    $image = imagecreatetruecolor($width, $height);
    
    // Create gradient background (Spotify style)
    $colors = [
        imagecolorallocate($image, 29, 185, 84),  // Spotify green
        imagecolorallocate($image, 25, 20, 20),   // Dark gray
        imagecolorallocate($image, 18, 18, 18)    // Almost black
    ];
    
    // Simple gradient effect
    for ($i = 0; $i < $height; $i++) {
        $colorIndex = floor(($i / $height) * count($colors));
        $color = $colors[$colorIndex];
        imageline($image, 0, $i, $width, $i, $color);
    }
    
    // Try to add album art if available
    $albumArtAdded = false;
    if (isset($trackData['image']) && filter_var($trackData['image'], FILTER_VALIDATE_URL)) {
        try {
            // Download album art
            $albumArtData = @file_get_contents($trackData['image']);
            if ($albumArtData !== false) {
                // Create temporary file
                $tempFile = tempnam(sys_get_temp_dir(), 'album_art');
                file_put_contents($tempFile, $albumArtData);
                
                // Create image from album art
                $albumArt = imagecreatefromstring($albumArtData);
                if ($albumArt !== false) {
                    // Resize album art
                    $albumWidth = imagesx($albumArt);
                    $albumHeight = imagesy($albumArt);
                    $albumSize = 400;
                    
                    // Create a circular album art
                    $albumCircle = imagecreatetruecolor($albumSize, $albumSize);
                    imagealphablending($albumCircle, false);
                    imagesavealpha($albumCircle, true);
                    $transparent = imagecolorallocatealpha($albumCircle, 0, 0, 0, 127);
                    imagefill($albumCircle, 0, 0, $transparent);
                    
                    // Create mask for circle
                    $mask = imagecreatetruecolor($albumSize, $albumSize);
                    imagealphablending($mask, false);
                    imagesavealpha($mask, true);
                    $transparentMask = imagecolorallocatealpha($mask, 0, 0, 0, 127);
                    imagefill($mask, 0, 0, $transparentMask);
                    
                    // Draw circle
                    $circleColor = imagecolorallocate($mask, 255, 255, 255);
                    imagefilledellipse($mask, $albumSize/2, $albumSize/2, $albumSize, $albumSize, $circleColor);
                    
                    // Apply mask to album art
                    imagecopyresampled($albumCircle, $albumArt, 0, 0, 0, 0, $albumSize, $albumSize, $albumWidth, $albumHeight);
                    imagecopy($albumCircle, $mask, 0, 0, 0, 0, $albumSize, $albumSize);
                    imagedestroy($albumArt);
                    imagedestroy($mask);
                    
                    // Add to main image
                    $x = ($width - $albumSize) / 2;
                    $y = ($height - $albumSize) / 2 - 100;
                    imagecopy($image, $albumCircle, $x, $y, 0, 0, $albumSize, $albumSize);
                    imagedestroy($albumCircle);
                    
                    $albumArtAdded = true;
                }
                
                unlink($tempFile);
            }
        } catch (Exception $e) {
            // Continue without album art
            error_log("Failed to add album art: " . $e->getMessage());
        }
    }
    
    // Add text
    $textColor = imagecolorallocate($image, 255, 255, 255);
    $font = 5; // Built-in GD font
    
    // Add song name
    $songName = $trackData['name'] ?? 'Now Playing';
    $songName = substr($songName, 0, 30); // Limit length
    $fontSize = 7; // Larger font for song name
    
    // Center text for song name
    $textWidth = imagefontwidth($fontSize) * strlen($songName);
    $x = ($width - $textWidth) / 2;
    $y = $albumArtAdded ? ($height / 2 + 250) : ($height / 2 - 50);
    
    imagestring($image, $fontSize, $x, $y, $songName, $textColor);
    
    // Add artist name
    $artist = $trackData['artist'] ?? 'Unknown Artist';
    $artist = substr($artist, 0, 40); // Limit length
    $fontSize = 5;
    
    $artistWidth = imagefontwidth($fontSize) * strlen($artist);
    $x = ($width - $artistWidth) / 2;
    $y += 50;
    
    imagestring($image, $fontSize, $x, $y, $artist, $textColor);
    
    // Add Spotify logo/text
    $spotifyText = "♫  Spotify";
    $spotifyWidth = imagefontwidth(5) * strlen($spotifyText);
    $x = ($width - $spotifyWidth) / 2;
    $y = $height - 150;
    
    imagestring($image, 5, $x, $y, $spotifyText, $textColor);
    
    // Add "Now Playing" text at top
    $nowPlaying = "NOW PLAYING";
    $nowPlayingWidth = imagefontwidth(4) * strlen($nowPlaying);
    $x = ($width - $nowPlayingWidth) / 2;
    $y = $albumArtAdded ? ($height / 2 - 300) : 100;
    
    imagestring($image, 4, $x, $y, $nowPlaying, $textColor);
    
    // Add playback controls (simplified)
    $playSymbol = "▶";
    $playWidth = imagefontwidth(7) * strlen($playSymbol);
    $x = ($width - $playWidth) / 2;
    $y = $height - 300;
    
    imagestring($image, 7, $x, $y, $playSymbol, $textColor);
    
    // Output image to string
    ob_start();
    imagejpeg($image, null, 90);
    $imageData = ob_get_clean();
    imagedestroy($image);
    
    return $imageData;
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}
?>