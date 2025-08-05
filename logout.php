<?php
session_start(); // Start the session to ensure session_destroy() works on the current session

// Destroy all session variables
session_unset(); // Clears all session variables
session_destroy(); // Destroys the session itself

// --- Clear the "Remember Me" cookie ---
// Set the cookie's expiration date to a time in the past to force the browser to delete it.
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, '/'); // Set value to empty, and expiry to an hour ago
}

// Redirect to the login page
header("Location: login.php");
exit; // Always exit after a header redirect
?>