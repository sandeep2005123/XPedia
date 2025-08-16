<?php
session_start();
require 'db.php';

// Redirect if not logged in or if ID is not provided
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
if (!isset($_GET['id'])) {
    header("Location: profile.php"); // Corrected to profile.php to match nav
    exit;
}

$id = $_GET['id'];
$username = $_SESSION['username'];

$stmt = $pdo->prepare("SELECT * FROM game_status WHERE id = ? AND username = ?");
$stmt->execute([$id, $username]);
$game = $stmt->fetch();

// If the game status doesn't exist or doesn't belong to the user, redirect them.
if (!$game) {
    header("Location: profile.php"); // Corrected to profile.php to match nav
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Status: <?= htmlspecialchars($game['game_title']) ?> - XPedia</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        
        /* Standard Header from previous file */
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: auto; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }
        
        /* Form container and styles */
        .edit-container { max-width: 650px; margin: 0 auto; padding: 120px 40px 40px 40px; }
        .page-title { font-size: 2.2rem; text-align: center; margin-bottom: 20px; font-weight: 700;}
        .page-subtitle { text-align: center; color: #aaa; margin-bottom: 40px; font-size: 1.1rem; }
        
        .form-card {
            background-color: #1e1e1e;
            padding: 2.5rem;
            border-radius: 8px;
            border: 1px solid #2b2b2b;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #ccc;
            font-weight: 600;
        }
        
        input[type="number"],
        input[type="date"],
        select {
            width: 100%;
            padding: 12px;
            background-color: #2c2c2c;
            border: 1px solid #444;
            border-radius: 4px;
            color: #fff;
            font-size: 1rem;
            font-family: 'Segoe UI', sans-serif;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #0078d4;
            box-shadow: 0 0 0 3px rgba(0, 120, 212, 0.3);
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
        }

        /* Action Buttons */
        .action-buttons {
            margin-top: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .action-btn {
            width: 100%;
            padding: 12px 25px;
            background-color: #0078d4;
            color: #fff;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            text-align: center;
            font-size: 1rem;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        .action-btn:hover {
            background-color: #005a9e;
            transform: translateY(-2px);
        }
        
        .back-link {
            color: #a0a0a0;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .back-link:hover {
            color: #0078d4;
            text-decoration: underline;
        }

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
                <li><a href="library.php">My Library</a></li>
                <li><a href="profile.php" class="active">My Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="edit-container">
        <h1 class="page-title">Edit Game Status</h1>
        <p class="page-subtitle">Updating: <strong><?= htmlspecialchars($game['game_title']) ?></strong></p>

        <div class="form-card">
            <form method="POST" action="update_game_status.php">
                <input type="hidden" name="id" value="<?= $game['id'] ?>">

                <div class="form-group">
                    <label for="status">Status:</label>
                    <select name="status" id="status" required>
                        <?php 
                        $options = ['Playing', 'Completed','Dropped'];
                        foreach ($options as $option): ?>
                            <option value="<?= $option ?>" <?= ($game['status'] === $option) ? 'selected' : '' ?>><?= $option ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="hours_played">Hours Played:</label>
                    <input type="number" id="hours_played" step="0.1" name="hours_played" value="<?= htmlspecialchars($game['hours_played'] ?? 0) ?>" placeholder="e.g., 45.5">
                </div>

                <div class="form-group">
                    <label for="started_at">Start Date:</label>
                    <input type="date" id="started_at" name="started_at" value="<?= htmlspecialchars($game['started_at'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="finished_at">Finish Date:</label>
                    <input type="date" id="finished_at" name="finished_at" value="<?= htmlspecialchars($game['finished_at'] ?? '') ?>">
                </div>

                <div class="action-buttons">
                    <button type="submit" class="action-btn">Update Game</button>
                    <a href="profile.php" class="back-link">Cancel and Go Back</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>