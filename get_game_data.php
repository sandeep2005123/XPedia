<?php
// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";

$conn = mysqli_connect($servername, $username, $password, $database);
if (!$conn) {
    die(json_encode(['status' => 'error', 'message' => 'DB connection failed']));
}

// Get Game ID
if (!isset($_GET['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing game ID']);
    exit;
}

$gameId = intval($_GET['id']);
$cacheDurationMinutes = 30;

// 1. Check Cache Table
$sqlCache = "SELECT cached_data, last_updated FROM game_cache WHERE game_id = ?";
$stmtCache = $conn->prepare($sqlCache);
$stmtCache->bind_param("i", $gameId);
$stmtCache->execute();
$resultCache = $stmtCache->get_result();

if ($resultCache->num_rows > 0) {
    $row = $resultCache->fetch_assoc();
    $lastUpdated = strtotime($row['last_updated']);

    if ((time() - $lastUpdated) < ($cacheDurationMinutes * 60)) {
        // Return cached data
        echo $row['cached_data'];
        exit;
    }
}

// 2. Cache missing or expired — Fetch from `games` table
$sql = "SELECT * FROM games WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $gameId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $gameData = $result->fetch_assoc();
    $json = json_encode(['status' => 'success', 'data' => $gameData]);

    // 3. Store/Update in cache table
    $sqlUpsert = "
        INSERT INTO game_cache (game_id, cached_data)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE cached_data = VALUES(cached_data), last_updated = CURRENT_TIMESTAMP
    ";
    $stmtUpsert = $conn->prepare($sqlUpsert);
    $stmtUpsert->bind_param("is", $gameId, $json);
    $stmtUpsert->execute();

    echo $json;
} else {
    echo json_encode(['status' => 'error', 'message' => 'Game not found']);
}

$conn->close();
?>
