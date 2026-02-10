$data = json_decode(file_get_contents("php://input"), true);

$stmt = $pdo->prepare("
    UPDATE post_collaborators
    SET status = ?
    WHERE post_id = ? AND collaborator_id = ?
");
$stmt->execute([
    $data['action'],
    $data['post_id'],
    $_SESSION['user_id']
]);

echo json_encode(['success' => true]);
