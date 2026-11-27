<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servidor = getenv('HELP_PETS_DB_HOST') ?: 'localhost';
$usuario = getenv('HELP_PETS_DB_USER') ?: 'root';
$password = getenv('HELP_PETS_DB_PASSWORD');
$baseDatos = getenv('HELP_PETS_DB_NAME') ?: 'veterinaria';

$conexion = new mysqli(
    $servidor,
    $usuario,
    $password === false ? '' : $password,
    $baseDatos
);

$conexion->set_charset('utf8mb4');