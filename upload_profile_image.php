<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = "uploads/profile_pics/";
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
    $fileName = $username . "_profile." . $extension;
    $filePath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $filePath)) {
        $conn = new mysqli("localhost", "root", "", "game");
        $stmt = $conn->prepare("UPDATE login SET profile_image = ? WHERE username = ?");
        $stmt->bind_param("ss", $filePath, $username);
        $stmt->execute();

        $_SESSION['update_message'] = "Profile picture updated!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['update_message'] = "Failed to upload file.";
        $_SESSION['message_type'] = "error";
    }
} else {
    $_SESSION['update_message'] = "No file selected or upload error.";
    $_SESSION['message_type'] = "error";
}

header("Location: profile.php");
exit();
