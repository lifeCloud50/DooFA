<?php
session_start();
require_once '../config/database.php';

if (isset($_GET['code'])) {

    $code = $_GET['code'];

    $stmt = $pdo->prepare("
        SELECT id, verification_code, code_expiry 
        FROM users 
        WHERE verification_code = ?
    ");
    $stmt->execute([$code]);
    $user = $stmt->fetch();

    if ($user) {

        // Check if code expired
        if ($user['code_expiry'] && strtotime($user['code_expiry']) < time()) {
            echo "Verification code expired. Please request a new one.";
            exit();
        }

        // Mark verified
        $stmt = $pdo->prepare("
            UPDATE users 
            SET is_verified = 1, verification_code = NULL, code_expiry = NULL 
            WHERE id = ?
        ");
        $stmt->execute([$user['id']]);

        echo "✅ Email verified! You can now <a href='login.php'>login</a>";

    } else {
        echo "❌ Invalid verification code.";
    }
}
?>
