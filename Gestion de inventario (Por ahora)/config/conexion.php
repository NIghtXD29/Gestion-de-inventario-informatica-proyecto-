<?php
// ==========================================================
// CONFIGURACIÓN PARA LARAGON (MySQL / MariaDB)
// ==========================================================
$host = 'localhost';
$db   = 'inventario_db';
$user = 'root';   // Usuario por defecto de Laragon
$pass = '';       // Laragon no trae contraseña por defecto
$port = '3306';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// ==========================================================
// Si en lugar de MySQL quieres usar PostgreSQL, comenta el
// bloque de arriba y descomenta este (necesitas instalar
// PostgreSQL aparte y habilitar la extensión pdo_pgsql):
// ==========================================================
// $host = 'localhost';
// $db   = 'inventario_db';
// $user = 'postgres';
// $pass = 'tu_contraseña';
// $port = '5432';
//
// try {
//     $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db", $user, $pass, [
//         PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
//         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
//     ]);
// } catch (PDOException $e) {
//     die("Error de conexión a la base de datos: " . $e->getMessage());
// }
?>
