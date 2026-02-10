<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'], $_GET['user_id'], $_GET['action'])) exit;

$currentUser = (int)$_SESSION['user_id'];
$userId = (int)$_GET['user_id'];
$action = $_GET['action'];

if ($currentUser === $userId) exit;

if ($action === 'follow') {
    $stmt = $pdo->prepare("INSERT IGNORE INTO follows(follower_id, following_id) VALUES(?, ?)");
    $stmt->execute([$currentUser, $userId]);
} elseif ($action === 'unfollow') {
    $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id=? AND following_id=?");
    $stmt->execute([$currentUser, $userId]);
}

// Check status
$check = $pdo->prepare("SELECT 1 FROM follows WHERE follower_id=? AND following_id=?");
$check->execute([$currentUser, $userId]);
$following = $check->fetchColumn() ? true : false;

echo json_encode(['success' => true, 'following' => $following]);
