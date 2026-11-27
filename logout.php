<?php
session_start();
$_SESSION = [];
session_destroy();

require __DIR__ . '/config/config.php';
header('Location: ' . BASE_URL . '/index.php');
exit;
