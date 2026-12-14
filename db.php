<?php
session_start();

$config = parse_ini_file("../db.ini");

try {
    $pdo = new PDO($config["dsn"], $config["username"], $config["password"]);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
