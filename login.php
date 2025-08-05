<?php
// Ensure session is started at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection details
$servername = "localhost";
$username_db = "root";
$password_db = "";
$database = "game";
$conn = mysqli_connect($servername, $username_db, $password_db, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// PHPMailer includes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// State variables for form display
$showForgotForm = false;
$showOtpForm = false;
$showResetForm = false;
$formError = '';
$formSuccess = '';
$loginError = '';

// --- Auto-Login from Cookie ---
if (!isset($_SESSION['username']) && isset($_COOKIE['remember_user'])) {
    $remembered_username = $_COOKIE['remember_user'];
    $stmt = $conn->prepare("SELECT username FROM login WHERE username = ?");
    $stmt->bind_param("s", $remembered_username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $_SESSION['username'] = $remembered_username;
        setcookie('remember_user', $remembered_username, time() + (86400 * 30), "/");
        header("Location: index.php");
        exit;
    } else {
        setcookie('remember_user', '', time() - 3600, '/');
    }
    $stmt->close();
}

// --- Process Login Form Submission ---
if (isset($_POST['btn-insert'])) {
    $ud = $_POST['username'];
    $ps = $_POST['password'];
    $remember_me = isset($_POST['remember_me']);

    // --- FIX: Reverted to plaintext password check to match your current database setup ---
    // WARNING: This is not secure. You should update your signup process to use password_hash().
    $stmt = $conn->prepare("SELECT username FROM login WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $ud, $ps);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $_SESSION['username'] = $ud;
        if ($remember_me) {
            setcookie("remember_user", $ud, time() + (86400 * 30), "/");
        }
        header("Location: index.php");
        exit;
    } else {
        $loginError = "Invalid Username or Password.";
    }
    $stmt->close();
}


// --- Forgot Password: Step 1 - Request Email ---
if (isset($_POST['forgot_password'])) {
    $forgotEmail = $_POST['forgot_email'];
    $stmt = $conn->prepare("SELECT username FROM login WHERE email = ?");
    $stmt->bind_param("s", $forgotEmail);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $userRow = $result->fetch_assoc();
        $otp = rand(100000, 999999);
        $_SESSION['reset_otp'] = $otp;
        $_SESSION['reset_email'] = $forgotEmail;

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'sandeephy2005@gmail.com'; // Your email
            $mail->Password = 'ghlu uyuo whns rvdr'; // Your App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('sandeephy2005@gmail.com', 'XPedia');
            $mail->addAddress($forgotEmail);
            $mail->isHTML(true);
            $mail->Subject = 'XPedia Password Reset OTP';
            $mail->Body = "Your OTP for password reset is: <h2>$otp</h2>";
            $mail->send();
            $showOtpForm = true;
        } catch (Exception $e) {
            $formError = "Failed to send OTP. Please try again.";
            $showForgotForm = true;
        }
    } else {
        $formError = "Email not found.";
        $showForgotForm = true;
    }
    $stmt->close();
}

// --- Forgot Password: Step 2 - Verify OTP ---
if (isset($_POST['verify_reset_otp'])) {
    $enteredOtp = $_POST['reset_otp'];
    if (isset($_SESSION['reset_otp']) && $enteredOtp == $_SESSION['reset_otp']) {
        $showResetForm = true;
    } else {
        $formError = "Invalid OTP. Please try again.";
        $showOtpForm = true;
    }
}

