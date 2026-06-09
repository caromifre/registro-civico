<?php
// Carga inicial del sistema: configuracion, conexion a base de datos y funciones compartidas.

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

// $database_config guarda la configuracion externa de MySQL.
$database_config = require __DIR__ . '/../config/database.php';

// $pdo_connection mantiene una unica conexion PDO disponible para los endpoints.
$pdo_connection = create_pdo_connection($database_config);
