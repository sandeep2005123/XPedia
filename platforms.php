<?php
// Ensure session is started at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Database connection for header ---
$db_servername = "localhost";
$db_username = "root";
$db_password = "";
$db_database = "game";

$conn = new mysqli($db_servername, $db_username, $db_password, $db_database);
if ($conn->connect_error) {
    error_log("Database connection failed in platforms.php: " . $conn->connect_error);
}

// Check admin status for header link
$is_admin_current_user = false;
if ($conn && isset($_SESSION['username'])) {
    $stmt_check_admin = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
    $stmt_check_admin->bind_param("s", $_SESSION['username']);
    $stmt_check_admin->execute();
    $result_check_admin = $stmt_check_admin->get_result();
    $admin_data = $result_check_admin->fetch_assoc();
    if ($admin_data && $admin_data['is_admin'] == TRUE) {
        $is_admin_current_user = true;
    }
    $stmt_check_admin->close();
}
if($conn) {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Platforms - XPedia</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
    .main-nav a { color: #ccc; text-decoration: none; font-size: 15px; font-weight: 600; }
    .main-nav a.active { color: #fff; border-bottom: 2px solid #0078d4; padding-bottom: 5px; }

    .page-title { font-size: 2.5rem; text-align: center; margin-bottom: 30px; }
    
    /* Platforms Grid */
    .platforms-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
    }
    .platform-card {
        background-color: #1e1e1e;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #2b2b2b;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .platform-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.4);
    }
    .platform-img {
        width: 100%;
        height: 200px;
        object-fit: cover;
        display: block;
    }
    .platform-card-body {
        padding: 20px;
    }
    .platform-title {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 8px;
    }
    .platform-games {
        color: #aaa;
        margin-bottom: 20px;
    }
    .view-games-btn {
        display: inline-block;
        padding: 10px 20px;
        background-color: #0078d4;
        color: #fff;
        border-radius: 4px;
        text-decoration: none;
        font-weight: 600;
        transition: background-color 0.2s;
    }
    .view-games-btn:hover {
        background-color: #005a9e;
    }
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
              <li><a href="platforms.php" class="active">Platforms</a></li>
              <li><a href="profile.php">My Profile</a></li>
              <li><a href="logout.php">Logout</a></li>
          </ul>
      </nav>
  </header>

  <div class="container">
      <h1 class="page-title">Game Platforms</h1>
      <div id="platformsList" class="platforms-grid">
          <p style="text-align:center; font-size: 1.2rem; grid-column: 1 / -1;">Loading Platforms...</p>
      </div>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
        fetch("http://localhost:8080/mini-project/rawg_proxy.php?proxy_path=platforms")
            .then(response => response.ok ? response.json() : Promise.reject(response))
            .then(data => {
                const platformsList = document.getElementById("platformsList");
                platformsList.innerHTML = "";
                
                if (!data.results) throw new Error('Invalid data from API');

                data.results.forEach(platform => {
                    if (platform.games_count < 5000) return; // Filter for major platforms

                    let imgSrc = platform.image_background || "https://via.placeholder.com/400x200?text=No+Image";

                    const card = document.createElement("div");
                    card.className = "platform-card";
                    
                    card.innerHTML = `
                        <img src="${imgSrc}" alt="${platform.name}" class="platform-img" loading="lazy" />
                        <div class="platform-card-body">
                            <h3 class="platform-title">${platform.name}</h3>
                            <p class="platform-games">Total Games: ${new Intl.NumberFormat().format(platform.games_count)}</p>
                            <a href="explore.php?platforms=${platform.id}" class="view-games-btn">View Games</a>
                        </div>
                    `;
                    platformsList.appendChild(card);
                });
            })
            .catch(error => {
                document.getElementById("platformsList").innerHTML = "<p style='text-align:center; color: #d9534f; grid-column: 1 / -1;'>Failed to load platforms.</p>";
                console.error("Error loading platforms:", error);
            });
    });
  </script>
</body>
</html>