<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

require 'db.php'; 

$currentUser = $_SESSION['username'];

try {
    $libraryStmt = $pdo->prepare("SELECT * FROM library WHERE username = ? ORDER BY created_at DESC");
    $libraryStmt->execute([$currentUser]);
    $libraryGames = $libraryStmt->fetchAll(PDO::FETCH_ASSOC);

    $statusStmt = $pdo->prepare("SELECT game_id, status FROM game_status WHERE username = ?");
    $statusStmt->execute([$currentUser]);
    $gameStatuses = $statusStmt->fetchAll(PDO::FETCH_KEY_PAIR); 
} catch (PDOException $e) {
    die("Database error: Could not fetch game library. " . $e->getMessage());
}

// This is needed for the header's admin link
$is_admin_current_user = false;
if (isset($_SESSION['username'])) {
    $stmt_admin = $pdo->prepare("SELECT is_admin FROM login WHERE username = ?");
    $stmt_admin->execute([$currentUser]);
    if ($admin_data = $stmt_admin->fetch()) {
        if ($admin_data['is_admin'] == TRUE) {
            $is_admin_current_user = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Game Library - XPedia</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .container { max-width: 1400px; margin: 0 auto; padding: 100px 40px 40px 40px; }
        
        /* Standard Header */
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: auto; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }

        .page-title { font-size: 2.5rem; text-align: center; margin-bottom: 30px; }
        .games-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; }
        
        /* Library Game Card */
        .game-card {
            background-color: #1e1e1e;
            border-radius: 8px;
            overflow: hidden;
            text-decoration: none;
            color: #fff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .game-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        .game-card-img {
            width: 100%;
            height: 320px;
            object-fit: cover;
            background-color: #2b2b2b;
        }
        .game-card-content { padding: 15px; }
        .game-card-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .game-card-title a { text-decoration: none; color: inherit; }
        .game-card-title a:hover { color: #0078d4; }
        .game-card-info p { margin: 0.3rem 0; color: #aaa; font-size: 0.9rem; }

        .actions-container {
            margin-top: 15px;
        }
        .track-status-select {
            width: 100%;
            padding: 10px;
            background: #2b2b2b;
            color: #e0e0e0;
            border: 1px solid #3a3a4d;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
        }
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
                <li><a href="library.php" class="active">My Library</a></li>
                <li><a href="profile.php">My Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1 class="page-title">My Game Library</h1>
        
        <?php if (count($libraryGames) > 0): ?>
            <div class="games-grid">
                <?php foreach ($libraryGames as $game): 
                    $currentStatus = $gameStatuses[$game['game_id']] ?? '';
                ?>
                    <div class="game-card">
                        <a href="details.php?id=<?= $game['game_id'] ?>">
                            <img src="<?= htmlspecialchars($game['game_image']) ?>" class="game-card-img" alt="<?= htmlspecialchars($game['game_name']) ?>">
                        </a>
                        <div class="game-card-content">
                            <h3 class="game-card-title">
                                <a href="details.php?id=<?= $game['game_id'] ?>"><?= htmlspecialchars($game['game_name']) ?></a>
                            </h3>
                            <div class="game-card-info">
                                <p><strong>Platform:</strong> <?= htmlspecialchars($game['platform']) ?></p>
                                <p><strong>Purchased:</strong> <?= htmlspecialchars($game['purchase_date']) ?></p>
                            </div>
                            <div class="actions-container">
                                <form action="track_game.php" method="POST" style="margin:0;">
                                    <input type="hidden" name="game_id" value="<?= $game['game_id'] ?>">
                                    <input type="hidden" name="game_title" value="<?= htmlspecialchars($game['game_name']) ?>">
                                    <select name="status" class="track-status-select" onchange="this.form.submit()">
                                        <option value="">Track Status...</option>
                                        <option value="Playing" <?= ($currentStatus === 'Playing') ? 'selected' : '' ?>>Playing</option>
                                        <option value="Completed" <?= ($currentStatus === 'Completed') ? 'selected' : '' ?>>Completed</option>
                                        <option value="Dropped" <?= ($currentStatus === 'Dropped') ? 'selected' : '' ?>>Dropped</option>
                                    </select>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="no-games">You haven't added any games to your library yet. Find games to add from the <a href="explore.php">Explore</a> page!</p>
        <?php endif; ?>
    </div>
</body>
</html>