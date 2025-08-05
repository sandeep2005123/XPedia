<?php
header("Content-Type: application/json");

// --- Configuration ---
// Suggestion: Store credentials in a separate, non-public file
// require_once 'config.php'; // Example: $apiKey = '...'; $dbConfig = [...];
$apiKey = "38dc999767674b949038e1d1c60da6f6";
$dbConfig = [
    'servername' => "localhost",
    'username' => "root",
    'password' => "",
    'database' => "game"
];
$cacheExpirySeconds = 1296000; // 15 days
$allowedParams = ['ordering', 'dates', 'page_size', 'search', 'page', 'genres']; // Added 'genres'

// --- Database Connection ---
$conn = mysqli_connect($dbConfig['servername'], $dbConfig['username'], $dbConfig['password'], $dbConfig['database']);
if (!$conn) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

// --- Process Request ---
// Suggestion: Default to 'games' for consistency
$proxyPath = isset($_GET['proxy_path']) ? trim($_GET['proxy_path'], '/') : 'games';
if (!preg_match('/^[a-z0-9\-_\/]+$/i', $proxyPath)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid proxy_path format"]);
    exit;
}

// --- Build API URL & Cache Key ---
$queryParams = $_GET;
unset($queryParams['proxy_path']);
ksort($queryParams);

$params = [];
foreach ($queryParams as $key => $value) {
    if (in_array($key, $allowedParams)) {
        $params[] = urlencode($key) . "=" . urlencode($value);
    }
}
$queryString = implode("&", $params);

$apiUrl = "https://api.rawg.io/api/{$proxyPath}?key={$apiKey}&{$queryString}";
$cacheKey = "{$proxyPath}?{$queryString}";

// --- Check Cache ---
$stmt = $conn->prepare("SELECT response, timestamp FROM game_cache WHERE url = ?");
$stmt->bind_param("s", $cacheKey);
$stmt->execute();
$result = $stmt->get_result();

$response = null;

if ($row = $result->fetch_assoc()) {
    if (time() - strtotime($row['timestamp']) < $cacheExpirySeconds) {
        $response = $row['response'];
        // Optional: Add a header to indicate a cache hit for debugging
        header("X-Cache-Status: HIT");
    }
}
$stmt->close();

// --- Fetch from API if not cached ---
if (!$response) {
    header("X-Cache-Status: MISS");
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'XPedia-Website-Proxy/1.0'); // Good practice to set a user agent
    $apiResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $apiResponse) {
        $response = $apiResponse;

        // Save to cache
        $stmt = $conn->prepare("REPLACE INTO game_cache (url, response, timestamp) VALUES (?, ?, NOW())");
        $stmt->bind_param("ss", $cacheKey, $response);
        $stmt->execute();
        $stmt->close();
    } else {
        http_response_code($httpCode > 0 ? $httpCode : 500);
        echo json_encode(["error" => "Failed to fetch from RAWG API. Code: {$httpCode}"]);
        $conn->close();
        exit;
    }
}

// --- Output Response ---
echo $response;
$conn->close();