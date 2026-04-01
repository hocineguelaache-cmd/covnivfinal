<?php
// logout.php
session_start();

// Unset all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Remove cookies
setcookie('user_id', '', time() - (30 * 24 * 60 * 60), '/', '', true, true);
setcookie('prenom', '', time() - (30 * 24 * 60 * 60), '/', '', true, true);

// Redirect to login page
header("Location: login.php");
exit();
?>