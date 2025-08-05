<?php
require 'db.php';

$id = $_POST['id'];
$status = $_POST['status'];
$hours = $_POST['hours_played'] ?? 0;
$start = $_POST['started_at'] ?: null;
$finish = $_POST['finished_at'] ?: null;

$stmt = $pdo->prepare("UPDATE game_status SET status = ?, hours_played = ?, started_at = ?, finished_at = ? WHERE id = ?");
$stmt->execute([$status, $hours, $start, $finish, $id]);

header("Location: dashboard.php");
exit;
