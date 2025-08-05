<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$apiKey = "38dc999767674b949038e1d1c60da6f6"; // Your API key
$genreSlug = $_GET['genre'] ?? '';
$page = $_GET['page'] ?? 1;

// Build the direct API URL
$queryParams = ['page' => $page];
if (!empty($genreSlug)) {
    $queryParams['genres'] = $genreSlug;
}
$url = "https://api.rawg.io/api/games?key={$apiKey}&" . http_build_query($queryParams);

// Use cURL to fetch the data
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'XPedia-Website/1.0');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$games = [];
$apiError = '';
$hasNextPage = false; // FIX: Initialize the variable here

if ($httpCode !== 200) {
    $apiError = "Could not fetch game data from the RAWG API. Status code: {$httpCode}";
} else {
    $data = json_decode($response, true);
    if ($data === null) {
        $apiError = "Received an invalid response from the game service.";
    } else {
        $games = $data['results'] ?? [];
        $hasNextPage = !empty($data['next']); // Set to true only if the API response indicates a next page
    }
}

// This is needed for the header's admin link
$is_admin_current_user = false;
if (isset($_SESSION['username'])) {
    $stmt = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    if ($admin_data = $stmt->get_result()->fetch_assoc()) {
        if ($admin_data['is_admin'] == TRUE) $is_admin_current_user = true;
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Games - XPedia</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: #ffffff; }
        .container { max-width: 1400px; margin: 0 auto; padding: 100px 40px 40px 40px; }
        
        /* Header styles */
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
        .error-message { background-color: #521c1c; border: 1px solid #d9534f; color: #f0f0f0; padding: 20px; border-radius: 8px; }
        .load-more-container { text-align: center; margin-top: 40px; }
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
                <li><a href="explore.php" class="active">Games</a></li>
                <li><a href="platforms.php">Platforms</a></li>
            </ul>
        </nav>
        <div class="header-actions">
            <form action="search.php" method="GET" class="search-form">
                <input type="text" class="search-box" name="query" placeholder="Search games..." required>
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
        <h1 class="page-title"><?= !empty($genreSlug) ? ucwords(str_replace('-', ' ', $genreSlug)) . ' Games' : 'Explore All Games' ?></h1>
        
        <?php if (!empty($apiError)): ?>
            <div class="error-message"><p><strong>Error:</strong> <?= htmlspecialchars($apiError) ?></p></div>
        <?php elseif (!empty($games)): ?>
            <div class="games-grid" id="games-grid">
                <?php foreach ($games as $game): ?>
                    <a href="details.php?id=<?= $game['id'] ?>" class="game-card">
                        <img src="<?= htmlspecialchars($game['background_image'] ?? '') ?>" class="game-card-img" alt="<?= htmlspecialchars($game['name']) ?>">
                        <div class="game-card-content">
                            <h5 class="game-card-title"><?= htmlspecialchars($game['name']) ?></h5>
                            <div class="game-card-info">
                                <div class="rating">
                                    <span><?= number_format($game['rating'] ?? 0, 1) ?></span>
                                    <i class="fas fa-star" style="color: #fdd835; font-size: 12px;"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($hasNextPage): ?>
                <div class="load-more-container">
                    <button id="loadMoreBtn" class="action-btn">Load More</button>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <p>No games found in this category.</p>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loadMoreBtn = document.getElementById('loadMoreBtn');
            if (!loadMoreBtn) return;

            let currentPage = 1;
            const genreSlug = "<?= $genreSlug ?>";
            const apiKey = "<?= $apiKey ?>";

            loadMoreBtn.addEventListener('click', function() {
                currentPage++;
                this.textContent = 'Loading...';
                this.disabled = true;

                let url = `https://api.rawg.io/api/games?key=${apiKey}&page=${currentPage}`;
                if (genreSlug) {
                    url += `&genres=${genreSlug}`;
                }

                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        const grid = document.getElementById('games-grid');
                        const games = data.results || [];

                        games.forEach(game => {
                            const rating = (game.rating || 0).toFixed(1);
                            const gameCard = `
                                <a href="details.php?id=${game.id}" class="game-card">
                                    <img src="${game.background_image || ''}" class="game-card-img" alt="${game.name}">
                                    <div class="game-card-content">
                                        <h5 class="game-card-title">${game.name}</h5>
                                        <div class="game-card-info">
                                            <div class="rating">
                                                <span>${rating}</span>
                                                <i class="fas fa-star" style="color: #fdd835; font-size: 12px;"></i>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            `;
                            grid.insertAdjacentHTML('beforeend', gameCard);
                        });

                        loadMoreBtn.textContent = 'Load More';
                        loadMoreBtn.disabled = false;

                        if (!data.next) {
                            loadMoreBtn.style.display = 'none';
                        }
                    })
                    .catch(error => {
                        console.error("Error loading more games:", error);
                        loadMoreBtn.textContent = 'Failed to load';
                    });
            });
        });
    </script>
</body>
</html>