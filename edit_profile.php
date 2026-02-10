<?php
session_start();
require_once 'config/database.php';
require_once 'helpers.php';

$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: auth/login.php");
    exit();
}

/* =======================
   HANDLE FORM SUBMISSION
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $email     = trim($_POST['email']);
    $bio       = trim($_POST['bio']);

    if (empty($full_name) || empty($username) || empty($email)) {
        $error = "Full name, username and email are required.";
    } else {
        try {
            /* Check username / email */
            $check = $pdo->prepare("
                SELECT id FROM users 
                WHERE (username = ? OR email = ?) AND id != ?
            ");
            $check->execute([$username, $email, $currentUser['id']]);

            if ($check->rowCount() > 0) {
                $error = "Username or email already taken.";
            } else {

                /* PROFILE PICTURE */
                $profile_pic = $currentUser['profile_pic'] ?? 'default.png';

                if (!empty($_FILES['profile_pic']['name']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = 'uploads/profile/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    if ($profile_pic !== 'default.png' && file_exists($uploadDir . $profile_pic)) {
                        unlink($uploadDir . $profile_pic);
                    }

                    $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
                    $fileName = uniqid('profile_', true) . '.' . $ext;
                    move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $fileName);

                    $profile_pic = $fileName;
                }

                /* UPDATE USER (FIXED PLACEHOLDERS ✅) */
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, username = ?, email = ?, bio = ?, profile_pic = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $full_name,
                    $username,
                    $email,
                    $bio,
                    $profile_pic,
                    $currentUser['id']
                ]);

                $success = "Profile updated successfully.";

                /* Refresh session */
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$currentUser['id']]);
                $_SESSION['user'] = $stmt->fetch(PDO::FETCH_ASSOC);
                $currentUser = $_SESSION['user'];
            }
        } catch (Exception $e) {
            $error = "Update failed: " . $e->getMessage();
        }
    }
}

/* =======================
   STORY CHECK (BORDER)
======================= */
$stmt = $pdo->prepare("
    SELECT id FROM stories 
    WHERE user_id = ? AND expires_at > NOW()
");
$stmt->execute([$currentUser['id']]);
$hasStory = $stmt->rowCount() > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    *{
        text-decoration: none;
        list-style: none;
    }
body {
    margin: 0;
    font-family: "Poppins", sans-serif;
    background: #f4f4f4;
}

/* Layout */
.container {
    max-width: 900px;
    margin: 40px auto;
    background: #fff;
    border-radius: 10px;
    padding: 30px;
}

/* Alerts */
.alert {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 15px;
}
.alert.success { background: #d4edda; color: #155724; }
.alert.error { background: #f8d7da; color: #721c24; }

/* Profile preview */
.preview {
    text-align: center;
    margin-bottom: 30px;
}

.preview img {
    width: 130px;
    height: 130px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid orange;
}

<?php if ($hasStory): ?>
.preview img {
    border: 5px solid transparent;
    background: linear-gradient(45deg, orange, orangered, aqua) border-box;
}
<?php endif; ?>

/* Form */
.form-group {
    margin-bottom: 20px;
}

label {
    font-weight: bold;
    display: block;
    margin-bottom: 6px;
}

input, textarea {
    width: 100%;
    padding: 12px;
    border-radius: 6px;
    border: 1px solid #ccc;
}

textarea {
    resize: vertical;
    min-height: 100px;
}

button {
    background: linear-gradient(to right, orange, orangered);
    border: none;
    padding: 12px 25px;
    color: #fff;
    border-radius: 6px;
    cursor: pointer;
    font-size: 16px;
}
</style>
</head>

<body>
<a href="profile.php?id=<?php echo $currentUser['id']; ?>"><div class="ba" style="margin: 20px;display:flex;align-items:center;gap: 0.2em;font-size:2em;"><i class="fas fa-angle-left" style="color: #ff5202;"></i>Back</div></a>
<div class="container">

    <h2>Edit Profile</h2>

    <?php if (!empty($success)): ?>
        <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="preview">
        <img id="previewImg" src="uploads/profile/<?= htmlspecialchars($currentUser['profile_pic']) ?>">
        <h3><?= htmlspecialchars($currentUser['full_name']) ?></h3>
        <p>@<?= htmlspecialchars($currentUser['username']) ?></p>
    </div>

    <form method="POST" enctype="multipart/form-data">

        <div class="form-group">
            <label>Profile Picture</label>
            <input type="file" name="profile_pic" accept="image/*" onchange="previewImage(this)">
        </div>

        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?= htmlspecialchars($currentUser['full_name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" value="<?= htmlspecialchars($currentUser['username']) ?>" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($currentUser['email']) ?>" required>
        </div>

        <div class="form-group">
            <label>Bio</label>
            <textarea name="bio"><?= htmlspecialchars($currentUser['bio'] ?? '') ?></textarea>
        </div>

        <button type="submit">Save Changes</button>
    </form>
</div>

<script>
function previewImage(input) {
    const img = document.getElementById('previewImg');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => img.src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>
