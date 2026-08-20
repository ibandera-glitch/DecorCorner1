<?php
// C:\xampp\htdocs\DecorCorner\conexion.php

$host = 'localhost';
$db   = 'decorcorner_db';
$user = 'root';      // Usuario por defecto en XAMPP
$pass = '';          // Contraseña por defecto en XAMPP (vacía)
$charset = 'utf8mb4';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Si falla la conexión, muestra el error de forma clara
    die("Error al conectar a la base de datos: " . $e->getMessage());
}
?>