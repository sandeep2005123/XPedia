<?php
session_start();
header('Content-Type: application/json'); // Set the content type to JSON

$response = ['success' => false]; // Default response

// Ensure user is logged in
if (!isset($_SESSION['username'])) {
    $response['message'] = 'User not logged in.';
    echo json_encode($response);
    exit();
}

// Ensure it's a POST request with the required data
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['game_id'])) {
    $response['message'] = 'Invalid request.';
    echo json_encode($response);
    exit();
}

// --- Database Connection ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$database = "game";
$conn = new mysqli($servername, $username_db, $password_db, $database);

if ($conn->connect_error) {
    $response['message'] = 'Database connection failed.';
    echo json_encode($response);
    exit();
}

$gameId = $_POST['game_id'];
$username = $_SESSION['username'];

// Prepare and execute the DELETE statement
$stmt = $conn->prepare("DELETE FROM wishlist WHERE username = ? AND game_id = ?");
$stmt->bind_param("si", $username, $gameId);

if ($stmt->execute()) {
    // If deletion was successful, update the response
    $response['success'] = true;
} else {
    $response['message'] = 'Failed to remove from wishlist.';
}

$stmt->close();
$conn->close();

// Echo the JSON response and exit
echo json_encode($response);
exit();
?>