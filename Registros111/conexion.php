<?php
// Conexion a MySQL (XAMPP). Crea la base y las tablas si no existen.

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$bd_disponible = false;

try {
    $conexion = new mysqli('localhost', 'root', '');
    $conexion->set_charset('utf8mb4');
    $conexion->query("CREATE DATABASE IF NOT EXISTS sae_escolar CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci");
    $conexion->select_db('sae_escolar');

    // Del archivo .sql solo se ejecutan los CREATE TABLE y el INSERT del administrador
    $sql = file_get_contents(__DIR__ . '/base_datos_sae.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql); // quita los comentarios
    foreach (explode(';', $sql) as $sentencia) {
        $sentencia = trim($sentencia);
        if (stripos($sentencia, 'CREATE TABLE') === 0 || stripos($sentencia, 'INSERT') === 0) {
            $conexion->query($sentencia);
        }
    }
    $bd_disponible = true;
} catch (Exception $e) {
    error_log('Error de conexion: ' . $e->getMessage());
}
