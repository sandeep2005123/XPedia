<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";

$conn = mysqli_connect($servername, $username, $password, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$genreSlug = $_GET['genres'] ?? '';
$tagSlug = $_GET['tags'] ?? '';
$page = 1;

// --- Helper function for cURL requests ---
function fetchApiData($path, $params = []) {
    $url = "http://localhost:8080/mini-project/rawg_proxy.php?proxy_path={$path}&" . http_build_query($params);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'XPedia-Website/1.0');
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $data = json_decode($response, true);
        return $data['results'] ?? [];
    }
    return []; // Return empty array on failure
}

// --- Fetch Games for the main grid ---
$queryParams = ['page' => $page, 'page_size' => 20];
if (!empty($genreSlug)) $queryParams['genres'] = $genreSlug;
if (!empty($tagSlug)) $queryParams['tags'] = $tagSlug;

$gamesUrl = "http://localhost:8080/mini-project/rawg_proxy.php?proxy_path=games&" . http_build_query($queryParams);
$ch_games = curl_init($gamesUrl);
curl_setopt($ch_games, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch_games, CURLOPT_USERAGENT, 'XPedia-Website/1.0');
$response_games = curl_exec($ch_games);
$httpCode = curl_getinfo($ch_games, CURLINFO_HTTP_CODE);
curl_close($ch_games);

$games = [];
$apiError = '';
$hasNextPage = false;

if ($httpCode !== 200) {
    $apiError = "Could not fetch game data from the RAWG API. Status code: {$httpCode}";
} else {
    $data = json_decode($response_games, true);
    if ($data === null) {
        $apiError = "Received an invalid response from the game service.";
    } else {
        $games = $data['results'] ?? [];
        $hasNextPage = !empty($data['next']);
    }
}

// --- Fetch Genres and Tags for filter dropdowns ---
$genres = fetchApiData('genres');
$tags = fetchApiData('tags');

// --- User & Admin Status ---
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

