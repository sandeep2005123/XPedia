<?php
session_start();
// Use the PDO connection from your existing db.php file
require 'db.php'; 

// 1. AUTHENTICATION: Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];
$errors = [];
$success_message = '';

// 2. FORM HANDLING: Process new achievement submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $game_info = explode('|', $_POST['game_info'] ?? '');
    $game_id = $game_info[0] ?? null;
    $game_title = $game_info[1] ?? null;
    $achievement_title = trim($_POST['achievement_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $achieved_at = $_POST['achieved_at'] ?? null;

    // Basic validation
    if (empty($game_id) || empty($game_title)) {
        $errors[] = "Please select a game.";
    }
    if (empty($achievement_title)) {
        $errors[] = "Achievement title cannot be empty.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO user_achievements (username, game_id, game_title, achievement_title, description, achieved_at) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        if ($stmt->execute([$username, $game_id, $game_title, $achievement_title, $description, $achieved_at])) {
            // Use session flash message for success
            $_SESSION['success_message'] = "Achievement added successfully!";
            header("Location: achievements.php"); // PRG Pattern
            exit;
        } else {
            $errors[] = "Failed to add achievement. Please try again.";
        }
    }
}

// Check for a flash message from the session
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// 3. DATA FETCHING: Get data for the page
// Fetch games the user is tracking to populate the dropdown
$stmt_games = $pdo->prepare(
    "SELECT DISTINCT game_id, game_title FROM game_status WHERE username = ? ORDER BY game_title ASC"
);
$stmt_games->execute([$username]);
$user_games = $stmt_games->fetchAll(PDO::FETCH_ASSOC);

// Fetch all existing achievements for the user, grouped by game
$stmt_achievements = $pdo->prepare(
    "SELECT * FROM user_achievements WHERE username = ? ORDER BY game_title ASC, achieved_at DESC"
);
$stmt_achievements->execute([$username]);
$all_achievements_raw = $stmt_achievements->fetchAll(PDO::FETCH_ASSOC);

// Group achievements by game title for cleaner display
$achievements_by_game = [];
foreach ($all_achievements_raw as $ach) {
    $achievements_by_game[$ach['game_title']][] = $ach;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Achievements - XPedia</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        
        /* Using the same consistent header style */
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: auto; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }
        
        .container { max-width: 1100px; margin: 0 auto; padding: 120px 40px 40px 40px; }
        .page-title { font-size: 2.5rem; text-align: center; margin-bottom: 40px; }

        /* Form section styling */
        .form-section {
            background-color: #1e1e1e;
            padding: 2rem;
            border-radius: 8px;
            border: 1px solid #2b2b2b;
            margin-bottom: 40px;
        }
        .form-section summary {
            font-size: 1.5rem;
            font-weight: 600;
            cursor: pointer;
            list-style: none; /* Hide the default triangle */
        }
        .form-section summary::-webkit-details-marker { display: none; } /* Chrome/Safari */
        .form-section summary::before { content: '\f0fe'; font-family: 'Font Awesome 6 Free'; font-weight: 900; margin-right: 15px; color: #0078d4; }
        .form-section[open] > summary::before { content: '\f146'; }
        .achievement-form { margin-top: 2rem; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-group label { margin-bottom: 0.5rem; color: #ccc; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea {
            padding: 12px; background-color: #2c2c2c; border: 1px solid #444; border-radius: 4px; color: #fff; font-size: 1rem;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .action-btn { padding: 12px 25px; background-color: #0078d4; color: #fff; border-radius: 25px; font-weight: 600; border: none; cursor: pointer; transition: background-color 0.2s; }
        .action-btn:hover { background-color: #005a9e; }
        
        /* Achievements display styling */
        .game-group { margin-bottom: 2.5rem; }
        .game-group-title { font-size: 1.8rem; font-weight: 600; color: #0078d4; border-bottom: 2px solid #2b2b2b; padding-bottom: 10px; margin-bottom: 1.5rem; }
        .achievement-card {
            background-color: #1e1e1e; border-left: 4px solid #0078d4; border-radius: 0 4px 4px 0; padding: 1rem; margin-bottom: 1rem;
        }
        .achievement-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
        .achievement-title { font-size: 1.25rem; font-weight: 600; }
        .achievement-date { font-size: 0.9rem; color: #aaa; }
        .achievement-desc { color: #ccc; line-height: 1.6; }
        .no-achievements { text-align: center; color: #888; font-size: 1.2rem; padding: 2rem; }

        /* Alerts */
        .alert { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; border: 1px solid transparent; }
        .alert-danger { background-color: #d9534f20; border-color: #d9534f; color: #f0c9c8; }
        .alert-success { background-color: #5cb85c20; border-color: #5cb85c; color: #c8f0c8; }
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
                <li><a href="profile.php">My Dashboard</a></li>
                <li><a href="achievements.php" class="active">Achievements</a></li> <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1 class="page-title">My Achievements</h1>

        <details class="form-section" open>
            <summary>Add a New Achievement</summary>
            <form action="achievements.php" method="POST" class="achievement-form">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="game_info">Game</label>
                        <select name="game_info" id="game_info" required>
                            <option value="" disabled selected>Select from your tracked games...</option>
                            <?php foreach ($user_games as $game): ?>
                                <option value="<?= $game['game_id'] ?>|<?= htmlspecialchars($game['game_title']) ?>">
                                    <?= htmlspecialchars($game['game_title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="achievement_title">Achievement Title</label>
                        <input type="text" id="achievement_title" name="achievement_title" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="description">Description (How you got it)</label>
                        <textarea id="description" name="description"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="achieved_at">Date Achieved</label>
                        <input type="date" id="achieved_at" name="achieved_at">
                    </div>
                </div>

                <div style="margin-top: 1.5rem; text-align: right;">
                    <button type="submit" class="action-btn">Save Achievement</button>
                </div>
            </form>
        </details>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success" id="success-alert"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <div class="achievements-list">
            <?php if (empty($achievements_by_game)): ?>
                <p class="no-achievements">You haven't added any achievements yet. Use the form above to get started!</p>
            <?php else: ?>
                <?php foreach ($achievements_by_game as $game_title => $achievements): ?>
                    <div class="game-group">
                        <h2 class="game-group-title"><?= htmlspecialchars($game_title) ?></h2>
                        <?php foreach ($achievements as $ach): ?>
                            <div class="achievement-card">
                                <div class="achievement-header">
                                    <h3 class="achievement-title"><?= htmlspecialchars($ach['achievement_title']) ?></h3>
                                    <?php if ($ach['achieved_at']): ?>
                                        <span class="achievement-date">
                                            <i class="fas fa-calendar-check"></i> 
                                            <?= date('M d, Y', strtotime($ach['achieved_at'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($ach['description'])): ?>
                                    <p class="achievement-desc"><?= nl2br(htmlspecialchars($ach['description'])) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Optional: Auto-hide the success message after a few seconds
        const successAlert = document.getElementById('success-alert');
        if (successAlert) {
            setTimeout(() => {
                successAlert.style.transition = 'opacity 0.5s ease';
                successAlert.style.opacity = '0';
                setTimeout(() => successAlert.style.display = 'none', 500);
            }, 5000); // 5 seconds
        }
    </script>
</body>
</html>