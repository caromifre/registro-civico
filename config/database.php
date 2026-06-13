<?php
// Configuracion de conexion MySQL para el sistema de registro civico.

declare(strict_types=1);

// $database_config contiene la configuracion de la base local y la base WordPress/BuddyBoss.
$database_config = [
    'registro' => [
        'host' => 'localhost',
        'database' => 'proyecto_civico',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'civico' => [
        'enabled' => false,
        'host' => 'localhost',
        'database' => 'civico',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'table_prefix' => 'NTOyI6O0u_',
        'default_role' => 'subscriber',
        'activation_mode' => 'direct',
        'xprofile_public_alias_field_id' => 0,
    ],
];

return $database_config;
