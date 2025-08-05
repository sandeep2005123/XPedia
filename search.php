<?php
session_start();

$games = [];
$searchQuery = '';

if (isset($_GET['query'])) {
    $searchQuery = $_GET['query'];
    $encodedQuery = urlencode($searchQuery);
    $url = "http://localhost:8080/mini-project/rawg_proxy.php?proxy_path=games&search={$encodedQuery}&page_size=24";

    $response = @file_get_contents($url);
    if ($response) {
        $games = json_decode($response, true);
    }
}

// This is needed for the header's admin link
$is_admin_current_user = false;
if (isset($_SESSION['username'])) {
    $db_servername = "localhost";
    $db_username = "root";
    $db_password = "";
    $db_database = "game";
    $conn = new mysqli($db_servername, $db_username, $db_password, $db_database);
    if (!$conn->connect_error) {
        $stmt = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
        $stmt->bind_param("s", $_SESSION['username']);
        $stmt->execute();
        if ($admin_data = $stmt->get_result()->fetch_assoc()) {
            if ($admin_data['is_admin'] == TRUE) $is_admin_current_user = true;
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results for "<?= htmlspecialchars($searchQuery) ?>"</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .container { max-width: 1400px; margin: 0 auto; padding: 100px 40px 40px 40px; }
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: 50px; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }
        .header-actions { margin-left: auto; display: flex; align-items: center; gap: 15px; }
        .search-box { padding: 9px 15px; border: 1px solid #3a3a4d; border-radius: 20px; background-color: #2b2b2b; color: #fff; width: 250px; }
        .action-btn { padding: 9px 20px; background-color: #0078d4; color: #fff; text-decoration: none; border-radius: 20px; font-weight: 600; border: none; cursor: pointer; }
        .search-form { display: flex; align-items: center; }
        .dropdown { position: relative; }
        .dropdown-toggle { background: #2a2a3f; color: #72efdd; padding: 9px 20px; border-radius: 20px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .dropdown-content { display: none; position: absolute; background-color: #1a1e2b; min-width: 200px; box-shadow: 0 8px 25px rgba(0,0,0,0.6); border-radius: 8px; z-index: 100; top: 120%; right: 0; opacity: 0; transform: translateY(10px); transition: all 0.3s ease; padding: 0.5rem 0; border: 1px solid #3a3a4d; }
        .dropdown-content a { color: #e0e0e0; padding: 12px 20px; text-decoration: none; display: block; }
        .dropdown-content a:hover { background-color: #2a2a3f; color: #72efdd; }
        .dropdown:hover .dropdown-content { display: block; opacity: 1; transform: translateY(0); }
        .admin-link { color: #f72585 !important; }

        .page-title { font-size: 28px; font-weight: 600; margin-bottom: 30px; }
        .games-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        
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
            height: 169px;
            object-fit: cover;
            background-color: #2b2b2b;
        }
        .game-card-content { padding: 15px; }
        .game-card-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .game-card-info { display: flex; align-items: center; gap: 15px; font-size: 0.9rem; color: #b0b0b0; }
        .game-card-info .rating { display: flex; align-items: center; gap: 5px; }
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
            <form action="search.php" method="GET" class="search-form">
                <input type="text" class="search-box" name="query" placeholder="Search games..." value="<?= htmlspecialchars($searchQuery) ?>" required>
            </form>
            <?php if (isset($_SESSION['username'])): ?>
                <div class="dropdown">
                    <div class="dropdown-toggle"><i class="fa fa-user"></i>&nbsp;<?= htmlspecialchars($_SESSION['username']); ?></div>
                    <div class="dropdown-content">
                        <a href="profile.php">Profile</a>
                        <a href="dashboard.php">My Games</a>
                        <?php if ($is_admin_current_user): ?>
                            <a href="admin.php" class="admin-link">Admin Panel</a>
                        <?php endif; ?>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="action-btn">Sign In</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="container">
        <h1 class="page-title">Search Results for "<?= htmlspecialchars($searchQuery) ?>"</h1>
        
        <?php if (!empty($games['results'])): ?>
            <div class="games-grid">
                <?php foreach ($games['results'] as $game): ?>
                    <a href="details.php?id=<?= $game['id'] ?>" class="game-card">
                        <img src="<?= htmlspecialchars($game['background_image']) ?>" class="game-card-img" alt="<?= htmlspecialchars($game['name']) ?>">
                        <div class="game-card-content">
                            <h5 class="game-card-title"><?= htmlspecialchars($game['name']) ?></h5>
                            <div class="game-card-info">
                                <div class="rating">
                                    <span><?= number_format($game['rating'], 1) ?></span>
                                    <i class="fas fa-star" style="color: #fdd835; font-size: 12px;"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>No games found matching your search.</p>
        <?php endif; ?>
    </div>
</body>
</html>