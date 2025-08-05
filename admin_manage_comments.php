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
$stmt_auth = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
$stmt_auth->bind_param("s", $current_username);
$stmt_auth->execute();
$result_auth = $stmt_auth->get_result();
$user = $result_auth->fetch_assoc();
$stmt_auth->close();

if (!$user || $user['is_admin'] != TRUE) {
    header("Location: index.php");
    exit;
}

// --- Admin Functions Logic ---
$message = '';
$message_type = '';

// Handle Comment Deletion
if (isset($_POST['delete_comment'])) {
    $comment_id_to_delete = $_POST['comment_id_to_delete'];
    $stmt_delete = $conn->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt_delete->bind_param("i", $comment_id_to_delete);
    if ($stmt_delete->execute()) {
        $message = "Comment deleted successfully.";
        $message_type = "success";
    } else {
        $message = "Error deleting comment.";
        $message_type = "error";
    }
    $stmt_delete->close();
    $_SESSION['admin_message'] = ['text' => $message, 'type' => $message_type];
    header("Location: admin_manage_comments.php");
    exit;
}

// Handle Comment Edit
if (isset($_POST['edit_comment_submit'])) {
    $edit_comment_id = $_POST['edit_comment_id'];
    $new_comment_text = $_POST['new_comment_text'];
    $new_rating = $_POST['new_rating'];

    $stmt_update = $conn->prepare("UPDATE reviews SET comment = ?, rating = ? WHERE id = ?");
    $stmt_update->bind_param("sii", $new_comment_text, $new_rating, $edit_comment_id);
    if ($stmt_update->execute()) {
        $message = "Comment updated successfully.";
        $message_type = "success";
    } else {
        $message = "Error updating comment.";
        $message_type = "error";
    }
    $stmt_update->close();
    $_SESSION['admin_message'] = ['text' => $message, 'type' => $message_type];
    header("Location: admin_manage_comments.php");
    exit;
}

// Retrieve message from session
if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message']['text'];
    $message_type = $_SESSION['admin_message']['type'];
    unset($_SESSION['admin_message']);
}

// Fetch all comments for display
$comments = [];
$comments_result = mysqli_query($conn, "SELECT id, game_id, game_slug, user_name, rating, comment, created_at FROM reviews ORDER BY created_at DESC");
if ($comments_result) {
    while ($row = mysqli_fetch_assoc($comments_result)) {
        $comments[] = $row;
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Comments - XPedia Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .container { max-width: 1200px; margin: 0 auto; padding: 120px 40px 40px 40px; }
        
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
        .action-btn {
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
        .edit-btn { background-color: #5bc0de; }
        .edit-btn:hover { opacity: 0.9; }

        /* Edit Modal Styles */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1001; }
        .edit-comment-form {
            background: #1e1e1e;
            padding: 30px;
            border-radius: 8px;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1002;
            width: 90%;
            max-width: 500px;
        }
        .edit-comment-form h3 { margin-bottom: 20px; font-size: 1.5rem; }
        .edit-comment-form label { display: block; margin-bottom: 5px; color: #aaa; }
        .edit-comment-form input, .edit-comment-form textarea, .edit-comment-form select { width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 4px; border: 1px solid #444; background-color: #2b2b2b; color: #fff; }
        .edit-comment-form input[readonly] { background-color: #333; cursor: not-allowed; }
        .edit-comment-form .form-actions { display: flex; gap: 10px; justify-content: flex-end; }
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
        <h1 class="page-title">Manage Comments</h1>
        
        <?php if (!empty($message)): ?>
            <div class="message <?= $message_type; ?>"><?= htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (!empty($comments)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Date</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $comment): ?>
                        <tr>
                            <td><?= htmlspecialchars($comment['id']); ?></td>
                            <td><?= htmlspecialchars($comment['user_name']); ?></td>
                            <td><?= htmlspecialchars($comment['rating']); ?></td>
                            <td><?= htmlspecialchars(mb_strimwidth($comment['comment'], 0, 80, "...")); ?></td>
                            <td><?= htmlspecialchars(date('Y-m-d', strtotime($comment['created_at']))); ?></td>
                            <td style="text-align: center;">
                                <button class="action-btn edit-btn" onclick='showEditForm(<?= json_encode($comment); ?>)'>Edit</button>
                                <form method="post" class="action-form" onsubmit="return confirm('Delete this comment?');">
                                    <input type="hidden" name="comment_id_to_delete" value="<?= $comment['id']; ?>">
                                    <button type="submit" name="delete_comment" class="action-btn delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No comments found.</p>
        <?php endif; ?>
    </div>

    <div id="editCommentModal" class="modal-overlay">
        <div class="edit-comment-form">
            <h3>Edit Comment</h3>
            <form method="post">
                <input type="hidden" id="edit_comment_id" name="edit_comment_id">
                <label>User:</label>
                <input type="text" id="edit_user_name" readonly>
                <label for="new_rating">Rating:</label>
                <select id="new_rating" name="new_rating" required>
                    <option value="1">1 Star</option><option value="2">2 Stars</option><option value="3">3 Stars</option><option value="4">4 Stars</option><option value="5">5 Stars</option>
                </select>
                <label for="new_comment_text">Comment:</label>
                <textarea id="new_comment_text" name="new_comment_text" rows="5" required></textarea>
                <div class="form-actions">
                    <button type="button" class="action-btn" style="background-color: #555;" onclick="document.getElementById('editCommentModal').style.display='none';">Cancel</button>
                    <button type="submit" name="edit_comment_submit" class="action-btn" style="background-color: #107c10;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showEditForm(commentData) {
            document.getElementById('edit_comment_id').value = commentData.id;
            document.getElementById('edit_user_name').value = commentData.user_name;
            document.getElementById('new_rating').value = commentData.rating;
            document.getElementById('new_comment_text').value = commentData.comment;
            document.getElementById('editCommentModal').style.display = 'block';
        }
    </script>
</body>
</html>