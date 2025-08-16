<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if user not logged in
if (!isset($_SESSION['username'])) {
    // Redirect to login with an error message
    header("Location: login.php?message=login_required");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get POST or GET data
$data = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;

$added = false;
$error = false;

if (
    isset($data['game_id'], $data['game_slug'], $data['game_name'], $data['game_image'])
) {
    $username  = $_SESSION['username'];
    $game_id   = trim($data['game_id']);
    $game_slug = $data['game_slug'];
    $game_name = $data['game_name'];
    $game_image = $data['game_image'];

    // Check if already in wishlist
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE username=? AND game_id=?");
    $stmt->bind_param("si", $username, $game_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        // Add to wishlist
        $insert = $conn->prepare("INSERT INTO wishlist (username, game_id, game_slug, game_name, game_image)
                                  VALUES (?, ?, ?, ?, ?)");
        $insert->bind_param("sssss", $username, $game_id, $game_slug, $game_name, $game_image);

        if ($insert->execute()) {
            $added = true;
        } else {
            $error = true;
        }
        $insert->close();
    }
    $stmt->close();
}

// Decide where to go back
$redirect = isset($data['redirect']) ? $data['redirect'] : 'index.php';
$redirect .= (strpos($redirect, '?') === false ? '?' : '&');

if ($error) {
    $redirect .= 'wishlist_message=error';
} else {
    $redirect .= 'wishlist_message=' . ($added ? 'added' : 'exists');
}

header("Location: " . $redirect);
exit();
?>
