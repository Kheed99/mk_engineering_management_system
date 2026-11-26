<?php
// Database connection (PDO). Defaults match a fresh XAMPP install.
$host     = "localhost";
$dbname   = "mk_engineering_db";
$username = "root";
$password = ""; // XAMPP's default MySQL root user has no password

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. Check that MySQL is running in XAMPP and that the database "'
        . htmlspecialchars($dbname) . '" exists.');
}
