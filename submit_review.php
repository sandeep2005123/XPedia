<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";

$conn = new mysqli($servername, $username, $password, $database);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $game_id = $_POST['game_id'];
    $game_slug = $_POST['game_slug'];
    $user_name = $_POST['user_name'];
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];

    $stmt = $conn->prepare("INSERT INTO reviews (game_id, game_slug, user_name, rating, comment) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issis", $game_id, $game_slug, $user_name, $rating, $comment);

    if ($stmt->execute()) {
        // Redirect back to details.php with the game id and success message
        header("Location: details.php?id=" . urlencode($game_id) . "&review=success");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
