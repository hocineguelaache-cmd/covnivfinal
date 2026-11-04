<?php
$conn = mysqli_connect(
    getenv('DB_HOST') ?: 'localhost',
    getenv('DB_USER') ?: 'root',
    getenv('DB_PASS') ?: '',
    getenv('DB_NAME') ?: 'covnivii'
);
if (!$conn) {
    error_log("DB error: " . mysqli_connect_error());
    die("Service indisponible.");
}
mysqli_set_charset($conn, 'utf8mb4');






