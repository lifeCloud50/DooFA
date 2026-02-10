<?php if (!empty($_SESSION['recent_accounts'])): ?>
    <div class="switch-account">
        <h3>Switch Account</h3>
        <?php foreach ($_SESSION['recent_accounts'] as $id => $account): ?>
            <form method="POST" action="login.php">
                <input type="hidden" name="user_id" value="<?= $id ?>">
                <button type="submit" style="display:flex; align-items:center;">
                    <img src="uploads/profile/<?= $account['profile_pic'] ?>" width="40" height="40" style="border-radius:50%; margin-right:10px;">
                    <?= $account['email'] ?>
                </button>
            </form>
        <?php endforeach; ?>
    </div>
<?php endif; ?>


<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Hardcoded admin credentials
    if ($username === 'M.gloire' && $password === 'goxprogrammer@gmail.com') {
        // Check if admin user exists in database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute(['M.gloire']);
        $user = $stmt->fetch();
        
        if (!$user) {
            // Create admin user if not exists
            $hashed_password = password_hash('goxprogrammer@gmail.com', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, is_admin, is_verified) VALUES (?, ?, ?, ?, TRUE, TRUE)");
            $stmt->execute(['Gloire', 'admin@socialapp.com', $hashed_password, 'Gloire Admin']);
            
            $_SESSION['user_id'] = $pdo->lastInsertId();
        } else {
            $_SESSION['user_id'] = $user['id'];
        }
        
        header("Location: ../admin/admin_dashboard.php");
        exit();
    }
    if (isset($_POST['user_id'])) {
        $userId = (int)$_POST['user_id'];
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Log in without asking for password (optional) OR redirect to password check
            $_SESSION['user_id'] = $user['id'];
            header("Location: ../index.php");
            exit();
        }
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header("Location: ../index.php");
        exit();
    } else {
        $error = "Invalid username or password";
    }
}



?>
<!-- Rest of the login form remains the same -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SocialApp</title>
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
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4rem;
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

        .login-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-title {
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(to right, #ff4500, #ff8c00);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 10px;
        }

        .login-subtitle {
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

        .login-btn {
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
        }

        .login-btn:hover {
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

        .login-links {
            text-align: center;
            margin-top: 20px;
        }

        .login-link {
            color: #ff4500;
            text-decoration: none;
        }

        .login-link:hover {
            text-decoration: underline;
        }
        @media (max-width: 768px) {
            .cards{
                display: none;
            }
            .login-container{
                width: 90%;
                padding: 10px;
            }
        }

        footer{
            position: absolute;
            bottom: 5px;
            width: 100%;
            transition: .6s ease;
            border-top: 1px solid whitesmoke;
        }
        footer ul{
            padding: 10px 90px;
            display: flex;
            align-items: center;
            justify-content: space-between;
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
            font-weight: 300;
        }
        .li li{
            text-decoration: underline;
        }
        .li li:hover{
            text-decoration: none;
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
                gap: 2rem;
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
    <div class="login-container">
        <div class="login-header">
            <img src="../app1q.PNG" style="max-width: 20%;" alt="">
            <h1 class="login-title">Dopher</h1>
            <p class="login-subtitle">Connect with friends and the world</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <input type="text" name="username" class="form-input" placeholder="Username or Email" required>
            </div>
            
            <div class="form-group">
                <input type="password" name="password" class="form-input" placeholder="Password" required>
            </div>
            
            <button type="submit" class="login-btn">Login</button>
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

        <div class="login-links">
            <a href="register.php" class="login-link">Create New Account</a>
        </div>
    </div>
    <footer>
        <ul>
            <p>&copy; copyrights <?php echo date('Y');?></p>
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
</body>
</html>