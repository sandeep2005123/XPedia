<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===================================================================
// PHP BACKEND LOGIC (SERVER-SIDE)
// This part runs first on the server to fetch all necessary data.
// ===================================================================

// --- 1. Database Connection ---
$db_host = "localhost";
$db_name = "game";
$db_user = "root";
$db_pass = "";

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database Error: Could not connect. " . $e->getMessage());
}
$is_admin_current_user = false;
if (isset($_SESSION['username'])) {
    try {
        $stmt = $pdo->prepare("SELECT is_admin FROM login WHERE username = :username");
        $stmt->execute(['username' => $_SESSION['username']]);
        if ($admin_data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($admin_data['is_admin'] == 1) { // Check for 1, as it's common for boolean in DB
                $is_admin_current_user = true;
            }
        }
    } catch (PDOException $e) {
        error_log("Admin check failed: " . $e->getMessage());
    }
}
// --- 2. API & Caching Functions ---
$apiKey = "38dc999767674b949038e1d1c60da6f6"; // Your RAWG API key
$cacheExpirySeconds = 1296000; // 15 days

/**
 * Fetches data from API or cache for a given request.
 *
 * @param string $path The API path (e.g., 'games/doom-eternal').
 * @param string $queryParams The query string (e.g., 'genres=action').
 * @param PDO $pdo The database connection object.
 * @param string $apiKey The RAWG API key.
 * @param int $cacheExpirySeconds The cache duration.
 * @return array|null The decoded JSON data as an associative array, or null on failure.
 */
function fetchData($path, $queryParams, $pdo, $apiKey, $cacheExpirySeconds) {
    $apiUrl = "https://api.rawg.io/api/{$path}?key={$apiKey}&{$queryParams}";
    $cacheKey = "{$path}?{$queryParams}";
    
    // Check Cache
    try {
        $stmt = $pdo->prepare("SELECT response, timestamp FROM game_cache WHERE url = :url");
        $stmt->execute(['url' => $cacheKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && (time() - strtotime($row['timestamp']) < $cacheExpirySeconds)) {
            return json_decode($row['response'], true);
        }
    } catch (PDOException $e) {
        error_log("Cache read error: " . $e->getMessage());
    }

    // Fetch from API if not cached
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'GameDeals-Website/2.0');
    $apiResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $apiResponse) {
        // Save to cache
        try {
            $stmt = $pdo->prepare("REPLACE INTO game_cache (url, response, timestamp) VALUES (:url, :response, NOW())");
            $stmt->execute(['url' => $cacheKey, 'response' => $apiResponse]);
        } catch (PDOException $e) {
            error_log("Cache write error: " . $e->getMessage());
        }
        return json_decode($apiResponse, true);
    }
    
    return null; // Return null on failure
}
function fetchFeaturedGameData($slug, $pdo, $apiKey, $cacheExpirySeconds) {
    $gameData = fetchData("games/{$slug}", '', $pdo, $apiKey, $cacheExpirySeconds);
    if (!$gameData) return null;

    // Also fetch movies for the trailer
    $movieData = fetchData("games/{$slug}/movies", '', $pdo, $apiKey, $cacheExpirySeconds);
    // Get the trailer URL, defaulting to null if not found
    $gameData['trailer_url'] = $movieData['results'][0]['data']['480'] ?? null;
    // Get a screenshot, defaulting to the main background image if not found
    $gameData['static_image_url'] = $gameData['short_screenshots'][1]['image'] ?? $gameData['background_image'];

    return $gameData;
}

// --- 3. Fetch Data for This Page Load ---
// Section 1 Data
$featured_game_1 = fetchFeaturedGameData('resident-evil-4-separate-ways', $pdo, $apiKey, $cacheExpirySeconds);
$game_list_1_data = fetchData('games', 'genres=action&ordering=-rating&page_size=4', $pdo, $apiKey, $cacheExpirySeconds);
$game_list_1 = $game_list_1_data['results'] ?? [];

