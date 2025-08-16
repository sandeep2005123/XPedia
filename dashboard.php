<?php
session_start();
require 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

// This query already fetches all the necessary data, including the dates.
$stmt = $pdo->prepare("
    SELECT 
        gs.*, 
        lib.game_image 
    FROM 
        game_status gs
    LEFT JOIN 
        library lib ON gs.game_id = lib.game_id AND gs.username = lib.username
    WHERE 
        gs.username = ? 
    ORDER BY 
        FIELD(gs.status, 'Playing', 'On Hold', 'Completed', 'Dropped'), gs.updated_at DESC
");
$stmt->execute([$username]);
$games = $stmt->fetchAll(PDO::FETCH_ASSOC);

// This is needed for the header's admin link
$is_admin_current_user = false;
$stmt_admin = $pdo->prepare("SELECT is_admin FROM login WHERE username = ?");
$stmt_admin->execute([$username]);
if ($admin_data = $stmt_admin->fetch()) {
    if ($admin_data['is_admin'] == TRUE) {
        $is_admin_current_user = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Game Dashboard - XPedia</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .dashboard-container { max-width: 1100px; margin: 0 auto; padding: 100px 40px 40px 40px; }
        
        /* Standard Header */
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: auto; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }
        .action-btn { padding: 9px 20px; background-color: #0078d4; color: #fff; text-decoration: none; border-radius: 20px; font-weight: 600; border: none; cursor: pointer; }

        .page-title { font-size: 2.5rem; text-align: center; margin-bottom: 60px; }
        
        /* Dashboard Game Card */
        .game-card {
            background-color: #1e1e1e;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1.5rem;
            align-items: center;
            padding: 1rem;
            border: 1px solid #2b2b2b;
        }
        .game-card-img {
            width: 80px;
            height: 106px;
            object-fit: cover;
            border-radius: 4px;
            flex-shrink: 0;
        }
        .game-info {
            flex-grow: 1;
        }
        .game-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0 0 0.5rem;
            color: #fff;
        }
        .game-title a {
            text-decoration: none;
            color: inherit;
            transition: color 0.2s;
        }
        .game-title a:hover {
            color: #0078d4;
        }
        .game-meta p {
            margin: 0.3rem 0;
            color: #aaa;
            font-size: 0.9rem;
        }
        .game-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: flex-end;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #fff;
        }
        .status-Playing { background-color: #107c10; }
        .status-Completed { background-color: #0078d4; }
        .status-On-Hold { background-color: #f0ad4e; }
        .status-Dropped { background-color: #d9534f; }

        .action-btn-small {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            background-color: #333;
            color: #fff;
        }
        .action-btn-small.delete { background-color: #d9534f; }
        .action-btn-small:hover { background-color: #444; }
        .action-btn-small.delete:hover { background-color: #c9302c; }

        .no-games { text-align: center; padding: 3rem; font-size: 1.2rem; color: #a0a0a0; }
        .no-games a { color: #0078d4; text-decoration: none; font-weight: 600; }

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

    <div class="dashboard-container">
        <h1 class="page-title">My Game Dashboard</h1>

        <?php if (count($games) > 0): ?>
            <?php foreach ($games as $game): ?>
                <div class="game-card">
                    <a href="details.php?id=<?= $game['game_id'] ?>">
                        <img src="<?= htmlspecialchars($game['game_image'] ?? 'https://via.placeholder.com/80x106?text=No+Image') ?>" class="game-card-img" alt="<?= htmlspecialchars($game['game_title']) ?>">
                    </a>
                    <div class="game-info">
                        <h3 class="game-title">
                            <a href="details.php?id=<?= $game['game_id'] ?>"><?= htmlspecialchars($game['game_title']) ?></a>
                        </h3>
                        <div class="game-meta">
                            <p><strong>Hours Played:</strong> <?= htmlspecialchars($game['hours_played'] ?? '0') ?></p>
                            <p>
                                <strong>Started:</strong> 
                                <?= $game['started_at'] ? date('M d, Y', strtotime($game['started_at'])) : 'Not set' ?>
                            </p>
                        </div>
                    </div>
                    <div class="game-actions">
                        <span class="status-badge status-<?= str_replace(' ', '-', $game['status']) ?>"><?= htmlspecialchars($game['status']) ?></span>
                        <a href="edit_game_status.php?id=<?= $game['id'] ?>" class="action-btn-small">Edit</a>
                        <button class="action-btn-small delete" onclick="confirmDelete(<?= $game['id'] ?>)">Delete</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
             <p class="no-games">You haven't tracked any games yet. Track games from your <a href="library.php">library</a>!</p>
        <?php endif; ?>
    </div>

    <script>
        function confirmDelete(gameStatusId) {
            if (confirm("Are you sure you want to remove this game from your dashboard?")) {
                window.location.href = 'delete_game_status.php?id=' + gameStatusId;
            }
        }
    </script>
</body>
</html>