<?php
session_start();
header("Location: " . (isset($_SESSION['user_id']) ? "principal.php" : "acceuil.php"));
exit();
