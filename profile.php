<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
$username = htmlspecialchars($_SESSION['username']);

$updateMessage = '';
$messageType = '';

if (isset($_SESSION['update_message'])) {
    $updateMessage = $_SESSION['update_message'];
    $messageType = $_SESSION['message_type'];
    unset($_SESSION['update_message']);
    unset($_SESSION['message_type']);
}

// Database connection
$conn = new mysqli("localhost", "root", "", "game");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch profile image path
$stmt = $conn->prepare("SELECT profile_image FROM login WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

$imagePath = (!empty($row['profile_image']) && file_exists($row['profile_image'])) ? $row['profile_image'] : 'uploads/default_avatar.jpg';

// This is needed for the header's admin link
$is_admin_current_user = false;
$stmt_admin = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
$stmt_admin->bind_param("s", $username);
$stmt_admin->execute();
if ($admin_data = $stmt_admin->get_result()->fetch_assoc()) {
    if ($admin_data['is_admin'] == TRUE) $is_admin_current_user = true;
}
$stmt_admin->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $username; ?>'s Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .container { max-width: 800px; margin: 0 auto; padding: 120px 40px 40px 40px; }
        
        /* Header styles from your other pages */
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: 50px; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }
        .header-actions { margin-left: auto; display: flex; align-items: center; gap: 15px; }
        .action-btn { padding: 9px 20px; background-color: #0078d4; color: #fff; text-decoration: none; border-radius: 20px; font-weight: 600; border: none; cursor: pointer; }

        /* Profile Box */
        .profile-box {
            background-color: #1e1e1e;
            padding: 40px;
            border-radius: 8px;
            text-align: center;
        }
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #0078d4;
            margin-bottom: 20px;
        }
        h1 {
            font-size: 2.2rem;
            margin-bottom: 30px;
        }
        .profile-actions {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 30px;
        }
        .profile-btn {
            display: inline-block;
            padding: 12px 25px;
            background-color: #333;
            color: white;
            border: none;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.2s;
        }
        .profile-btn:hover { background-color: #444; }
        .logout-btn { background-color: #d9534f; }
        .logout-btn:hover { background-color: #c9302c; }

        /* Edit Form */
        .edit-profile-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid #333;
            text-align: left;
        }
        .edit-profile-section h2 { text-align: center; margin-bottom: 20px; }
        .review-form label { display: block; margin: 15px 0 5px; }
        .review-form input {
            width: 100%;
            padding: 12px;
            background-color: #2b2b2b;
            border: 1px solid #444;
            border-radius: 4px;
            color: #fff;
            font-size: 16px;
        }
        .message { margin-top: 20px; padding: 12px; border-radius: 4px; }
        .message.success { background-color: #107c10; }
        .message.error { background-color: #d9534f; }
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
                <li><a href="platforms.php">Platforms</a></li>
            </ul>
        </nav>
        <div class="header-actions">
            </div>
    </header>

    <div class="container">
        <div class="profile-box">
            <img src="<?= htmlspecialchars($imagePath) ?>" alt="Profile Image" class="avatar">
            <h1>Welcome, <?= $username; ?></h1>

            <div class="profile-actions">
                <a href="dashboard.php" class="profile-btn">My Games</a>
                <a href="library.php" class="profile-btn">View Library</a>
                <a href="wishlist.php" class="profile-btn">View Wishlist</a>
                <a href="#" class="profile-btn" id="editProfileBtn">Edit Profile</a>
                <a href="logout.php" class="profile-btn logout-btn">Logout</a>
            </div>

            <?php if (!empty($updateMessage)): ?>
                <div class="message <?= $messageType; ?>"><?= $updateMessage; ?></div>
            <?php endif; ?>

            <div class="edit-profile-section" id="editProfileSection" style="display:none;">
                <h2>Edit Profile</h2>
                <form action="update_profile.php" method="POST" class="review-form">
                    <p style="text-align: center; color: #aaa; margin-bottom: 20px;">
                        Enter your current password to confirm any changes.
                    </p>
                    <label for="current_password">Current Password:</label>
                    <input type="password" id="current_password" name="current_password" required>
                    
                    <label for="new_username">Change Username:</label>
                    <input type="text" id="new_username" name="new_username" placeholder="Leave blank to keep current">
                    
                    <label for="new_password">New Password:</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Leave blank to keep current">
                    
                    <button type="submit" class="action-btn" style="width: 100%; margin-top: 20px;">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('editProfileBtn').addEventListener('click', function(e) {
            e.preventDefault();
            var editSection = document.getElementById('editProfileSection');
            editSection.style.display = (editSection.style.display === 'none') ? 'block' : 'none';
        });
    </script>
</body>
</html>