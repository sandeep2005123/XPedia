<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";
$conn = mysqli_connect($servername,$username,$password);
if (!$conn) {
	die("connection failed:".mysqli_connect_error());
		}
mysqli_select_db($conn, $database);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xpedia - The Ultimate Game Database</title>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <meta name="description" content="Discover, explore, and review your favorite games. The ultimate gaming database with detailed game information, reviews, and recommendations.">
    <meta name="keywords" content="games, gaming, reviews, database, video games, game reviews, gaming community">
    <meta property="og:title" content="Xpedia - The Ultimate Game Database">
    <meta property="og:description" content="Discover, explore, and review your favorite games">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://xpedia.com">
    <meta property="og:image" content="assets/images/og-image.jpg">
  <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">XPedia</a>
            <nav>
                <ul class="nav-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="explore.php">Games</a></li>
                    <li><a href="#" onclick="toggleSidebar()">Genres</a></li>
                    <li><a href="platforms.php">Platforms</a></li>
                </ul>
            </nav>
            <div class="search-container">
                <input type="text" class="search-box" placeholder="Search games..." id="searchInput">
                <button class="search-btn" onclick="searchGames()">Search</button>
                <a href="signup.php" class="search-btn">Sign Up</a>
                <a href="login.php" class="search-btn">Login</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        

     

        <section class="featured-games">
        <h2 class="section-title">Game Genres</h2>
            <div class="games-grid">
                <div class="game-card">
                    <div class="game-image">🚁</div>
                    <div class="game-info">
                        <h3 class="game-title"><a href="action.php">Action</a></h3>
                        
                    </div>
                </div>
                 <div class="game-card">
                    <div class="game-image">🧭</div>
                    <div class="game-info">
                        <h3 class="game-title"><a href="adv.php">Adventure</a></h3>
                        
                    </div>
                </div> <div class="game-card">
                    <div class="game-image">🕹️</div>
                    <div class="game-info">
                        <h3 class="game-title">Arcade</h3>
                        
                    </div>
                </div>
                 <div class="game-card">
                    <div class="game-image">♟️</div>
                    <div class="game-info">
                        <h3 class="game-title">Board</h3>
                        
                    </div>
                </div>
                 <div class="game-card">
                    <div class="game-image">🃏</div>
                    <div class="game-info">
                        <h3 class="game-title">Card</h3>
                        
                    </div>
                </div>
                 <div class="game-card">
                    <div class="game-image">🏎️​</div>
                    <div class="game-info">
                        <h3 class="game-title">Racing</h3>
                        
                    </div>
                </div>
                <div class="game-card">
                    <div class="game-image">⚔️</div>
                    <div class="game-info">
                        <h3 class="game-title">Role Playing</h3>
                    </div>
                </div>
                <div class="game-card">
                    <div class="game-image">💻</div>
                    <div class="game-info">
                        <h3 class="game-title">Simulation</h3>
                    </div>
                </div>
                <div class="game-card">
                    <div class="game-image">⚽</div>
                    <div class="game-info">
                        <h3 class="game-title">Sports</h3>
                    </div>
                </div>
                 <div class="game-card">
                    <div class="game-image">🧠</div>
                    <div class="game-info">
                        <h3 class="game-title">Strategy</h3>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-links">
                <a href="about.html">About</a>
                <a href="contact.html">Contact</a>
                <a href="privacy.html">Privacy</a>
                <a href="terms.html">Terms</a>
            </div>
            <p>&copy; 2025 XPedia. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function searchGames() {
            const searchInput = document.getElementById('searchInput');
            const query = searchInput.value.trim();
            if (query) {
                window.location.href = `games.html?search=${encodeURIComponent(query)}`;
            }
        }

        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchGames();
            }
        });

        // Add some interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.feature-card, .game-card');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
                    }
                });
            });

            cards.forEach(card => {
                observer.observe(card);
            });
        });
    </script>

    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</body>
</html>
