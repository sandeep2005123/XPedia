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

// --- Admin Functions Logic (User Management) ---
$message = '';
$message_type = '';

// Handle User Deletion
if (isset($_POST['delete_user'])) {
    $user_to_delete = $_POST['user_to_delete'];
    if ($user_to_delete === $current_username) {
        $message = "You cannot delete your own admin account!";
        $message_type = "error";
    } else {
        $stmt_delete = $conn->prepare("DELETE FROM login WHERE username = ?");
        $stmt_delete->bind_param("s", $user_to_delete);
        if ($stmt_delete->execute()) {
            $message = "User '{$user_to_delete}' deleted successfully.";
            $message_type = "success";
        } else {
            $message = "Error deleting user: " . $stmt_delete->error;
            $message_type = "error";
        }
        $stmt_delete->close();
    }
    $_SESSION['admin_message'] = ['text' => $message, 'type' => $message_type];
    header("Location: admin_manage_users.php");
    exit;
}

// Handle Admin Status Toggle
if (isset($_POST['toggle_admin'])) {
    $user_to_toggle = $_POST['user_to_toggle'];
    $current_admin_status = filter_var($_POST['current_admin_status'], FILTER_VALIDATE_BOOLEAN);

    if ($user_to_toggle === $current_username && $current_admin_status === TRUE) {
        $message = "You cannot demote your own admin account!";
        $message_type = "error";
    } else {
        $new_admin_status = !$current_admin_status;
        $stmt_toggle = $conn->prepare("UPDATE login SET is_admin = ? WHERE username = ?");
        $stmt_toggle->bind_param("is", $new_admin_status, $user_to_toggle);
        if ($stmt_toggle->execute()) {
            $status_text = $new_admin_status ? "promoted to admin" : "demoted from admin";
            $message = "User '{$user_to_toggle}' {$status_text} successfully.";
            $message_type = "success";
        } else {
            $message = "Error toggling admin status: " . $stmt_toggle->error;
            $message_type = "error";
        }
        $stmt_toggle->close();
    }
    $_SESSION['admin_message'] = ['text' => $message, 'type' => $message_type];
    header("Location: admin_manage_users.php");
    exit;
}

// Retrieve message from session
if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message']['text'];
    $message_type = $_SESSION['admin_message']['type'];
    unset($_SESSION['admin_message']);
}

// Fetch all users for display
$users = [];
$users_result = mysqli_query($conn, "SELECT username, email, is_admin FROM login ORDER BY username ASC");
if ($users_result) {
    while ($row = mysqli_fetch_assoc($users_result)) {
        $users[] = $row;
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - XPedia Admin</title>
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
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; }

        .page-title { font-size: 2.5rem; text-align: center; margin-bottom: 20px; }
        .admin-nav { text-align: center; margin-bottom: 30px; }
        .admin-nav a { color: #0078d4; text-decoration: none; font-weight: 600; margin: 0 15px; }
        
        .message { margin: 20px 0; padding: 15px; border-radius: 4px; font-weight: 600; }
        .message.success { background-color: #107c10; }
        .message.error { background-color: #d9534f; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #333; }
        th { background-color: #1e1e1e; }
        tr:nth-child(even) { background-color: #1a1a1a; }
        
        .action-form { display: inline-block; margin: 0 5px; }
        .action-form button {
            padding: 8px 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: white;
            transition: background-color 0.2s;
        }
        .delete-btn { background-color: #d9534f; }
        .delete-btn:hover { background-color: #c9302c; }
        .toggle-admin-btn { background-color: #5bc0de; }
        .toggle-admin-btn.demote { background-color: #f0ad4e; }
        .toggle-admin-btn:hover { opacity: 0.9; }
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
                <li><a href="admin.php">Admin Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1 class="page-title">Manage Users</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?= $message_type; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($users)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Admin?</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user_row): ?>
                        <tr>
                            <td><?= htmlspecialchars($user_row['username']); ?></td>
                            <td><?= htmlspecialchars($user_row['email']); ?></td>
                            <td><?= $user_row['is_admin'] ? 'Yes' : 'No'; ?></td>
                            <td style="text-align: center;">
                                <form method="post" class="action-form" onsubmit="return confirm('Delete user <?= htmlspecialchars($user_row['username']); ?>?');">
                                    <input type="hidden" name="user_to_delete" value="<?= htmlspecialchars($user_row['username']); ?>">
                                    <button type="submit" name="delete_user" class="delete-btn">Delete</button>
                                </form>
                                <form method="post" class="action-form" onsubmit="return confirm('Change admin status for <?= htmlspecialchars($user_row['username']); ?>?');">
                                    <input type="hidden" name="user_to_toggle" value="<?= htmlspecialchars($user_row['username']); ?>">
                                    <input type="hidden" name="current_admin_status" value="<?= $user_row['is_admin'] ? 'true' : 'false'; ?>">
                                    <button type="submit" name="toggle_admin" class="toggle-admin-btn <?= $user_row['is_admin'] ? 'demote' : ''; ?>">
                                        <?= $user_row['is_admin'] ? 'Demote' : 'Make Admin'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No users found in the database.</p>
        <?php endif; ?>
    </div>
</body>
</html>