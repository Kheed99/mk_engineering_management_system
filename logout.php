<?php
// Ends the session and returns to the homepage.
session_start();
$_SESSION = [];
session_destroy();

require __DIR__ . '/config/config.php';
header('Location: ' . BASE_URL . '/index.php');
exit;
