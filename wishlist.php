<?php
session_start();
require 'db.php'; // Using your db.php for a clean connection

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

// Fetch wishlist items using prepared statements
$stmt = $pdo->prepare("SELECT * FROM wishlist WHERE username = ? ORDER BY created_at DESC");
$stmt->execute([$username]);
$wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Your Wishlist - XPedia</title>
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
        .games-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        
        /* Standard Game Card */
        .game-card {
            background-color: #1e1e1e;
            border-radius: 8px;
            overflow: hidden;
            text-decoration: none;
            color: #fff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative; /* For the remove button */
        }
        .game-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        .game-card-img {
            width: 100%;
            height: 169px;
            object-fit: cover;
            background-color: #2b2b2b;
        }
        .game-card-content { padding: 15px; }
        .game-card-title { font-size: 1.1rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(217, 83, 79, 0.8);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s;
        }
        .remove-btn:hover {
            background-color: #d9534f;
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
                <li><a href="library.php">My Library</a></li>
                <li><a href="profile.php">My Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1 class="page-title">My Wishlist</h1>

        <?php if (count($wishlistItems) > 0): ?>
            <div class="games-grid">
                <?php foreach ($wishlistItems as $item): ?>
                    <div class="game-card">
                        <a href="remove_from_wishlist.php?id=<?= $item['id'] ?>" class="remove-btn" title="Remove from Wishlist" onclick="return confirm('Are you sure you want to remove this game from your wishlist?');">
                            <i class="fas fa-times"></i>
                        </a>
                        <a href="details.php?id=<?= urlencode($item['game_id']) ?>">
                            <img src="<?= htmlspecialchars($item['game_image']) ?>" class="game-card-img" alt="<?= htmlspecialchars($item['game_name']) ?>">
                            <div class="game-card-content">
                                
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="no-games">You haven't added any games to your wishlist yet. <a href="explore.php">Explore games</a> to get started!</p>
        <?php endif; ?>
    </div>
</body>
</html>