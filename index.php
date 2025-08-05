<?php
// PHP backend code remains the same...
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$servername = "localhost";
$username_db = "root";
$password_db = "";
$database = "game";
$conn = mysqli_connect($servername, $username_db, $password_db, $database);
if (!$conn) { error_log("DB connection failed: " . mysqli_connect_error()); }
$is_admin_current_user = false;
if ($conn && isset($_SESSION['username'])) {
    $stmt = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    if ($admin_data = $stmt->get_result()->fetch_assoc()) {
        if ($admin_data['is_admin'] == TRUE) $is_admin_current_user = true;
    }
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XPedia - The Ultimate Game Database</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* All other styles remain unchanged */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', 'Roboto', sans-serif; background-color: #121212; color: #ffffff; overflow-x: hidden; }
        main { padding-top: 65px; }
        .preloader { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: #0e111a; display: flex; justify-content: center; align-items: center; z-index: 9999; transition: opacity 0.5s ease-out; }
        .preloader.loaded { opacity: 0; pointer-events: none; }
        .loader { border: 8px solid #3a3a4d; border-top: 8px solid #0078d4; border-radius: 50%; width: 60px; height: 60px; animation: spin 1s linear infinite; }
        @keyframes spin { 100% { transform: rotate(360deg); } }
        .main-header { display: flex; align-items: center; padding: 10px 40px; background-color: rgba(30, 30, 30, 0.85); border-bottom: 1px solid #333; backdrop-filter: blur(10px); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .logo { text-decoration: none; }
        .logo-text { font-size: 24px; font-weight: 700; color: #fff; }
        .logo-text span { color: #0078d4; }
        .main-nav { margin-left: 50px; }
        .main-nav ul { list-style: none; display: flex; gap: 2rem; }
        .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; padding-bottom: 5px; border-bottom: 2px solid transparent; transition: all 0.2s ease; }
        .main-nav a:hover, .main-nav a.active { color: #ffffff; border-bottom-color: #0078d4; }
        .header-actions { margin-left: auto; display: flex; align-items: center; gap: 15px; }
        .search-form {
            display: flex;
            align-items: center;
            gap: 10px; /* Space between input and button */
        }
        .search-box {
            padding: 9px 15px;
            border: 1px solid #3a3a4d;
            border-radius: 20px;
            background-color: #2b2b2b;
            color: #fff;
            width: 250px;
        }
        .search-button {
            padding: 9px 20px;
            background-color: #0078d4;
            color: #fff;
            text-decoration: none;
            border-radius: 20px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .search-button:hover {
            background-color: #005a9e;
        }
        .action-btn { padding: 9px 20px; background-color: #0078d4; color: #fff; text-decoration: none; border-radius: 20px; font-weight: 600; border: none; cursor: pointer; transition: background-color 0.3s; }
        .action-btn:hover { background-color: #005a9e; }
        .search-form { display: flex; align-items: center; }
        .dropdown { position: relative; }
        .dropdown-toggle { background: #2a2a3f; color: #72efdd; padding: 9px 20px; border-radius: 20px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .dropdown-content { display: none; position: absolute; background-color: #1a1e2b; min-width: 200px; box-shadow: 0 8px 25px rgba(0,0,0,0.6); border-radius: 8px; z-index: 100; top: 120%; right: 0; opacity: 0; transform: translateY(10px); transition: all 0.3s ease; padding: 0.5rem 0; border: 1px solid #3a3a4d; }
        .dropdown-content a { color: #e0e0e0; padding: 12px 20px; text-decoration: none; display: block; transition: background 0.2s; }
        .dropdown-content a i { margin-right: 12px; width: 16px; text-align: center; }
        .dropdown-content a:hover { background-color: #2a2a3f; color: #72efdd; }
        .dropdown:hover .dropdown-content { display: block; opacity: 1; transform: translateY(0); }
        .admin-link { color: #f72585 !important; }
        .admin-link:hover { color: #fff !important; }
        .hero-section { padding: 40px; display: grid; grid-template-columns: 2fr 1fr; gap: 20px; align-items: center; min-height: 500px; }
        .hero-main, .hero-side { border-radius: 8px; background-size: cover; background-position: center;text-decoration: none;}  
        .hero-main { height: 420px; display: flex; flex-direction: column; justify-content: flex-end; padding: 30px; position: relative; }
        .hero-main::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to top, rgba(0,0,0,0.8) 10%, transparent 70%); border-radius: 8px; }
        .hero-main-content { position: relative; z-index: 2; }
        .hero-main-content .game-pass { background-color: #92c83e; color: #000; font-weight: bold; padding: 4px 10px; border-radius: 4px; font-size: 14px; display: inline-block; margin-bottom: 10px; }
        .hero-main-content h2 { font-size: 36px; color: #fff; margin-bottom: 5px; }
        .hero-main-content p { font-size: 16px; color: #ccc; margin-bottom: 15px; }
        .hero-btn { padding: 10px 25px; border: none; background-color: rgba(255,255,255,0.9); color: #000; font-size: 15px; font-weight: 600; border-radius: 4px; cursor: pointer; text-decoration: none; transition: background-color 0.3s; }
        .hero-btn:hover { background-color: #fff; }
        .hero-side { height: 420px; display: flex; flex-direction: column; gap: 20px; }
        .hero-side-card { flex: 1; border-radius: 8px; background-size: cover; background-position: center; position: relative; display: flex; flex-direction: column; justify-content: flex-end; padding: 20px; }
        .hero-side-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to top, rgba(0,0,0,0.7), transparent); border-radius: 8px; }
        .hero-side-content { position: relative; z-index: 2; }
        .hero-side-content h3 { font-size: 20px; color: #fff; margin-bottom: 8px;text-decoration: none; }
        .hero-main h2, .hero-side-card h3 {
            text-decoration: none;
        }
        .game-carousel { padding: 30px 40px; }
        .carousel-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .section-title { font-size: 24px; font-weight: 600; }
        .scroll-arrows { display: flex; gap: 10px; }
        .scroll-arrow { background: #2b2b2b; border: 1px solid #444; color: #fff; border-radius: 50%; width: 36px; height: 36px; font-size: 1rem; cursor: pointer; transition: all 0.2s; }
        .scroll-arrow:hover { background: #0078d4; border-color: #0078d4; }
        .carousel-track { display: flex; gap: 20px; overflow-x: auto; padding-bottom: 15px; scrollbar-color: #444 #1e1e1e; scroll-behavior: smooth; }
        .carousel-track::-webkit-scrollbar { height: 8px; }
        .carousel-track::-webkit-scrollbar-track { background: #1e1e1e; }
        .carousel-track::-webkit-scrollbar-thumb { background-color: #444; }
        .game-card {
            position: relative; /* Required for overlay */
            border-radius: 8px;
            overflow: hidden;
            width: 300px;
            height: 169px; /* Card is now same height as image */
            flex-shrink: 0;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            text-decoration: none;
            color: #fff;
            background-color: #1e1e1e;
        }
        .game-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        .game-card-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }
        .game-card:hover .game-card-img {
            transform: scale(1.05);
        }
        .game-pass-banner {
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: #92c83e;
            color: #000;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 2; /* Ensure it's above the content overlay */
        }
        .game-card-content {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 12px;
            background: linear-gradient(to top, rgba(0,0,0,0.9) 20%, transparent);
        }
        .game-card-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .game-card-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.875rem;
            color: #b0b0b0;
        }
        .game-card-info .rating {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .collections-section { padding: 30px 40px; }
        .collections-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .collection-card { position: relative; height: 250px; border-radius: 8px; background-size: cover; background-position: center; display: flex; align-items: flex-end; padding: 25px; text-decoration: none; color: #fff; transition: transform 0.2s ease; }
        .collection-card:hover { transform: translateY(-5px); }
        .collection-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(to top, rgba(0,0,0,0.7) 20%, transparent 60%); border-radius: 8px; }
        .collection-card-title { position: relative; z-index: 2; font-size: 22px; font-weight: 600; }
        .main-footer { text-align: center; padding: 30px 40px; margin-top: 40px; background-color: #1e1e1e; font-size: 14px; color: #aaa; border-top: 1px solid #333; }

        /* --- NEW Game Pass Promo Section --- */
        .game-pass-promo {
    background-image: url('assets/images/cover.png'); /* ✅ Your image */
    background-size: cover; /* Ensures full coverage */
    background-position: center; /* Centers image */
    background-repeat: no-repeat; /* Prevents tiling */
    
    margin: 20px 40px;
    background-color: #2d2d2d; /* Fallback color */
    border-radius: 8px;

    display: flex;
    align-items: center;
    justify-content: space-between; /* Optional */
    padding: 40px;
    overflow: hidden;
    position: relative;
}

/* Optional: Add a dark overlay for better text visibility */
.game-pass-promo::before {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.5); /* Dark overlay */
    z-index: 0;
    border-radius: 8px;
}

/* Ensure text and covers sit above overlay */
.game-pass-promo > * {
    position: relative;
    z-index: 1;
}
        .promo-text {
            flex-basis: 50%;
            padding-right: 40px;
        }
        .promo-text h2 {
            font-size: 38px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 10px;
        }
        .promo-text p {
            font-size: 18px;
            color: #ccc;
            margin-bottom: 25px;
        }
        .promo-images {
    flex-basis: 50%;
    position: relative;
    height: 250px;
}

.promo-image-card {
    position: absolute;
    width: 150px;
    height: 220px;
    border-radius: 6px;
    box-shadow: -5px 5px 15px rgba(0, 0, 0, 0.4);
    transition: transform 0.3s ease;
    overflow: hidden;
}

.promo-image-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 6px;
    pointer-events: none; /* Allows hover to apply to <a> */
}

.promo-image-card:hover {
    transform: scale(1.05) rotate(0deg) !important;
    z-index: 10;
}

/* Positioning for stacked layout */
.promo-image-card:nth-child(1) {
    transform: rotate(-15deg) translate(-40px, 10px);
    z-index: 1;
}
.promo-image-card:nth-child(2) {
    transform: rotate(-5deg) translate(50px, -10px);
    z-index: 2;
}
.promo-image-card:nth-child(3) {
    transform: rotate(5deg) translate(140px, 0px);
    z-index: 3;
}
.promo-image-card:nth-child(4) {
    transform: rotate(15deg) translate(230px, 20px);
    z-index: 4;
}
        .hero-main,
.hero-side-card,
.hero-main-content h2,
.hero-side-content h3 {
    text-decoration: none !important;
}
    </style>
</head>
<body>
    <div id="js-preloader" class="preloader">
        <div class="loader"></div>
    </div>

    <header class="main-header">
        <a href="index.php" class="logo"><div class="logo-text">X<span>Pedia</span></div></a>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="explore.php">Games</a></li>
                <li><a href="platforms.php">Platforms</a></li>
            </ul>
        </nav>
       <div class="header-actions">
            <form action="search.php" method="GET" class="search-form">
                <input type="text" class="search-box" name="query" placeholder="Search games..." required>
                <button type="submit" class="search-button">Search</button>
            </form>
            <?php if (isset($_SESSION['username'])): ?>
                <div class="dropdown">
                    <div class="dropdown-toggle"><i class="fa fa-user"></i>&nbsp;<?php echo htmlspecialchars($_SESSION['username']); ?></div>
                    <div class="dropdown-content">
                        <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                        <a href="dashboard.php"><i class="fas fa-gamepad"></i> My Games</a>
                        <a href="wishlist.php"><i class="fas fa-heart"></i> Wishlist</a>
                        <?php if ($is_admin_current_user): ?>
                            <a href="admin.php" class="admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                        <?php endif; ?>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="signup.php" class="action-btn">Sign Up</a>
                <a href="login.php" class="action-btn">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <a href="details.php?id=481913" class="hero-main" style="background-image: url('assets/images/bmw.png');">
                <div class="hero-main-content">
                    <h2>Black Myth: Wukong</h2>
                    <p>An action RPG rooted in Chinese mythology, based on the well-known novel Journey to the West.</p>
                    <span class="hero-btn">View Details</span>
                </div>
            </a>
            <div class="hero-side">
                <a href="details.php?id=983210" class="hero-side-card" style="background-image: url('assets/images/ex33.jpg');">
                    <div class="hero-side-content">
                        <h3>Clair Obscur: Expedition 33</h3>
                        <span class="hero-btn">View Details</span>
                    </div>
                </a>
                <a href="details.php?id=994603" class="hero-side-card" style="background-image: url('assets/images/sf.jpg');">
                     <div class="hero-side-content">
                        <h3>Split Fiction</h3>
                        <span class="hero-btn">View Details</span>
                    </div>
                </a>
            </div>
        </section>

        <section class="game-carousel">
            </section>
        <section class="game-pass-promo">
            <div class="promo-text">
                <h2>Join PC Game Pass</h2>
                <p>Discover your next favorite game</p>
                <a href="#" class="hero-btn"><i class="fas fa-download"></i> Get</a>
            </div>
<div class="promo-images">
    <a href="details.php?id=5678" class="promo-image-card">
        <img src="assets/images/oblivion.png" alt="Oblivion">
    </a>
    <a href="details.php?id=5679" class="promo-image-card">
        <img src="https://upload.wikimedia.org/wikipedia/en/1/15/The_Elder_Scrolls_V_Skyrim_cover.png" alt="Skyrim">
    </a>
    <a href="details.php?id=50738" class="promo-image-card">
        <img src="assets/images/ds.png" alt="Death Stranding">
    </a>
    <a href="details.php?id=14446" class="promo-image-card">
        <img src="assets/images/ops2.png" alt="Black Ops 2">
    </a>
</div>
        </section>

        <section class="game-carousel">
            <div class="carousel-header"><h3 class="section-title">New & Notable</h3><div class="scroll-arrows"><button class="scroll-arrow" onclick="scrollGames('topGames', -1)"><i class="fas fa-chevron-left"></i></button><button class="scroll-arrow" onclick="scrollGames('topGames', 1)"><i class="fas fa-chevron-right"></i></button></div></div>
            <div class="carousel-track" id="topGames"></div>
        </section>
        <section class="game-carousel">
            <div class="carousel-header"><h3 class="section-title">Best of Game Pass</h3><div class="scroll-arrows"><button class="scroll-arrow" onclick="scrollGames('topRated', -1)"><i class="fas fa-chevron-left"></i></button><button class="scroll-arrow" onclick="scrollGames('topRated', 1)"><i class="fas fa-chevron-right"></i></button></div></div>
            <div class="carousel-track" id="topRated"></div>
        </section>
        <section class="game-carousel">
            <div class="carousel-header"><h3 class="section-title">Most Played</h3><div class="scroll-arrows"><button class="scroll-arrow" onclick="scrollGames('mostPlayed', -1)"><i class="fas fa-chevron-left"></i></button><button class="scroll-arrow" onclick="scrollGames('mostPlayed', 1)"><i class="fas fa-chevron-right"></i></button></div></div>
            <div class="carousel-track" id="mostPlayed"></div>
        </section>
        
        <section class="collections-section">
            <div class="carousel-header"><h3 class="section-title">Collections</h3></div>
            <div class="collections-container">
                <a href="#" class="collection-card" style="background-image: url('assets/images/xbox.png');">
                    <h4 class="collection-card-title">Xbox Play Anywhere</h4>
                </a>
                <a href="#" class="collection-card" style="background-image: url('assets/images/soul.png');">
                    <h4 class="collection-card-title">Soul-Like Games</h4>
                </a>
                <a href="#" class="collection-card" style="background-image: url('assets/images/race.jpg');">
                    <h4 class="collection-card-title">Racing games</h4>
                </a>
            </div>
        </section>
    </main>

    <footer class="main-footer">
        <p>&copy; <?php echo date('Y'); ?> XPedia. All rights reserved.</p>
    </footer>

    <script>
        // --- JavaScript with the MODIFIED HTML generation ---
        window.addEventListener('load', () => document.getElementById('js-preloader')?.classList.add('loaded'));
        const isLoggedIn = <?php echo isset($_SESSION['username']) ? 'true' : 'false'; ?>;
        const apiProxyUrl = `http://localhost:8080/mini-project/rawg_proxy.php`;

        function scrollGames(containerId, direction) {
            const container = document.getElementById(containerId);
            if (container) container.scrollBy({ left: container.offsetWidth * 0.9 * direction, behavior: 'smooth' });
        }

        function fetchAndRenderGames(containerId, apiUrl) {
            const container = document.getElementById(containerId);
            if (!container) return;
            container.innerHTML = '<div class="loader" style="margin: auto; height: 169px; width: 300px; flex-shrink: 0;"></div>';

            fetch(apiUrl)
                .then(response => response.ok ? response.json() : Promise.reject('API error'))
                .then(data => {
                    container.innerHTML = '';
                    const games = data.results;
                    if (!games || games.length === 0) {
                        container.innerHTML = '<p>No games found.</p>';
                        return;
                    }
                    
                    games.forEach((game, index) => {
                        const imageUrl = game.background_image || '';
                        const rating = game.rating ? game.rating.toFixed(1) : 'N/A';
                        
                        const hasGamePass = (containerId === 'topRated') || (index % 4 === 1);
                        const gamePassBanner = hasGamePass ? '<div class="game-pass-banner">Included with Game Pass</div>' : '';

                        container.innerHTML += `
                            <a href="details.php?id=${game.id}" class="game-card">
                                <img src="${imageUrl}" class="game-card-img" alt="${game.name}" onerror="this.style.display='none'">
                                ${gamePassBanner}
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
                    });
                })
                .catch(error => {
                    container.innerHTML = '<p>Failed to load games.</p>';
                    console.error(`Error loading ${containerId}:`, error);
                });
        }

        document.addEventListener('DOMContentLoaded', function() {
            fetchAndRenderGames('topGames', `${apiProxyUrl}?proxy_path=games&ordering=-added&page_size=10`);
            fetchAndRenderGames('topRated', `${apiProxyUrl}?proxy_path=games&metacritic=85,100&page_size=10`);
            fetchAndRenderGames('mostPlayed', `${apiProxyUrl}?proxy_path=games&ordering=-metacritic&page_size=10`);
        });
    </script>
</body>
</html>