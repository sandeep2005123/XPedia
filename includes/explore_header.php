<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
$servername = "localhost";
$username_db = "root";
$password_db = "";
$database = "game";
$conn = mysqli_connect($servername, $username_db, $password_db, $database);

// Log errors instead of displaying them to the user
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    // Optionally, you could show a generic error page and stop execution
    // die("We're experiencing technical difficulties. Please try again later.");
}

// Check if the logged-in user is an admin
$is_admin_current_user = false;
if ($conn && isset($_SESSION['username'])) {
    $stmt = $conn->prepare("SELECT is_admin FROM login WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($admin_data = $result->fetch_assoc()) {
        if ($admin_data['is_admin'] == 1) { // Check for 1 (TRUE)
            $is_admin_current_user = true;
        }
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
    
    

    <style>
        /* All your CSS styles from the original file go here */
        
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
        
        .dropdown { position: relative; }
        .dropdown-toggle { background: #2a2a3f; color: #72efdd; padding: 9px 20px; border-radius: 20px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .dropdown-content { display: none; position: absolute; background-color: #1a1e2b; min-width: 200px; box-shadow: 0 8px 25px rgba(0,0,0,0.6); border-radius: 8px; z-index: 100; top: 120%; right: 0; opacity: 0; transform: translateY(10px); transition: all 0.3s ease; padding: 0.5rem 0; border: 1px solid #3a3a4d; }
        .dropdown-content a { color: #e0e0e0; padding: 12px 20px; text-decoration: none; display: block; transition: background 0.2s; }
        .dropdown-content a i { margin-right: 12px; width: 16px; text-align: center; }
        .dropdown-content a:hover { background-color: #2a2a3f; color: #72efdd; }
        .dropdown:hover .dropdown-content { display: block; opacity: 1; transform: translateY(0); }
        .admin-link { color: #f72585 !important; }
        .admin-link:hover { color: #fff !important; }
        /* --- Dropdown Achievement Icon Style --- */

/* Style for the trophy icon specifically within the dropdown */
.dropdown-content a .fa-trophy {
  /* Apply the metallic gold gradient */
  background: linear-gradient(145deg, #ffd700, #c89c00);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;

  /* Add a subtle outline to make the icon sharp */
  -webkit-text-stroke: 0.5px #a27900;

  /* Ensure smooth color transition on hover */
  transition: color 0.2s ease;
}

/* On hover, the icon should adopt the standard link hover color */
.dropdown-content a:hover .fa-trophy {
  background: none; /* Remove the gradient on hover */
  -webkit-background-clip: initial;
  background-clip: initial;
  color: inherit; /* Inherit the hover color from the parent <a> tag */
  -webkit-text-stroke: 0; /* Remove the outline on hover */
}
    </style>
</head>
<body>
   
    <header class="main-header">
        <a href="index.php" class="logo"><div class="logo-text">X<span>Pedia</span></div></a>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php" >Home</a></li>
                <li><a href="explore.php" class="active">Games</a></li>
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
                        <a href="achievements.php"><i class="fas fa-trophy"></i> Achievements</a>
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