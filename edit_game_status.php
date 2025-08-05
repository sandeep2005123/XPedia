<?php
session_start();
require 'db.php';

// Redirect if not logged in or if ID is not provided
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id = $_GET['id'];
$username = $_SESSION['username'];

$stmt = $pdo->prepare("SELECT * FROM game_status WHERE id = ? AND username = ?");
$stmt->execute([$id, $username]);
$game = $stmt->fetch();

// If the game status doesn't exist or doesn't belong to the user, redirect them.
if (!$game) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Game Status - XPedia</title>
    <link rel="stylesheet" href="css/common_styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #0e111a;
            color: #e0e0e0;
            font-family: 'Poppins', sans-serif;
            padding-top: 120px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        .form-container {
            background-color: #1a1e2b;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            width: 100%;
            max-width: 600px;
            margin-bottom: 40px;
        }

        h2 {
            color: #72efdd;
            text-align: center;
            margin-bottom: 2rem;
            font-size: 2rem;
            text-shadow: 0 0 10px rgba(114, 239, 221, 0.4);
        }

        .form-row {
            margin-bottom: 1.5rem;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 0.5rem;
            color: #f72585; /* Pink labels */
        }

        input[type="number"],
        input[type="date"],
        select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #3a3a4d;
            border-radius: 10px;
            background-color: #2a2a3f;
            color: #e0e0e0;
            font-size: 1rem;
            box-sizing: border-box;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #72efdd;
            box-shadow: 0 0 0 3px rgba(114, 239, 221, 0.2);
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(0.8);
        }

        .action-buttons {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        .update-btn {
            background: linear-gradient(45deg, #f72585, #b5179e);
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(247, 37, 133, 0.4);
        }

        .update-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(247, 37, 133, 0.6);
        }
        
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            color: #72efdd;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">X<span class="text-accent">Pedia</span></a>
            <nav>
                <ul class="nav-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="library.php">My Library</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="form-container">
        <h2>Update: <?= htmlspecialchars($game['game_title']) ?></h2>
        <form method="POST" action="update_game_status.php">
            <input type="hidden" name="id" value="<?= $game['id'] ?>">

            <div class="form-row">
                <label for="status">Status:</label>
                <select name="status" id="status" required>
                    <?php 
                    // Added "On Hold" to the list for consistency
                    $options = ['Playing', 'Completed', 'Dropped', 'On Hold', 'Wishlist'];
                    foreach ($options as $option): ?>
                        <option value="<?= $option ?>" <?= ($game['status'] === $option) ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <label for="hours_played">Hours Played:</label>
                <input type="number" id="hours_played" step="0.1" name="hours_played" value="<?= htmlspecialchars($game['hours_played'] ?? 0) ?>">
            </div>

            <div class="form-row">
                <label for="started_at">Started At:</label>
                <input type="date" id="started_at" name="started_at" value="<?= htmlspecialchars($game['started_at'] ?? '') ?>">
            </div>

            <div class="form-row">
                <label for="finished_at">Finished At:</label>
                <input type="date" id="finished_at" name="finished_at" value="<?= htmlspecialchars($game['finished_at'] ?? '') ?>">
            </div>

            <div class="action-buttons">
                <button type="submit" class="update-btn">Update Status</button>
            </div>
        </form>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

</body>
</html>