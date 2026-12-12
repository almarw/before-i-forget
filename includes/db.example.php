<?php
/*
 * KEEP your own includes/db.php — this file is only an example.
 * Your db.php must create a PDO object called $pdo, like this:
 */
$host = 'localhost';
$db   = 'before_i_forget';
$user = 'root';
$pass = '';

$pdo = new PDO(
    "mysql:host=$host;dbname=$db;charset=utf8mb4",
    $user,
    $pass,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