// Section 2 Data
$featured_game_2 = fetchFeaturedGameData('mortal-kombat-11', $pdo, $apiKey, $cacheExpirySeconds);
$game_list_2_data = fetchData('games', 'genres=fighting&ordering=-metacritic&page_size=4', $pdo, $apiKey, $cacheExpirySeconds);
$game_list_2 = $game_list_2_data['results'] ?? [];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Deals</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* All CSS from the previous version goes here. It is unchanged. */
        :root {
            --bg-color: #1a1a1a; --card-hover-color: #2c2c2c; --header-bg-color: #333333;
            --text-color: #f0f0f0; --text-muted-color: #a1a1a1; --accent-color: #0078d4;
        }
        body { margin: 0; background-color: var(--bg-color); color: var(--text-color); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        * { box-sizing: border-box; }
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: var(--header-bg-color); height: 60px; }
        .logo-container { display: flex; align-items: center; gap: 15px; }
        .logo-container .logo-icon { font-size: 24px; color: #ffffff; }
        .logo-container .store-name { font-size: 20px; font-weight: 600; border-left: 1px solid var(--text-muted-color); padding-left: 15px; }
        .nav-links { display: flex; list-style: none; margin: 0 0 0 25px; padding: 0; gap: 25px; height: 100%; align-items: center; }
        .nav-links a { color: var(--text-color); text-decoration: none; padding: 0 4px; height: 100%; display: flex; align-items: center; border-bottom: 3px solid transparent; }
        .nav-links a.active { border-bottom: 3px solid var(--accent-color); font-weight: 600; }
        .header-right { margin-left: auto; display: flex; align-items: center; gap: 20px; }
        .search-container { display: flex; align-items: center; background-color: var(--card-hover-color); padding: 8px 12px; border-radius: 3px; }
        .search-container i { color: var(--text-muted-color); }
        .search-container input { background: none; border: none; outline: none; color: var(--text-color); margin-left: 10px; width: 250px; }
        .search-container input::placeholder { color: var(--text-muted-color); }
        .profile-icon { font-size: 24px; }
        .header-accent-bar { height: 3px; background: linear-gradient(90deg, #f7a400, #ff5f5f); }
        .store-content { padding: 70px 40px; }
        .promo-section { display: grid; grid-template-columns: 1.6fr 1fr; gap: 20px; margin-bottom: 50px; min-height: 400px; }
        .featured-game { position: relative; border-radius: 5px; overflow: hidden; display: flex; flex-direction: column; justify-content: center; padding: 40px; background-size: cover; background-position: center; background-color: var(--card-hover-color); }
        .featured-game .game-title { font-size: 32px; font-weight: 700; margin: 0 0 10px; max-width: 60%; }
        .featured-game .game-description { font-size: 16px; margin: 0 0 25px; max-width: 60%; line-height: 1.5; }
        .featured-game .details-btn { background-color: var(--accent-color); color: white; border: none; padding: 12px 30px; font-size: 15px; font-weight: 600; border-radius: 3px; cursor: pointer; align-self: flex-start; }
        .game-list-container { display: flex; flex-direction: column; }
        .list-header { font-size: 24px; font-weight: 600; margin: 0 0 15px; }
        .list-header a { color: inherit; text-decoration: none; }
        .game-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 15px; }
        .game-item { display: flex; align-items: center; padding: 10px; border-radius: 5px; transition: background-color 0.2s ease-in-out; min-height: 80px; }
        .game-item:hover { background-color: var(--card-hover-color); }
        .game-item img { width: 60px; height: 60px; border-radius: 5px; margin-right: 15px; object-fit: cover; background-color: #444; }
        .game-item .info { flex-grow: 1; }
        .game-item .title { font-size: 16px; font-weight: 600; margin: 0; }
        .game-item .genre { font-size: 14px; color: var(--text-muted-color); margin: 2px 0 0; }
        .error-text { color: #ff8a8a; }
        .main-footer { text-align: center; padding: 30px 40px; margin-top: 40px; background-color: #1e1e1e; font-size: 14px; color: #aaa; border-top: 1px solid #333; }

        .card-link {
            text-decoration: none;
            color: inherit;
            display: block; /* Makes the link behave like a block element */
            border-radius: 5px; /* Match parent container */
        }
        .game-item-link {
            display: flex;
            align-items: center;
            padding: 10px;
        }
         .featured-game-tall {
           min-height: 400px; /* Adjust this value to your desired height */
           display: flex;
           flex-direction: column;
           justify-content: center; /* Keep content centered vertically */
       }
       .featured-game-container {
    position: relative;
    min-height: 400px;
    border-radius: 5px;
    overflow: hidden;
    background-color: var(--card-hover-color);
}
.featured-game-container .media-element {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    object-fit: cover;
    z-index: 1; /* Places media behind content */
}
.featured-game-content {
    position: relative;
    z-index: 2; /* Places content above media */
    height: 100%;
    min-height: 400px; /* Ensures content area has height */
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 40px;
    background: linear-gradient(to right, rgba(20,20,20,0.9) 10%, rgba(20,20,20,0.7) 40%, transparent 80%);
}
.media-controls {
    position: absolute;
    bottom: 15px;
    left: 40px;
    right: 40px;
    z-index: 3; /* Places controls on top of everything */
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.playback-controls button {
    background: none; border: none; color: white;
    font-size: 18px; cursor: pointer; margin-right: 15px;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
}
.media-thumbnails img {
    width: 90px; height: 50px;
    object-fit: cover;
    border-radius: 3px;
    border: 2px solid transparent;
    cursor: pointer;
    margin-left: 10px;
    opacity: 0.7;
}
.media-thumbnails img.active {
    border-color: white;
    opacity: 1;
}
    </style>
</head>
<body>
    
    <?php require_once 'includes/header.php'; ?>
    <div class="header-accent-bar"></div>

    <main class="store-content">
        
        <section class="promo-section">
            <?php if ($featured_game_1): ?>
    <div class="featured-game-container">
        <video class="media-element video-player"src="assets/videos/re4.mp4"autoplay muted loop></video>
        <img class="media-element static-image" src="<?= htmlspecialchars($featured_game_1['static_image_url']) ?>" style="display: none;">

        <div class="featured-game-content">
            <h1 class="game-title"><?= htmlspecialchars($featured_game_1['name']) ?></h1> 
             <a href="details.php?id=966589" class="details-btn">See details</a>
        </div>

        <div class="media-controls">
            <div class="playback-controls">
                <button class="play-pause-btn"><i class="fas fa-pause"></i></button>
                <button class="mute-btn"><i class="fas fa-volume-xmark"></i></button>
            </div>
            <div class="media-thumbnails">
                <img src="<?= htmlspecialchars($featured_game_1['background_image']) ?>" class="thumbnail active" data-media-type="video" alt="Trailer thumbnail">
                <img src="<?= htmlspecialchars($featured_game_1['static_image_url']) ?>" class="thumbnail" data-media-type="image" alt="Image thumbnail">
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="featured-game-container">
        <div class="featured-game-content"><h1 class="game-title error-text">Error: Could not load featured game.</h1></div>
    </div>
<?php endif; ?>

            <div class="game-list-container">
                <h2 class="list-header"><a href="explore.php?genres=action">Top Action Games ></a></h2>
                <ul class="game-list">
                    <?php if (!empty($game_list_1)): ?>
                        <?php foreach ($game_list_1 as $game): ?>
                            <li class="game-item">
                                <a href="details.php?id=<?= htmlspecialchars($game['id']) ?>" class="card-link game-item-link">
                                    <img src="<?= htmlspecialchars($game['background_image']) ?>" alt="<?= htmlspecialchars($game['name']) ?>">
                                    <div class="info">
                                        <p class="title"><?= htmlspecialchars($game['name']) ?></p>
                                        <p class="genre"><?= htmlspecialchars(implode(' & ', array_column($game['genres'], 'name'))) ?></p>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="game-item error-text">Could not load game list.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </section>

        <section class="promo-section">
           <?php if ($featured_game_2): ?>
    <div class="featured-game-container">
        <video class="media-element video-player"src="assets/videos/mk11.mp4"autoplay muted loop></video>
        <img class="media-element static-image" src="<?= htmlspecialchars($featured_game_2['static_image_url']) ?>" style="display: none;">

        <div class="featured-game-content">
            <h1 class="game-title"><?= htmlspecialchars($featured_game_2['name']) ?></h1>
            <a href="details.php?id=274480" class="details-btn">See details</a>
        </div>

        <div class="media-controls">
            <div class="playback-controls">
                <button class="play-pause-btn"><i class="fas fa-pause"></i></button>
                <button class="mute-btn"><i class="fas fa-volume-xmark"></i></button>
            </div>
            <div class="media-thumbnails">
                <img src="<?= htmlspecialchars($featured_game_2['background_image']) ?>" class="thumbnail active" data-media-type="video" alt="Trailer thumbnail">
                <img src="<?= htmlspecialchars($featured_game_2['static_image_url']) ?>" class="thumbnail" data-media-type="image" alt="Image thumbnail">
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="featured-game-container">
        <div class="featured-game-content"><h1 class="game-title error-text">Error: Could not load featured game.</h1></div>
    </div>
<?php endif; ?>
            
            <div class="game-list-container">
                <h2 class="list-header"><a href="explore.php?genres=fighting">Top Fighting Games ></a></h2>
                <ul class="game-list">
                    <?php if (!empty($game_list_2)): ?>
                        <?php foreach ($game_list_2 as $game): ?>
                             <li class="game-item">
                                <a href="details.php?slug=<?= htmlspecialchars($game['slug']) ?>" class="card-link game-item-link">
                                    <img src="<?= htmlspecialchars($game['background_image']) ?>" alt="<?= htmlspecialchars($game['name']) ?>">
                                    <div class="info">
                                        <p class="title"><?= htmlspecialchars($game['name']) ?></p>
                                        <p class="genre"><?= htmlspecialchars(implode(' & ', array_column($game['genres'], 'name'))) ?></p>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="game-item error-text">Could not load game list.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </section>
    </main>
    <footer class="main-footer">
        <p>&copy; <?php echo date('Y'); ?> XPedia. All rights reserved.</p>
    </footer>
    <script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.featured-game-container').forEach(container => {
        const video = container.querySelector('.video-player');
        const staticImage = container.querySelector('.static-image');
        const playPauseBtn = container.querySelector('.play-pause-btn');
        const muteBtn = container.querySelector('.mute-btn');
        const thumbnails = container.querySelectorAll('.thumbnail');

        if (!video) return;

        // Play/Pause Control
        playPauseBtn?.addEventListener('click', (e) => {
            e.preventDefault(); // Prevents link navigation if inside an <a>
            if (video.paused) {
                video.play();
                playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
            } else {
                video.pause();
                playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
            }
        });

        // Mute/Unmute Control
        muteBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            video.muted = !video.muted;
            muteBtn.innerHTML = video.muted ? '<i class="fas fa-volume-xmark"></i>' : '<i class="fas fa-volume-high"></i>';
        });

        // Thumbnail Control
        thumbnails.forEach(thumb => {
            thumb.addEventListener('click', (e) => {
                e.preventDefault(); // IMPORTANT: Stops the click from triggering the main card link
                e.stopPropagation(); // Stops the event from bubbling up further

                const mediaType = thumb.getAttribute('data-media-type');
                thumbnails.forEach(t => t.classList.remove('active'));
                thumb.classList.add('active');

                if (mediaType === 'video') {
                    staticImage.style.display = 'none';
                    video.style.display = 'block';
                    if (video.paused) {
                        video.play();
                        playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
                    }
                } else {
                    video.style.display = 'none';
                    staticImage.style.display = 'block';
                    if (!video.paused) {
                        video.pause();
                        playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
                    }
                }
            });
        });
    });
});
</script>

</body>
</html>