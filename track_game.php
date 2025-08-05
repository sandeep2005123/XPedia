<?php
session_start();
require 'db.php';

$username = $_SESSION['username'];
$gameId = $_POST['game_id'];
$gameTitle = $_POST['game_title'];
$status = $_POST['status'];

$stmt = $pdo->prepare("SELECT * FROM game_status WHERE username = ? AND game_id = ?");
$stmt->execute([$username, $gameId]);

if ($stmt->rowCount() > 0) {
    $update = $pdo->prepare("UPDATE game_status SET status = ?, updated_at = NOW() WHERE username = ? AND game_id = ?");
    $update->execute([$status, $username, $gameId]);
} else {
    $insert = $pdo->prepare("INSERT INTO game_status (username, game_id, game_title, status) VALUES (?, ?, ?, ?)");
    $insert->execute([$username, $gameId, $gameTitle, $status]);
}

header("Location: dashboard.php");
exit;
