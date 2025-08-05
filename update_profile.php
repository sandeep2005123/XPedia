<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

// Database connection details
$servername = "localhost";
$db_username = "root"; // Use a different variable name to avoid conflict with session username
$db_password = "";
$database = "game";

$conn = mysqli_connect($servername, $db_username, $db_password, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Include PHPMailer for email verification
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$current_user_username = $_SESSION['username'];
$updateMessage = '';
$messageType = 'error'; // Default to error

// Fetch current user details from DB to verify current password and get email
$stmt = $conn->prepare("SELECT password, email FROM login WHERE username = ?");
$stmt->bind_param("s", $current_user_username);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

$stored_hashed_password = $user_data['password'];
$stored_email = $user_data['email'];

// Check if an OTP verification is pending
if (isset($_SESSION['otp_for_email_change'])) {
    // This block handles OTP verification after email change request
    if (isset($_POST['verify_email_otp'])) {
        $entered_otp = $_POST['email_otp'];
        if ($entered_otp == $_SESSION['otp_for_email_change']) {
            $new_email_to_update = $_SESSION['pending_new_email'];

            // Update email in the database
            $stmt = $conn->prepare("UPDATE login SET email = ? WHERE username = ?");
            $stmt->bind_param("ss", $new_email_to_update, $current_user_username);
            if ($stmt->execute()) {
                $updateMessage = "Email updated successfully!";
                $messageType = "success";
                unset($_SESSION['otp_for_email_change']);
                unset($_SESSION['pending_new_email']);
            } else {
                $updateMessage = "Failed to update email in database: " . $stmt->error;
                $messageType = "error";
            }
            $stmt->close();
            // Redirect back to profile page after OTP verification
            $_SESSION['update_message'] = $updateMessage;
            $_SESSION['message_type'] = $messageType;
            header("Location: profile.php");
            exit;
        } else {
            $updateMessage = "Invalid OTP for email change. Please try again.";
            $messageType = "error";
            $_SESSION['update_message'] = $updateMessage;
            $_SESSION['message_type'] = $messageType;
            // You might want to display the OTP form again here, or simply redirect with error
            header("Location: profile.php?action=verify_email_otp"); // Indicate that OTP form should be shown again
            exit;
        }
    } else if (isset($_POST['resend_email_otp'])) {
        // Resend OTP logic for email change
        $new_email_for_resend = $_SESSION['pending_new_email'];
        $otp = rand(100000, 999999);
        $_SESSION['otp_for_email_change'] = $otp;

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'sandeephy2005@gmail.com'; // Your Gmail address
            $mail->Password   = 'ghlu uyuo whns rvdr'; // Your App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('sandeephy2005@gmail.com', 'Xpedia');
            $mail->addAddress($new_email_for_resend, $current_user_username);
            $mail->isHTML(true);
            $mail->Subject = 'Xpedia Email Change OTP (Resent)';
            $mail->Body    = "Hello <b>{$current_user_username}</b>,<br><br>Your new OTP for email change is: <h2>$otp</h2><br>Please enter it on the website to confirm your new email.<br><br>Thanks,<br>Xpedia Team";

            $mail->send();
            $updateMessage = "A new OTP has been sent to your email for verification.";
            $messageType = "success";
        } catch (Exception $e) {
            $updateMessage = "Failed to resend OTP. Mailer Error: {$mail->ErrorInfo}";
            $messageType = "error";
        }
        $_SESSION['update_message'] = $updateMessage;
        $_SESSION['message_type'] = $messageType;
        header("Location: profile.php?action=verify_email_otp"); // Redirect to show OTP form
        exit;
    }
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['verify_email_otp']) && !isset($_POST['resend_email_otp'])) {
    $current_password_input = $_POST['current_password'] ?? '';
    $new_username_input = trim($_POST['new_username'] ?? '');
    $new_email_input = trim($_POST['new_email'] ?? '');
    $new_password_input = $_POST['new_password'] ?? '';
    $confirm_new_password_input = $_POST['confirm_new_password'] ?? '';

    $changes_attempted = !empty($new_username_input) || !empty($new_email_input) || !empty($new_password_input);

    if ($changes_attempted) {
        // Step 1: Verify current password
        // Use password_verify if your stored_hashed_password is actually hashed
        // For the provided login.php, passwords are stored plaintext, so we compare directly
        if ($current_password_input !== $stored_hashed_password) {
             // If login.php hashes passwords, use: if (!password_verify($current_password_input, $stored_hashed_password)) {
            $updateMessage = "Incorrect current password. Please try again.";
            $_SESSION['update_message'] = $updateMessage;
            $_SESSION['message_type'] = $messageType;
            header("Location: profile.php");
            exit;
        }

        // --- Update Username ---
        if (!empty($new_username_input)) {
            if ($new_username_input === $current_user_username) {
                $updateMessage = "New username is the same as your current username. No change made.";
                $messageType = "info";
            } else {
                // Check if new username already exists
                $stmt = $conn->prepare("SELECT username FROM login WHERE username = ?");
                $stmt->bind_param("s", $new_username_input);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $updateMessage = "Username '{$new_username_input}' already taken. Please choose another.";
                    $messageType = "error";
                } else {
                    $stmt_update = $conn->prepare("UPDATE login SET username = ? WHERE username = ?");
                    $stmt_update->bind_param("ss", $new_username_input, $current_user_username);
                    if ($stmt_update->execute()) {
                        $_SESSION['username'] = $new_username_input; // Update session username
                        $current_user_username = $new_username_input; // Update for subsequent operations in this script
                        $updateMessage .= "Username updated successfully! ";
                        $messageType = "success";
                    } else {
                        $updateMessage .= "Failed to update username: " . $stmt_update->error;
                        $messageType = "error";
                    }
                    $stmt_update->close();
                }
                $stmt->close();
            }
        }

        // --- Update Email ---
        if (!empty($new_email_input)) {
            if ($new_email_input === $stored_email) {
                $updateMessage .= "New email is the same as your current email. No change made.";
                $messageType = "info"; // Keep it info if other changes were successful, or reset to success
            } else {
                // Check if new email already exists
                $stmt = $conn->prepare("SELECT email FROM login WHERE email = ?");
                $stmt->bind_param("s", $new_email_input);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $updateMessage .= "Email '{$new_email_input}' is already registered to another account.";
                    $messageType = "error";
                } else {
                    // Send OTP for email change verification
                    $otp = rand(100000, 999999);
                    $_SESSION['otp_for_email_change'] = $otp;
                    $_SESSION['pending_new_email'] = $new_email_input;

                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'sandeephy2005@gmail.com'; // Your Gmail address
                        $mail->Password   = 'ghlu uyuo whns rvdr'; // Your App Password
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;

                        $mail->setFrom('sandeephy2005@gmail.com', 'Xpedia');
                        $mail->addAddress($new_email_input, $current_user_username);
                        $mail->isHTML(true);
                        $mail->Subject = 'Xpedia Email Change Verification OTP';
                        $mail->Body    = "Hello <b>{$current_user_username}</b>,<br><br>Your OTP to verify your new email ({$new_email_input}) is: <h2>$otp</h2><br>Please enter it on the website to confirm.<br><br>Thanks,<br>Xpedia Team";

                        $mail->send();
                        $updateMessage .= "OTP sent to your new email for verification. Please check your inbox and follow the instructions.";
                        $messageType = "success"; // Set to success as OTP sending was successful
                        // Redirect to a specific state in profile.php to show OTP form
                        $_SESSION['update_message'] = $updateMessage;
                        $_SESSION['message_type'] = $messageType;
                        header("Location: profile.php?action=verify_email_otp");
                        exit;
                    } catch (Exception $e) {
                        $updateMessage .= "Failed to send OTP for email change. Mailer Error: {$mail->ErrorInfo}";
                        $messageType = "error";
                    }
                }
                $stmt->close();
            }
        }

        // --- Update Password ---
        if (!empty($new_password_input)) {
            if ($new_password_input !== $confirm_new_password_input) {
                $updateMessage .= "New passwords do not match. ";
                $messageType = "error";
            } else {
                // Password strength validation (server-side)
                $uppercase = preg_match('@[A-Z]@', $new_password_input);
                $lowercase = preg_match('@[a-z]@', $new_password_input);
                $number    = preg_match('@[0-9]@', $new_password_input);
                $specialChars = preg_match('@[^\w]@', $new_password_input);

                if (!$uppercase || !$lowercase || !$number || !$specialChars || strlen($new_password_input) < 8) {
                    $updateMessage .= "New password must be at least 8 characters and include at least one uppercase letter, one lowercase letter, one number, and one special character. ";
                    $messageType = "error";
                } else {
                    // Hash the new password (important!)
                    $hashed_new_password = password_hash($new_password_input, PASSWORD_DEFAULT);
                    // For the current login.php and signup.php, passwords are stored as plaintext.
                    // If you change this to store hashed passwords, uncomment the line above and use $hashed_new_password in the query.
                    // Otherwise, for consistency with your current setup, store plaintext:
                    $password_to_store = $new_password_input; // If you are not hashing passwords in the DB

                    $stmt = $conn->prepare("UPDATE login SET password = ? WHERE username = ?");
                    $stmt->bind_param("ss", $password_to_store, $current_user_username); // Use $password_to_store or $hashed_new_password
                    if ($stmt->execute()) {
                        $updateMessage .= "Password updated successfully! ";
                        if ($messageType !== "error") $messageType = "success"; // Only set to success if no other errors
                    } else {
                        $updateMessage .= "Failed to update password: " . $stmt->error;
                        $messageType = "error";
                    }
                    $stmt->close();
                }
            }
        }

        // If no specific update message was set but changes were attempted, assume general success
        if (empty($updateMessage) && $changes_attempted) {
             $updateMessage = "No valid changes were submitted or changes were already applied.";
             $messageType = "info";
        }
        
    } else {
        $updateMessage = "No changes requested.";
        $messageType = "info";
    }

    // Set session messages and redirect back to profile page
    $_SESSION['update_message'] = $updateMessage;
    $_SESSION['message_type'] = $messageType;
    header("Location: profile.php");
    exit;
}

// Handle OTP verification form if redirected with action=verify_email_otp
if (isset($_GET['action']) && $_GET['action'] === 'verify_email_otp' && isset($_SESSION['otp_for_email_change'])) {
    // This part ensures the OTP form is displayed on profile.php after a redirect for email change
    // You would need to add a conditional display in profile.php HTML based on $_GET['action']
    // For now, it just ensures the session variables are correct for the previous update message
    $updateMessage = $_SESSION['update_message'] ?? "Please enter the OTP sent to your new email to verify.";
    $messageType = $_SESSION['message_type'] ?? "info";
    // This output is not ideal as it's a backend file, but needed if profile.php displays content based on this
    // It's better to manage this display entirely within profile.php based on session state.
}

mysqli_close($conn);
?>