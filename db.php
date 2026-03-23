<?php
$host = "localhost";
$port = "3306";
$db = "post_php";
$user = "root";
$password = "123456";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
try{
    $pdo = new PDO($dsn, $user, $password);
   
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
