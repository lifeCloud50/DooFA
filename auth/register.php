<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1️⃣ Get the captcha response from POST
    $recaptcha_response = $_POST['g-recaptcha-response'];
    $recaptcha_secret = '6LeWWVosAAAAAAyOw9UbV-HPeNvQNyZ1JNj6Gxy6'; // replace with your secret key

    // 2️⃣ Verify captcha with Google
    $verify = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$recaptcha_secret&response=$recaptcha_response");
    $captcha_success = json_decode($verify);

    if (!$captcha_success->success) {
        $error = "CAPTCHA verification failed. Are you a robot?";
    } else {
        // Continue with your normal registration process
        // e.g., validate password, insert user into database, send verification email
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    
    // Validation
    if ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } else {
        // Check if username or email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->rowCount() > 0) {
            $error = "Username or email already exists";
        } else {
            // Handle profile picture upload
            $profile_pic = 'default_profile.jpg';
            if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
                $uploadDir = '../uploads/profile/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                
                $fileName = uniqid() . '_' . basename($_FILES['profile_pic']['name']);
                $targetFile = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
                    $profile_pic = $fileName;
                }
            }
            
            // Create user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, profile_pic) VALUES (?, ?, ?, ?, ?)");
            // kors zrvh mtya lbwn
            if ($stmt->execute([$username, $email, $hashed_password, $full_name, $profile_pic])) {
                $_SESSION['user_id'] = $pdo->lastInsertId();
                header("Location: ../index.php");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - SocialApp</title>
     <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            list-style: none;
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
        }

        body {
            /* background: linear-gradient(135deg, #ff4500, #ff8c00); */
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            gap: 3rem;
        }

        
        .cards{
                        display: flex;
            align-items: center;
            gap: 2rem;
        }
        .cards .card{
            width: 200px;
            border-radius: 20px;
            background-color: #c33;
            overflow: hidden;
            height: 350px;
        }
        .card img{
            max-width: 100%;
        }
        .card:nth-child(1){
            position: absolute;
            top: 200px;
            margin-left: 4rem;
            box-shadow: 0 0 10px black;
            z-index: 7;
        }
        .card:nth-child(2){
            transform: rotate(-20deg);box-shadow: 0 0 3px black;
        }
        .card:nth-child(3){
transform: rotate(20deg);
            box-shadow: 0 0 2px black;z-index: -1;
        }

        .register-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-title {
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(to right, #ff4500, #ff8c00);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 10px;
        }

        .register-subtitle {
            color: #666;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-input:focus {
            outline: none;
            border-color: #ff4500;
        }

        .profile-pic-upload {
            text-align: center;
            margin: 20px 0;
        }

        .profile-pic-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 3px solid #ff4500;
            overflow: hidden;
            margin: 0 auto 10px;
            position: relative;
        }

        .profile-pic-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-btn {
            background: #f0f0f0;
            color: #333;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .upload-btn:hover {
            background: #e0e0e0;
        }

        .register-btn {
            background: linear-gradient(to right, #ff4500, #ff8c00);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            transition: transform 0.2s;
            margin-top: 10px;
        }

        .register-btn:hover {
            transform: translateY(-2px);
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color: #ff4500;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        footer{
            position: absolute;
            bottom: -20rem;
            width: 100%;
            border-top: 1px solid whitesmoke;
            margin: 4rem 0 0 0;
        }
        footer ul{
            padding: 20px 90px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .li li{
            text-decoration: underline;
            transition: .6s ease;
        }
        .li li:hover{
            text-decoration: none;
        }
        .footer ul p{
            font-size: 1.1rem;
            color: grey;
        }

 .li{
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .li li a{
            color: black;
            font-size: 1em;
        }

        .footer ul .done h2{
            color: black;
        }

        .done h2 mark{
            background-color: orangered;
            color: white;
            padding: 5px;
        }
        @media (max-width: 768px) {
            .footer ul{
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            #no{
                display: none;
            }
            .fa-heart-circle-bolt{
                top: 190px;
            }
            .fa-user-plus{
                top: 60px;
            }
        }
    </style>
</head>
<body>
    <p id="no" style="position: absolute;top: 67%;font-size: 2rem;margin-right: 37rem;transform:rotate(-20deg);">Gloire <i class="fas fa-circle-check" style="color: orangered;"></i></p>
        <i class="fas fa-heart-circle-bolt" style="position: absolute;top:250px;color:red;font-size: 3rem;margin-right: 140px;z-index:9;"></i>
    <i class="fas fa-user-plus" style="position: absolute;top:250px;color:orangered;font-size: 3rem;margin-right: 840px;z-index:9;"></i>
    <div class="cards">
        <div class="card"><img src="../loogin.jpg" alt=""></div>
        <div class="card"><img src="../uploads/profile/6966877d9bede_IMG-20260101-WA0012.jpg" alt=""></div>
        <div class="card"><img src="../1435d99088c2fdc3734a9f395d4390d3.jpg" alt=""></div>
    </div>
    <div class="register-container">
        <div class="register-header">
            <img src="../app1q.PNG" style="max-width: 20%;" alt="logo">
            <h1 class="register-title">Join DOOPHER</h1>
            <p class="register-subtitle">Create your account to connect with friends</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <input type="text" name="full_name" class="form-input" placeholder="Full Name" required>
            </div>
            
            <div class="form-group">
                <input type="text" name="username" class="form-input" placeholder="Username" required>
            </div>
            
            <div class="form-group">
                <input type="email" name="email" class="form-input" placeholder="Email" required>
            </div>
            
            <div class="form-group">
                <input type="password" name="password" class="form-input" placeholder="Password" required>
            </div>
            
            <div class="form-group">
                <input type="password" name="confirm_password" class="form-input" placeholder="Confirm Password" required>
            </div>
            
            <div class="profile-pic-upload">
                <div class="profile-pic-preview" id="profilePicPreview">
                    <i class="fas fa-user" style="font-size: 40px; color: #ccc; line-height: 100px;"></i>
                    <img id="profilePicImg" src="" alt="" style="display: none;">
                </div>
                <label class="upload-btn">
                    <i class="fas fa-camera"></i> Upload Profile Picture
                    <input type="file" name="profile_pic" accept="image/*" style="display: none;" onchange="previewProfilePic(this)">
                </label>
            </div>
            
            <button type="submit" class="register-btn">Create Account</button>
            <div class="g-recaptcha" data-sitekey="6LeWWVosAAAAAMZv0L6hoxaSNEONktj-q1NM84O0"></div>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>

        </form>
        <hr style="margin:20px 0">

<a href="google_login.php" style="
display:block;
text-align:center;
padding:12px;
border-radius:10px;
border:1px solid #ddd;
font-weight:600;
color:#444;
">
    <img src="https://developers.google.com/identity/images/g-logo.png"
         style="width:18px;vertical-align:middle;margin-right:8px;">
    Sign in with Google
</a>

        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
        <footer>
        <ul>
            <p>&copy; copyrights <?php echo date('Y');?> doopherRW</p>
            <div class="li">
                <li><a href="">Terms and condition</a></li>
                <li><a href="">Security and Privacy</a></li>
                <li><a href="">API Keys</a></li>
            </div>
            <div class="done">
                <h2>Done by <mark>DOTS</mark></h2>
            </div>
        </ul>
    </footer>
    <script>
        function previewProfilePic(input) {
            const preview = document.getElementById('profilePicImg');
            const icon = document.querySelector('#profilePicPreview i');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    icon.style.display = 'none';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>