<?php
session_start();
require 'db.php';

if (!isset($_SESSION['username']) || !isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id = $_GET['id'];
$username = $_SESSION['username'];

// Delete only if the game belongs to the logged-in user
$stmt = $pdo->prepare("DELETE FROM game_status WHERE id = ? AND username = ?");
$stmt->execute([$id, $username]);

header("Location: dashboard.php");
exit;
