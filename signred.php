<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$database = "game";

// Connect to database
$conn = mysqli_connect($servername, $username, $password, $database);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Signup Confirmation</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #000000 0%, #4b0000 50%, #ff3c00 100%);
      color: #fff;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }
    .profile-box {
      background: #191616ff;
      padding: 40px;
      border-radius: 10px;
      box-shadow: 0 15px 25px rgba(0,0,0,0.2);
      width: 100%;
      max-width: 400px;
      text-align: center;
    }
    h2 {
      margin-bottom: 20px;
      background: linear-gradient(45deg, #ff6b6b, #4ecdc4);
      background-clip:border-box;
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .info {
      margin-bottom: 10px;
      font-size: 18px;
    }
    .logout-btn {
      margin-top: 20px;
      padding: 10px 20px;
      background: #ff6b6b;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
    }
    .logout-btn:hover {
      background: #ff4444;
    }
  </style>
</head>
<body>

<div class="profile-box">
  <h2>Welcome</h2>
  <div class="info"><strong>Signup Succesful...</div>

  <!-- Add more fields if your `login` table has them -->
  
    <form method="post" action="login.php">
    <button class="logout-btn" type="submit">Login</button>
  </form>
</div>

</body>
</html>
