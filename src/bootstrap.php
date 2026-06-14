<?php
// Carga inicial del sistema: configuracion, conexion a base de datos y funciones compartidas.

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

// $database_config guarda la configuracion externa de MySQL.
$database_config = require __DIR__ . '/../config/database.php';

// $base_application_config contiene urls publicas, activacion por email y logging.
$base_application_config = require __DIR__ . '/../config/app.php';

// $legacy_database_config conserva compatibilidad con la configuracion plana anterior.
$legacy_database_config = isset($database_config['host']) ? $database_config : null;

// $registration_database_config contiene la conexion principal del sistema de registro.
$registration_database_config = $legacy_database_config ?? ($database_config['registro'] ?? []);

// $civico_database_config contiene la conexion del sitio WordPress/BuddyBoss a sincronizar.
$civico_database_config = is_array($database_config['civico'] ?? null) ? $database_config['civico'] : [];

// $application_config expone la configuracion completa a los endpoints.
$application_config = [
    'registro' => $registration_database_config,
    'civico' => $civico_database_config,
    'app' => is_array($base_application_config) ? $base_application_config : [],
];

// $pdo_connection mantiene la conexion principal del sistema de registro.
$pdo_connection = create_pdo_connection($registration_database_config);

// $civico_pdo_connection mantiene la conexion del sitio Civico cuando la sincronizacion esta habilitada.
$civico_pdo_connection = null;
if (is_civico_sync_enabled($civico_database_config)) {
    $civico_pdo_connection = create_pdo_connection($civico_database_config);
}
