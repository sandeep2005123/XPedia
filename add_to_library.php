<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get data from form
$user = $_SESSION['username'];
$game_id = $_POST['game_id'];
$game_name = $_POST['game_name'];
$game_slug = $_POST['game_slug'];
$game_image = $_POST['game_image'];
$platform = $_POST['platform'];
$purchase_date = $_POST['purchase_date'];

// Prevent duplicates (optional)
$check = $conn->prepare("SELECT * FROM library WHERE username = ? AND game_id = ?");
$check->bind_param("ss", $user, $game_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows === 0) {
    // Insert into library
    $stmt = $conn->prepare("INSERT INTO library (username, game_id, game_name, game_slug, game_image, platform, purchase_date)
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $user, $game_id, $game_name, $game_slug, $game_image, $platform, $purchase_date);
    $stmt->execute();

    echo "<script>alert('Game added to your library!'); window.history.back();</script>";
} else {
    echo "<script>alert('Game already exists in your library.'); window.history.back();</script>";
}

$conn->close();
?>
