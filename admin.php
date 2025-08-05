<?php
session_start();

// Database connection
$servername = "localhost";
$username_db = "root";
$password_db = "";
$database = "game";

$conn = mysqli_connect($servername, $username_db, $password_db, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// --- Authorization Check ---
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$current_username = $_SESSION['username'];
$stmt = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
$stmt->bind_param("s", $current_username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || $user['is_admin'] != TRUE) {
    header("Location: index.php"); // Redirect if not an admin
    exit;
}
$conn->close();

// Optional: Retrieve a message from session
$message = '';
$message_type = '';
if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message']['text'];
    $message_type = $_SESSION['admin_message']['type'];
    unset($_SESSION['admin_message']); // Clear message after display
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - XPedia</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .container { max-width: 1100px; margin: 0 auto; padding: 120px 40px 40px 40px; }
        
        /* Standard Header */
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: auto; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover { color: #ffffff; }
        
        .page-title { font-size: 2.5rem; text-align: center; margin-bottom: 30px; }

        .admin-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }
        .admin-card {
            background-color: #1e1e1e;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #2b2b2b;
            text-align: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .admin-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        .admin-card h2 {
            font-size: 1.8rem;
            color: #0078d4;
            margin-bottom: 15px;
        }
        .admin-card p {
            color: #ccc;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        .card-button {
            display: inline-block;
            padding: 12px 25px;
            background-color: #0078d4;
            color: white;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.2s;
        }
        .card-button:hover { background-color: #005a9e; }
        .message { margin: 20px 0; padding: 15px; border-radius: 4px; font-weight: 600; }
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
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1 class="page-title">Admin Dashboard</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?= $message_type; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="admin-cards-grid">
            <div class="admin-card">
                <h2>Manage Users</h2>
                <p>View, add, delete, and modify user accounts and their administrative privileges.</p>
                <a href="admin_manage_users.php" class="card-button">Manage Users</a>
            </div>

            <div class="admin-card">
                <h2>Manage Comments</h2>
                <p>Review, edit, and delete all user-submitted comments to maintain content quality.</p>
                <a href="admin_manage_comments.php" class="card-button">Manage Comments</a>
            </div>
        </div>
    </div>
</body>
</html>