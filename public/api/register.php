<?php
// Endpoint JSON para crear un registro completo de usuario.

declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metodo no permitido.'], 405);
}

$payload = read_json_request();
$metadata = collect_client_metadata($payload);
$errors = validate_registration_payload($payload);
$unique_errors = validate_unique_registration_fields(
    $pdo_connection,
    $payload,
    $civico_pdo_connection,
    $application_config['civico']
);
$errors = array_merge($errors, $unique_errors);

if ($errors !== []) {
    $email = clean_unique_value($payload['email'] ?? '');
    if ($email !== ''
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && !unique_value_exists_in_any_system($pdo_connection, $civico_pdo_connection, $application_config['civico'], 'email', $email)
    ) {
        upsert_incomplete_email($pdo_connection, $email, $metadata);
    }

    json_response(['ok' => false, 'errors' => $errors], 422);
}

$civico_configuration_error = validate_civico_sync_configuration($application_config['civico']);
if ($civico_configuration_error !== null) {
    json_response([
        'ok' => false,
        'message' => $civico_configuration_error,
    ], 500);
}

$activation_mode = (string) ($application_config['civico']['activation_mode'] ?? 'direct');
$activation_configuration_error = validate_activation_mail_configuration($application_config['app'], $activation_mode);
if ($activation_configuration_error !== null) {
    json_response([
        'ok' => false,
        'message' => $activation_configuration_error,
    ], 500);
}

$user_id = 0;
$civico_user_id = 0;
$mail_sent = false;

try {
    $password_hash = password_hash((string) ($payload['clave_acceso'] ?? ''), PASSWORD_DEFAULT);
    $activation_status = get_local_activation_status($activation_mode);

    if (!$civico_pdo_connection instanceof PDO) {
        throw new RuntimeException('La conexion con Civico no esta disponible.');
    }

    $pdo_connection->beginTransaction();
    $civico_pdo_connection->beginTransaction();

    $user_id = insert_registered_user($pdo_connection, $payload, $metadata, $password_hash, $activation_status);
    $registered_at = date('Y-m-d H:i:s');
    $civico_user_id = provision_civico_access_user(
        $civico_pdo_connection,
        $application_config['civico'],
        $payload,
        $password_hash,
        $registered_at,
        $activation_mode
    );
    bind_civico_user_to_registration($pdo_connection, $user_id, $civico_user_id, $activation_status);

    $email = clean_unique_value($payload['email'] ?? '');
    $statement = $pdo_connection->prepare(
        "UPDATE civic_incomplete_emails SET estado = 'convertido', fecha_ultimo_registro = CURRENT_TIMESTAMP WHERE email = :email"
    );
    $statement->execute(['email' => $email]);

    register_user_audit_event(
        $pdo_connection,
        $user_id,
        $email,
        'user_registered',
        'api.register',
        [
            'activation_mode' => $activation_mode,
            'civico_user_id' => $civico_user_id,
            'metadata' => $metadata,
        ]
    );

    $civico_pdo_connection->commit();
    $pdo_connection->commit();

    if ($activation_mode === 'email') {
        $mail_result = issue_and_send_activation_email(
            $pdo_connection,
            $application_config['app'],
            [
                'id' => $user_id,
                'nombre' => clean_text($payload['nombre'] ?? ''),
                'apellido' => clean_text($payload['apellido'] ?? ''),
                'email' => $email,
            ],
            'registration'
        );
        $mail_sent = $mail_result['mail_sent'];

        if ($mail_sent === false) {
            log_backend_error(
                $application_config['app'],
                'api.register.mail',
                new RuntimeException('php mail() devolvio false durante el envio del correo de activacion.'),
                ['user_id' => $user_id, 'email' => $email]
            );
        }
    }
} catch (Throwable $exception) {
    if ($civico_pdo_connection instanceof PDO && $civico_pdo_connection->inTransaction()) {
        $civico_pdo_connection->rollBack();
    }

    if ($pdo_connection->inTransaction()) {
        $pdo_connection->rollBack();
    }

    if ($exception->getCode() === '23000') {
        json_response([
            'ok' => false,
            'message' => 'Uno de los datos unicos ya fue registrado. Revisa el formulario.',
        ], 409);
    }

    log_backend_error($application_config['app'], 'api.register', $exception, [
        'email' => clean_unique_value($payload['email'] ?? ''),
        'civico_user_id' => $civico_user_id,
        'user_id' => $user_id,
    ]);

    json_response(['ok' => false, 'message' => 'No se pudo completar el registro.'], 500);
}

json_response([
    'ok' => true,
    'message' => $activation_mode === 'email'
        ? ($mail_sent
            ? 'Registro creado. Te enviamos un correo con tu link de activacion, valido por ' . get_activation_token_lifetime_hours($application_config['app']) . ' horas.'
            : 'Registro creado, pero no se pudo confirmar el envio del correo de activacion. Revisa la configuracion de mail().')
        : 'Registro creado y activado correctamente.',
    'user_id' => $user_id,
    'civico_user_id' => $civico_user_id,
    'mail_sent' => $mail_sent,
]);