// --- Dynamic Page Title ---
$pageTitle = 'Explore All Games';
if (!empty($genreSlug)) {
    $pageTitle = 'Genre: ' . ucwords(str_replace('-', ' ', $genreSlug));
} elseif (!empty($tagSlug)) {
    $pageTitle = 'Tag: ' . ucwords(str_replace('-', ' ', $tagSlug));
}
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
        
        /* Header styles from your previous code */
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo a { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: 50px; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }
        .header-actions { margin-left: auto; display: flex; align-items: center; gap: 15px; }
        .search-form { display: flex; align-items: center; gap: 10px; }
        .search-box { padding: 9px 15px; border: 1px solid #3a3a4d; border-radius: 20px; background-color: #2b2b2b; color: #fff; width: 250px; }
        .search-button, .action-btn { padding: 9px 20px; background-color: #0078d4; color: #fff; text-decoration: none; border-radius: 20px; font-weight: 600; border: none; cursor: pointer; transition: background-color 0.2s; }
        .search-button:hover, .action-btn:hover { background-color: #005a9e; }
        .dropdown { position: relative; }
        .dropdown-toggle { background: transparent; color: #fff; padding: 9px 20px; border-radius: 20px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; border: 1px solid #444; }
        .dropdown-content { display: none; position: absolute; background-color: #1e1e1e; min-width: 200px; box-shadow: 0 8px 25px rgba(0,0,0,0.6); border-radius: 8px; z-index: 100; top: 120%; right: 0; opacity: 0; transform: translateY(10px); transition: all 0.3s ease; padding: 0.5rem 0; border: 1px solid #3a3a4d; }
        .dropdown-content a { color: #e0e0e0; padding: 12px 20px; text-decoration: none; display: block; }
        .dropdown-content a:hover { background-color: #2a2a3f; color: #0078d4; }
        .dropdown:hover .dropdown-content { display: block; opacity: 1; transform: translateY(0); }
        .admin-link { color: #d9534f !important; }

        /* Page Content Styles */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .page-title { font-size: 28px; font-weight: 600; }
        
        /* --- New Filter Bar Styles --- */
        .filter-bar {
            background-color: #1e1e1e;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 1px solid #2b2b2b;
        }
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .filter-group label {
            font-size: 0.8rem;
            color: #aaa;
            margin-bottom: 5px;
        }
        .filter-select {
            padding: 10px;
            background-color: #2c2c2c;
            border: 1px solid #444;
            border-radius: 4px;
            color: #fff;
            font-size: 0.9rem;
        }
        .filter-btn {
             padding: 10px 25px;
             align-self: flex-end; /* Align with the bottom of the input */
        }

        /* Game Grid Styles */
        .games-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .game-card { background-color: #1e1e1e; border-radius: 8px; overflow: hidden; text-decoration: none; color: #fff; transition: transform 0.2s ease, box-shadow 0.2s ease; display: flex; flex-direction: column; }
        .game-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.4); }
        .game-card-img { width: 100%; height: 169px; object-fit: cover; background-color: #2b2b2b; }
        .game-card-content { padding: 15px; flex-grow: 1; }
        .game-card-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .game-card-info { display: flex; align-items: center; gap: 15px; font-size: 0.9rem; color: #b0b0b0; }
        .game-card-info .rating { display: flex; align-items: center; gap: 5px; }
        .error-message { background-color: #521c1c; border: 1px solid #d9534f; color: #f0f0f0; padding: 20px; border-radius: 8px; }
        .load-more-container { text-align: center; margin-top: 40px; }
    </style>
</head>
<body>
  <?php require_once 'includes/explore_header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1 class="page-title"><?= $pageTitle ?></h1>
        </div>
        
        <div class="filter-bar">
            <form action="explore.php" method="GET" class="filter-form">
                <div class="filter-group">
                    <label for="genres">Genre</label>
                    <select name="genres" id="genres" class="filter-select">
                        <option value="">All Genres</option>
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?= $genre['slug'] ?>" <?= ($genreSlug === $genre['slug']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($genre['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="tags">Tag</label>
                    <select name="tags" id="tags" class="filter-select">
                        <option value="">All Tags</option>
                        <?php foreach ($tags as $tag): ?>
                             <option value="<?= $tag['slug'] ?>" <?= ($tagSlug === $tag['slug']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($tag['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="action-btn filter-btn">Apply</button>
            </form>
        </div>


        <?php if (!empty($apiError)): ?>
            <div class="error-message"><p><strong>Error:</strong> <?= htmlspecialchars($apiError) ?></p></div>
        <?php elseif (!empty($games)): ?>
            <div class="games-grid" id="games-grid">
                <?php foreach ($games as $game): ?>
                    <a href="details.php?id=<?= $game['id'] ?>" class="game-card">
                        <img src="<?= htmlspecialchars($game['background_image'] ?? 'path/to/default-image.jpg') ?>" class="game-card-img" alt="<?= htmlspecialchars($game['name']) ?>">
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
            <p>No games found matching your criteria.</p>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        if (!loadMoreBtn) return;

        let currentPage = 1;
        const genreSlug = "<?= $genreSlug ?>";
        const tagSlug = "<?= $tagSlug ?>";

        loadMoreBtn.addEventListener('click', function() {
            currentPage++;
            this.textContent = 'Loading...';
            this.disabled = true;

            let url = `http://localhost:8080/mini-project/rawg_proxy.php?proxy_path=games&page=${currentPage}&page_size=20`;
            if (genreSlug) url += `&genres=${genreSlug}`;
            if (tagSlug) url += `&tags=${tagSlug}`;

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    const grid = document.getElementById('games-grid');
                    const games = data.results || [];

                    games.forEach(game => {
                        const rating = (game.rating || 0).toFixed(1);
                        const imageUrl = game.background_image || 'path/to/default-image.jpg';
                        const gameCardHTML = `
                            <a href="details.php?id=${game.id}" class="game-card">
                                <img src="${imageUrl}" class="game-card-img" alt="${game.name}">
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
                        grid.insertAdjacentHTML('beforeend', gameCardHTML);
                    });

                    this.textContent = 'Load More';
                    this.disabled = false;

                    if (!data.next) {
                        this.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error("Error loading more games:", error);
                    this.textContent = 'Failed to load';
                });
        });
    });
    </script>
</body>
</html>