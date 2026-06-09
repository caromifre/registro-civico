<?php
// Configuracion de conexion MySQL para el sistema de registro civico.

declare(strict_types=1);

// $database_config contiene los datos necesarios para abrir una conexion PDO.
$database_config = [
    'host' => 'localhost',
    'database' => 'proyecto_civico',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];

return $database_config;
