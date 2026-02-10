<?php
session_start();
require_once '../config/database.php';

$client_id = "938681289440-l8pvfdrq6p0aego0p66rjpi3ure4q0md.apps.googleusercontent.com";
$client_secret = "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";
$redirect_uri = "http://localhost/website/plat/auth/google_callback.php";

if (!isset($_GET['code'])) {
    die("No authorization code received");
}

/* Exchange code for token */
$token_url = "https://oauth2.googleapis.com/token";

$data = [
    "code" => $_GET['code'],
    "client_id" => $client_id,
    "client_secret" => $client_secret,
    "redirect_uri" => $redirect_uri,
    "grant_type" => "authorization_code"
];

$options = [
    "http" => [
        "header"  => "Content-type: application/x-www-form-urlencoded",
        "method"  => "POST",
        "content" => http_build_query($data),
    ]
];

$response = file_get_contents($token_url, false, stream_context_create($options));
$token = json_decode($response, true);

if (!isset($token['access_token'])) {
    die("Failed to get access token");
}

/* Get user info */
$userinfo = file_get_contents(
    "https://www.googleapis.com/oauth2/v2/userinfo?access_token=" . $token['access_token']
);

$googleUser = json_decode($userinfo, true);

$email = $googleUser['email'];
$name  = $googleUser['name'];

/* Check if user exists */
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    /* Create user */
    $stmt = $pdo->prepare(
        "INSERT INTO users (username, email, full_name, is_verified)
         VALUES (?, ?, ?, TRUE)"
    );
    $stmt->execute([
        explode('@', $email)[0],
        $email,
        $name
    ]);

    $_SESSION['user_id'] = $pdo->lastInsertId();
} else {
    $_SESSION['user_id'] = $user['id'];
}

/* Redirect to homepage */
header("Location: ../index.php");
exit;
