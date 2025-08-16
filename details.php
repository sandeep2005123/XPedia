<?php
session_start();

if (!isset($_GET['id'])) {
    die("Game ID is required.");
}
$gameId = $_GET['id'];

function fetchFromProxy($path) {
    $baseURL = "http://localhost:8080/mini-project/rawg_proxy.php";
    $url = $baseURL . "?proxy_path=" . urlencode($path);
    $json = @file_get_contents($url);
    if ($json === FALSE) {
        return ['error' => 'Failed to fetch data from API proxy.'];
    }
    return json_decode($json, true);
}

// Fetch all necessary data at once
$game = fetchFromProxy("games/$gameId");
$screenshots = fetchFromProxy("games/$gameId/screenshots");
$trailers = fetchFromProxy("games/$gameId/movies");

if (isset($game['error'])) {
    die("Error loading game details.");
}

$gameName = $game['name'] ?? 'Unknown Game';
$posterImage = $game['background_image'] ?? '';
$mainTrailerUrl = '';
if (!empty($trailers['results'])) {
    $mainTrailerUrl = $trailers['results'][0]['data']['max'] ?? $trailers['results'][0]['data']['480'] ?? '';
}

// Database connection for reviews
$db_servername = "localhost";
$db_username = "root";
$db_password = "";
$db_database = "game";
$conn = new mysqli($db_servername, $db_username, $db_password, $db_database);
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
}
$isInWishlist = false;
if (isset($_SESSION['username']) && $conn) {
    $check_wishlist_stmt = $conn->prepare("SELECT id FROM wishlist WHERE username = ? AND game_id = ?");
    if ($check_wishlist_stmt) {
        $check_wishlist_stmt->bind_param("si", $_SESSION['username'], $gameId);
        $check_wishlist_stmt->execute();
        $check_wishlist_stmt->store_result();
        if ($check_wishlist_stmt->num_rows > 0) {
            $isInWishlist = true;
        }
        $check_wishlist_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($gameName); ?> - Details</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #121212;
            color: #f0f0f0;
        }
        .page-background {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background-size: cover;
            background-position: center;
            filter: blur(20px) brightness(0.3);
            transform: scale(1.1);
            z-index: -1;
        }
        .youtube-btn {
            width: 250px; height: 140px; border-radius: 4px;
            background-color: #1e1e1e;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-decoration: none; color: #fff;
            transition: background-color 0.2s;
        }
        .youtube-btn:hover { background-color: #2b2b2b; }
        .youtube-btn i { font-size: 40px; color: #ff0000; margin-bottom: 10px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 100px 20px 40px 20px; }
        .game-header { display: flex; gap: 40px; margin-bottom: 40px; }
        .game-poster { width: 300px; flex-shrink: 0; }
        .game-poster img { width: 100%; border-radius: 8px; }
        .game-info h1 { font-size: 48px; font-weight: 700; margin-bottom: 10px; }
        .game-info .meta { font-size: 16px; color: #aaa; margin-bottom: 25px; }
        .action-buttons { display: flex; gap: 15px; margin-bottom: 25px; }
        .buy-btn, .edition-btn, .wishlist-btn{ border: none; border-radius: 4px; padding: 15px 25px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .buy-btn { background-color: #107c10; color: #fff; }
        .edition-btn { background-color: #333; color: #fff; }
        .age-rating { display: inline-block; border: 1px solid #555; padding: 10px; }
        .buy-btn, .edition-btn {
            padding-left: 25px;
            padding-right: 25px;
        }
        .game-content {
            display: grid;
            grid-template-columns: 2fr 1fr; /* Adjusted from 2.5fr */
            gap: 40px;
        }
        .section-title { font-size: 24px; font-weight: 600; margin-bottom: 20px; border-bottom: 1px solid #333; padding-bottom: 10px; }
        .gallery-container { display: flex; gap: 15px; overflow-x: auto; padding-bottom: 15px; }
        .gallery-item { cursor: pointer; }
        .gallery-item img { width: 250px; height: 140px; object-fit: cover; border-radius: 4px; }
        .trailer-thumb { position: relative; }
        .trailer-thumb::after { content: '\f04b'; font-family: "Font Awesome 6 Free"; font-weight: 900; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 40px; color: #fff; text-shadow: 0 0 10px #000; }
        .description p { line-height: 1.7; color: #ccc; }
        .info-block { background-color: rgba(30, 30, 30, 0.5); padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .info-block h3 { font-size: 18px; margin-bottom: 15px; }
        .tags-container { display: flex; flex-wrap: wrap; gap: 10px; }
        .tag { background-color: #333; padding: 8px 12px; border-radius: 4px; font-size: 14px; }

        /* Trailer Modal */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.8); }
        .modal-content { position: relative; margin: 5% auto; width: 90%; max-width: 960px; }
        .modal-content video { width: 100%; }
        .close-modal { position: absolute; top: -30px; right: 0; color: #fff; font-size: 30px; font-weight: bold; cursor: pointer; }

        /* Review Section */
        .review-section { background-color: rgba(30, 30, 30, 0.5); padding: 20px; border-radius: 8px; margin-top: 40px; }
        .review-form label { display: block; margin: 10px 0 5px; }
        .review-form input, .review-form textarea, .review-form select { width: 100%; padding: 10px; background-color: #333; border: 1px solid #555; border-radius: 4px; color: #fff; }
        .review-form button { margin-top: 15px; }
        .user-reviews { margin-top: 30px; }
        .review-item { border-top: 1px solid #333; padding: 15px 0; }
        .review-item:first-child { border-top: none; }
        .show-more-btn {
            display: inline-block;
            margin-top: 15px;
            color: #107c10;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .game-meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #333;
        }
        .meta-item h6 {
            font-size: 14px;
            color: #aaa;
            margin-bottom: 5px;
            font-weight: 400;
        }
        .meta-item p {
            font-size: 16px;
            font-weight: 600;
        }
        .wishlist-btn {
    background-color: #333;
    color: #fff;
    height: 50px;
    width: 50px; /* Make it a square icon button */
    padding: 0;
    font-size: 20px;
    transition: background-color 0.2s;
}
.wishlist-btn:hover {
    background-color: #444;
}
/* Style for when the item is in the wishlist */
.wishlist-btn.added {
    background-color: #e53935; /* Red to indicate it's active/added */
    color: white;
}
.wishlist-btn.added:hover {
    background-color: #c62828; /* Darker red on hover */
}
.rawg-rating {
    font-size: 18px;
    color: #FFD700; /* golden star */
    margin-bottom: 10px;
}
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    <div class="page-background" style="background-image: url('<?= htmlspecialchars($posterImage) ?>');"></div>
    <div class="container">
        <div class="game-header">
            <div class="game-poster"><img src="<?= htmlspecialchars($posterImage) ?>" alt="<?= htmlspecialchars($gameName) ?>"></div>
            <div class="game-info">
                <h1><?= htmlspecialchars($gameName) ?></h1>
                    <?php if (!empty($game['rating'])): ?>
                        <p style="font-size: 18px; margin: 5px 0;">
                            <p class="rawg-rating">⭐ <?= htmlspecialchars($game['rating']) ?>/<?= htmlspecialchars($game['rating_top']) ?></p>
                        </p>
                    <?php endif; ?>
                <p class="meta"><?php if (!empty($game['developers'])) echo htmlspecialchars($game['developers'][0]['name']); if (!empty($game['genres'])) echo ' &middot; ' . htmlspecialchars($game['genres'][0]['name']); ?></p>
                <div class="action-buttons">
                    <button class="buy-btn">BUY</button>
                    <button class="edition-btn">CHOOSE EDITION</button>
                    
                    <?php if (isset($_SESSION['username'])): ?>
                        <?php if ($isInWishlist): ?>
                            <form action="remove_from_wishlist.php" method="POST" style="margin:0;">
                                <input type="hidden" name="game_id" value="<?= htmlspecialchars($gameId) ?>">
                                
                                <button type="submit" class="wishlist-btn added" title="Remove from Wishlist" onclick="removeFromWishlist(event, <?= htmlspecialchars($gameId) ?>)">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </form>
                        <?php else: ?>
                            <form action="add_to_wishlist.php" method="POST" style="margin:0;">
                                <input type="hidden" name="game_id" value="<?= htmlspecialchars($gameId) ?>">
                                <input type="hidden" name="game_name" value="<?= htmlspecialchars($gameName) ?>">
                                <input type="hidden" name="game_image" value="<?= htmlspecialchars($posterImage) ?>">
                                
                                <input type="hidden" name="game_slug" value="<?= htmlspecialchars($game['slug'] ?? '') ?>">
                                
                                <input type="hidden" name="redirect" value="details.php?id=<?= htmlspecialchars($gameId) ?>">
                                
                                <button type="submit" class="wishlist-btn" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="age-rating"><strong>AGE 18+</strong></div>
                </div>
         </div>

        <div class="game-content">
            <div class="main-column">
                <section id="gallery">
                    <h2 class="section-title">Gallery & Trailer</h2>
                    <div class="gallery-container">
                        <?php if ($mainTrailerUrl): ?>
                            <div class="gallery-item trailer-thumb" onclick="openTrailer()">
                                <img src="<?= htmlspecialchars($posterImage) ?>" alt="Watch Trailer">
                            </div>
                        <?php else: // Fallback to YouTube button if no direct trailer ?>
                            <?php $youtubeSearchUrl = "https://www.youtube.com/results?search_query=" . urlencode($gameName . " official trailer"); ?>
                            <a href="<?= htmlspecialchars($youtubeSearchUrl) ?>" target="_blank" class="youtube-btn">
                                <i class="fab fa-youtube"></i>
                                <span>Watch on YouTube</span>
                            </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($screenshots['results'])): foreach (array_slice($screenshots['results'], 0, 4) as $screenshot): ?>
                            <div class="gallery-item"><img src="<?= htmlspecialchars($screenshot['image']) ?>" alt="Screenshot"></div>
                        <?php endforeach; endif; ?>
                    </div>
                </section>
               <section id="description" style="margin-top: 40px;">
                    <h2 class="section-title">Description</h2>
                    <div class="description">
                        <p><?= nl2br(htmlspecialchars($game['description_raw'] ?? 'No description.')) ?></p>
                        <a href="#" class="show-more-btn">Show more <i class="fa fa-chevron-down"></i></a>
                    </div>
                    <div class="game-meta-grid">
                        <div class="meta-item">
                            <h6>Published by</h6>
                            <p><?php if (!empty($game['publishers'])) echo htmlspecialchars($game['publishers'][0]['name']); else echo 'N/A'; ?></p>
                        </div>
                        <div class="meta-item">
                            <h6>Developed by</h6>
                            <p><?php if (!empty($game['developers'])) echo htmlspecialchars($game['developers'][0]['name']); else echo 'N/A'; ?></p>
                        </div>
                        <div class="meta-item">
                            <h6>Release date</h6>
                            <p><?= htmlspecialchars($game['released'] ?? 'N/A') ?></p>
                        </div>
                    </div>
                </section>
                <div class="side-column">
                <div class="info-block">
                    <h3>Platforms</h3>
                    <div class="tags-container"><?php if (!empty($game['platforms'])): foreach ($game['platforms'] as $p): ?><span class="tag"><?= htmlspecialchars($p['platform']['name']) ?></span><?php endforeach; endif; ?></div>
                </div>
                <div class="info-block">
                    <h3>Capabilities</h3>
                    <div class="tags-container"><span class="tag">Single player</span><?php if (!empty($game['tags'])): foreach (array_slice($game['tags'], 0, 5) as $tag): ?><span class="tag"><?= htmlspecialchars($tag['name']) ?></span><?php endforeach; endif; ?></div>
                </div>
            </div>
                <section id="add-to-library" class="review-section">
                    <h2 class="section-title">Add to Your Library</h2>
                    <?php if (isset($_SESSION['username'])): ?>
                        <form class="review-form" method="POST" action="add_to_library.php">
                            <input type="hidden" name="game_id" value="<?= htmlspecialchars($gameId) ?>">
                            <input type="hidden" name="game_name" value="<?= htmlspecialchars($gameName) ?>">
                            <input type="hidden" name="game_slug" value="<?= htmlspecialchars($game['slug'] ?? '') ?>">
                            <input type="hidden" name="game_image" value="<?= htmlspecialchars($posterImage) ?>">
                            
                            <div>
                                <label for="platform">Platform:</label>
                                <input type="text" id="platform" name="platform" placeholder="e.g. PC, PS5, Xbox Series X" required>
                            </div>
                            <div>
                                <label for="purchase_date">Purchase Date:</label>
                                <input type="date" id="purchase_date" name="purchase_date" required>
                            </div>
                            
                            <button type="submit" class="buy-btn">Add to Library</button>
                        </form>
                    <?php else: ?>
                        <p>You must be logged in to add games to your library.</p>
                    <?php endif; ?>
                </section>

                <section id="reviews" class="review-section">
                    <h2 class="section-title">Submit Your Review</h2>
                    <?php if (isset($_SESSION['username'])): ?>
                        <form class="review-form" method="POST" action="submit_review.php">
                            <input type="hidden" name="game_id" value="<?= htmlspecialchars($gameId) ?>">
                            <label for="rating">Rating:</label>
                            <select id="rating" name="rating" required><option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Average</option><option value="2">2 - Poor</option><option value="1">1 - Terrible</option></select>
                            <label for="comment">Comment:</label>
                            <textarea id="comment" name="comment" rows="4" required></textarea>
                            <button type="submit" class="buy-btn">Submit Review</button>
                        </form>
                    <?php else: ?>
                        <p>You must be logged in to submit a review.</p>
                    <?php endif; ?>
                    
                    <div class="user-reviews">
                        <h3 style="margin-bottom: 20px;">User Reviews</h3>
                        <?php
                        $stmt_reviews = $conn->prepare("SELECT user_name, rating, comment, created_at FROM reviews WHERE game_id = ? ORDER BY created_at DESC");
                        $stmt_reviews->bind_param("i", $gameId);
                        $stmt_reviews->execute();
                        $result_reviews = $stmt_reviews->get_result();
                        if ($result_reviews->num_rows > 0):
                            while ($r = $result_reviews->fetch_assoc()):
                        ?>
                            <div class="review-item">
                                <strong><?= htmlspecialchars($r['user_name']) ?> (<?= htmlspecialchars($r['rating']) ?>/5)</strong>
                                <p><?= nl2br(htmlspecialchars($r['comment'])) ?></p>
                                <small>Posted on: <?= htmlspecialchars($r['created_at']) ?></small>
                            </div>
                        <?php 
                            endwhile;
                        else:
                            echo "<p>No reviews yet.</p>";
                        endif;
                        $stmt_reviews->close();
                        ?>
                    </div>
                </section>
            </div>

            
        </div>
    </div>

    <div id="trailerModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeTrailer()">&times;</span>
            <video id="trailerVideo" controls></video>
        </div>
    </div>

    <script>
        const modal = document.getElementById('trailerModal');
        const video = document.getElementById('trailerVideo');
        const trailerUrl = "<?= htmlspecialchars($mainTrailerUrl) ?>";

        function openTrailer() {
            if (trailerUrl) {
                video.src = trailerUrl;
                modal.style.display = "block";
                video.play();
            }
        }

        function closeTrailer() {
            modal.style.display = "none";
            video.pause();
            video.src = "";
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeTrailer();
            }
        }
        async function removeFromWishlist(event, gameId) {
        // 1. Prevent the form from submitting the old-fashioned way
        event.preventDefault();

        // 2. Prepare the data to send to the server
        const formData = new FormData();
        formData.append('game_id', gameId);

        try {
            // 3. Send the request to the server in the background
            const response = await fetch('remove_from_wishlist.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            // 4. If the server confirms success, simply reload the page
            if (result.success) {
                // A page reload is the simplest way to see the updated button state
                location.reload(); 
            } else {
                alert('Could not remove from wishlist. Please try again.');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred.');
        }
    }

    </script>
</body>
</html>