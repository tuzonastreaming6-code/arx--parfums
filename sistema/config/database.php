<?php
/**
 * ARX PARFUMS - Conexión a la base de datos (PDO)
 * Configuración por defecto para XAMPP (ajustar según el entorno).
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'arx_parfums');
define('DB_USER', 'root');
define('DB_PASS', ''); // En XAMPP por defecto es vacio

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('Error de conexión a la base de datos: ' . $e->getMessage());
        }
    }
    return $pdo;
}
