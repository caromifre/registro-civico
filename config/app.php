<?php
// Configuracion general de activacion por email, urls publicas y logging del sistema civico.

declare(strict_types=1);

// $application_config contiene los ajustes no vinculados a la conexion de bases.
$application_config = [
    'public_base_url' => 'http://localhost/registro-civico/public',
    'civico_login_url' => 'http://localhost/civico/wp-login.php',
    'activation_token_lifetime_hours' => 24,
    'mail' => [
        'from_email' => 'no-reply@example.com',
        'from_name' => 'Registro Civico',
        'activation_subject' => 'Activa tu cuenta de Civico',
    ],
    'logging' => [
        'backend_json_log_path' => __DIR__ . '/../logs/backend-errors.jsonl',
    ],
];

return $application_config;
