<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
$username = $_SESSION['username'];

$conn = new mysqli("localhost", "root", "", "game");
$result = $conn->query("SELECT profile_image FROM login WHERE username = '$username'");
$row = $result->fetch_assoc();

if (!empty($row['profile_image']) && file_exists($row['profile_image'])) {
    unlink($row['profile_image']); // Delete the file
}

$conn->query("UPDATE login SET profile_image = NULL WHERE username = '$username'");

$_SESSION['update_message'] = "Profile picture removed.";
$_SESSION['message_type'] = "success";
header("Location: profile.php");
exit();
