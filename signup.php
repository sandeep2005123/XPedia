<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$servername = "localhost";
$username_db = "root";
$password_db = "";
$database = "game";

$conn = mysqli_connect($servername, $username_db, $password_db, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

session_start();

$showOtpForm = false;
$otpError = '';
$otpSuccess = '';
$error = '';

// Auto-login from cookie
if (!isset($_SESSION['username']) && isset($_COOKIE['remember_user'])) {
    $remembered_username = $_COOKIE['remember_user'];
    $stmt = $conn->prepare("SELECT username FROM login WHERE username=?");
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

// OTP verification
if (isset($_POST['verify_otp'])) {
    $enteredOtp = $_POST['otp'];
    $username_pending = $_SESSION['pending_user'] ?? null;
    $email_pending = $_SESSION['pending_email'] ?? null;
    $otp_session = $_SESSION['otp'] ?? null;
    $pending_password = $_SESSION['pending_password'] ?? null;

    if ($enteredOtp == $otp_session && $username_pending && $email_pending && $pending_password) {
        $stmt_insert = $conn->prepare("INSERT INTO login (username, email, password) VALUES (?, ?, ?)");
        $stmt_insert->bind_param("sss", $username_pending, $email_pending, $pending_password);
        if ($stmt_insert->execute()) {
            $_SESSION['username'] = $username_pending;
            setcookie('remember_user', $username_pending, time() + (86400 * 30), "/");
            unset($_SESSION['otp'], $_SESSION['pending_user'], $_SESSION['pending_email'], $_SESSION['pending_password']);
            header("Location: index.php");
            exit;
        } else {
            $otpError = "Database error during registration: " . $stmt_insert->error;
            $showOtpForm = true;
        }
        $stmt_insert->close();
    } else {
        $otpError = "Invalid OTP or session data missing.";
        $showOtpForm = true;
    }
}

// Resend OTP
if (isset($_POST['resend_otp']) && isset($_SESSION['pending_user']) && isset($_SESSION['pending_email'])) {
    $otp = rand(100000, 999999);
    $_SESSION['otp'] = $otp;
    $ud = $_SESSION['pending_user'];
    $em = $_SESSION['pending_email'];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'sandeephy2005@gmail.com';
        $mail->Password = 'ghlu uyuo whns rvdr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('sandeephy2005@gmail.com', 'XPedia');
        $mail->addAddress($em, $ud);
        $mail->isHTML(true);
        $mail->Subject = 'XPedia OTP Verification Code (Resent)';
        $mail->Body = "Hello <b>$ud</b>,<br><br>Your new OTP is: <h2>$otp</h2><br><br>Thanks,<br>XPedia Team";

        $mail->send();
        $otpSuccess = "A new OTP has been sent.";
        $showOtpForm = true;
    } catch (Exception $e) {
        $otpError = "Failed to resend OTP. Mailer Error: {$mail->ErrorInfo}";
        $showOtpForm = true;
    }
}

// Sign Up
if (isset($_POST['btn-insert'])) {
    $ud = $_POST['username'];
    $em = $_POST['email'];
    $ps = $_POST['password'];
    $cps = $_POST['confirm_password'];

    $uppercase = preg_match('@[A-Z]@', $ps);
    $lowercase = preg_match('@[a-z]@', $ps);
    $number    = preg_match('@[0-9]@', $ps);
    $specialChars = preg_match('@[^\w]@', $ps);

    if (!$uppercase || !$lowercase || !$number || !$specialChars || strlen($ps) < 8) {
        $error = "Password must be strong: 8+ chars, with uppercase, lowercase, number, and symbol.";
    } else if ($ps !== $cps) {
        $error = "Passwords do not match.";
    } else {
        $stmt_user = $conn->prepare("SELECT username FROM login WHERE username=?");
        $stmt_user->bind_param("s", $ud);
        $stmt_user->execute();
        $stmt_user->store_result();
        if ($stmt_user->num_rows > 0) {
            $error = "Username already exists.";
        }
        $stmt_user->close();

        if (!$error) {
            $stmt_email = $conn->prepare("SELECT email FROM login WHERE email=?");
            $stmt_email->bind_param("s", $em);
            $stmt_email->execute();
            $stmt_email->store_result();
            if ($stmt_email->num_rows > 0) {
                $error = "Email already exists.";
            }
            $stmt_email->close();
        }

        if (!$error) {
            $otp = rand(100000, 999999);
            $_SESSION['otp'] = $otp;
            $_SESSION['pending_user'] = $ud;
            $_SESSION['pending_email'] = $em;
            $_SESSION['pending_password'] = $ps;

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'sandeephy2005@gmail.com';
                $mail->Password = 'ghlu uyuo whns rvdr';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('sandeephy2005@gmail.com', 'XPedia');
                $mail->addAddress($em, $ud);
                $mail->isHTML(true);
                $mail->Subject = 'XPedia OTP Verification Code';
                $mail->Body = "Your OTP is: <h2>$otp</h2>";

                $mail->send();
                $showOtpForm = true;
            } catch (Exception $e) {
                $error = "Failed to send OTP. Mailer Error: {$mail->ErrorInfo}";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up - XPedia</title>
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
                <li><a href="login.php">Login</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="form-box">
            <?php if ($showOtpForm): ?>
                <h2>Verify OTP</h2>
                <?php if ($otpError) echo "<p class='error-message'>$otpError</p>"; ?>
                <?php if ($otpSuccess) echo "<p class='success-message'>$otpSuccess</p>"; ?>
                <form method="post">
                    <div class="input-group">
                        <label for="otp">An OTP was sent to your email</label>
                        <input type="text" id="otp" name="otp" required>
                    </div>
                    <button type="submit" name="verify_otp" class="action-btn">Verify</button>
                </form>
                <form method="post" style="margin-top: 10px;">
                    <button type="submit" name="resend_otp" class="action-btn" style="background-color: #444;">Resend OTP</button>
                </form>
            <?php else: ?>
                <h2>Sign Up</h2>
                <?php if ($error) echo "<p class='error-message'>$error</p>"; ?>
                <form method="post">
                    <div class="input-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="input-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="input-group">
                        <label for="password">Create Password</label>
                        <input type="password" id="password" name="password" required>
                        <i class="fa-solid fa-eye-slash toggle-password" id="togglePassword"></i>
                    </div>
                    <div class="input-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <i class="fa-solid fa-eye-slash toggle-password" id="toggleConfirmPassword"></i>
                    </div>
                    <button type="submit" name="btn-insert" class="action-btn">Sign Up</button>
                </form>
                <div class="footer-text">
                    Already have an account? <a href="login.php">Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleConfirm = document.getElementById('toggleConfirmPassword');
        const confirmPasswordInput = document.getElementById('confirm_password');

        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        toggleConfirm.addEventListener('click', function () {
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>