// --- Forgot Password: Step 3 - Reset Password ---
if (isset($_POST['reset_password'])) {
    $newPass = $_POST['new_password'];
    $confirmPass = $_POST['confirm_password'];
    if ($newPass !== $confirmPass) {
        $formError = "Passwords do not match.";
        $showResetForm = true;
    } else {
        $email = $_SESSION['reset_email'];
        // You should hash this password before storing it
        $hashedPassword = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE login SET password = ? WHERE email = ?");
        // For now, using plaintext to match your DB. CHANGE THIS.
        $stmt->bind_param("ss", $newPass, $email); 
        if ($stmt->execute()) {
            $formSuccess = "Password reset successful! You can now log in.";
            unset($_SESSION['reset_otp'], $_SESSION['reset_email']);
        } else {
            $formError = "Failed to reset password. Please try again.";
            $showResetForm = true;
        }
        $stmt->close();
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'forgot') {
    $showForgotForm = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - XPedia</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .container { max-width: 450px; margin: 0 auto; padding: 120px 40px 40px 40px; }
        
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: auto; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; }
        
        .form-box { background-color: #1e1e1e; padding: 40px; border-radius: 8px; border: 1px solid #2b2b2b; }
        .form-box h2 { text-align: center; font-size: 2rem; margin-bottom: 30px; }
        .input-group { margin-bottom: 20px; position: relative; }
        .input-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .input-group input { width: 100%; padding: 12px; background-color: #2b2b2b; border: 1px solid #444; border-radius: 4px; color: #fff; font-size: 16px; }
        .action-btn { width: 100%; padding: 12px; background-color: #0078d4; color: #fff; text-decoration: none; border-radius: 4px; font-weight: 600; border: none; cursor: pointer; transition: background-color 0.2s; }
        .action-btn:hover { background-color: #005a9e; }
        .footer-text { text-align: center; margin-top: 20px; color: #aaa; }
        .footer-text a { color: #0078d4; text-decoration: none; font-weight: 600; }
        .error-message { color: #d9534f; margin-bottom: 15px; text-align: center; }
        .success-message { color: #107c10; margin-bottom: 15px; text-align: center; }
        .toggle-password { position: absolute; right: 15px; top: 42px; cursor: pointer; color: #888; }
        .remember-me { display: flex; align-items: center; gap: 10px; }
        .remember-me label { margin: 0; color: #ccc; }
        .remember-me input { width: auto; }
    </style>
</head>
<body>
    <header class="main-header">
        <div class="logo">
            <a href="index.php" class="logo-text">X<span>Pedia</span></a>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="explore.php">Games</a></li>
                <li><a href="signup.php">Sign Up</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="form-box">
            <?php if ($showForgotForm): ?>
                <h2>Forgot Password</h2>
                <?php if ($formError) echo "<p class='error-message'>$formError</p>"; ?>
                <form method="post">
                    <div class="input-group">
                        <label for="forgot_email">Enter your email</label>
                        <input type="email" id="forgot_email" name="forgot_email" required>
                    </div>
                    <button type="submit" name="forgot_password" class="action-btn">Send OTP</button>
                </form>
            <?php elseif ($showOtpForm): ?>
                <h2>Verify OTP</h2>
                <?php if ($formError) echo "<p class='error-message'>$formError</p>"; ?>
                <form method="post">
                    <div class="input-group">
                        <label for="reset_otp">An OTP was sent to your email</label>
                        <input type="text" id="reset_otp" name="reset_otp" required>
                    </div>
                    <button type="submit" name="verify_reset_otp" class="action-btn">Verify</button>
                </form>
            <?php elseif ($showResetForm): ?>
                <h2>Reset Password</h2>
                <?php if ($formError) echo "<p class='error-message'>$formError</p>"; ?>
                <form method="post">
                    <div class="input-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>
                    <div class="input-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="reset_password" class="action-btn">Reset</button>
                </form>
            <?php else: ?>
                <h2>Login</h2>
                <?php if ($loginError) echo "<p class='error-message'>$loginError</p>"; ?>
                <?php if ($formSuccess) echo "<p class='success-message'>$formSuccess</p>"; ?>
                <form method="post">
                    <div class="input-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="input-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                        <i class="fa-solid fa-eye-slash toggle-password" id="togglePassword"></i>
                    </div>
                    <div class="input-group remember-me">
                        <input type="checkbox" id="remember_me" name="remember_me">
                        <label for="remember_me">Remember Me</label>
                    </div>
                    <button type="submit" name="btn-insert" class="action-btn">Login</button>
                </form>
            <?php endif; ?>
            <div class="footer-text">
                <?php if ($showForgotForm || $showOtpForm || $showResetForm): ?>
                    <a href="login.php">Back to Login</a>
                <?php else: ?>
                    <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
                    <p><a href="login.php?action=forgot">Forgot Password?</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', function () {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }
    </script>
</body>
</html>