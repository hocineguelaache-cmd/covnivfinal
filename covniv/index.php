<?php
session_start(); // Always start session

// If user is not logged in but "Remember Me" cookie exists
if (isset($_COOKIE['user_id'])) {
    $_SESSION['user_id'] = $_COOKIE['user_id']; // Restore session ID
    $_SESSION['prenom'] = $_COOKIE['prenom']; // Restore username
    header("Location: principal.php"); // Redirect to main page
    exit();
}
if (!isset($_SESSION['user_id']) && !isset($_COOKIE['user_id']) && !isset($_COOKIE['prenom'])) {
    header("Location: acceuil.php"); // Redirect to home page if not logged in
    exit();
}
exit();
?>
