<?php
/**
 * Conexión a la base de datos con PDO (MySQL / MariaDB).
 * Ajusta estos valores según tu servidor (por defecto, XAMPP).
 */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'sistema_loreanne';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        // LOREANNE_DSN solo se usa para pruebas automáticas; en producción déjalo sin definir.
        $dsn = getenv('LOREANNE_DSN') ?: 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, getenv('LOREANNE_DSN') ? null : DB_USER, getenv('LOREANNE_DSN') ? null : DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
