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
$unique_errors = validate_unique_registration_fields($pdo_connection, $payload);
$errors = array_merge($errors, $unique_errors);

if ($errors !== []) {
    $email = clean_unique_value($payload['email'] ?? '');
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && !unique_value_exists($pdo_connection, 'email', $email)) {
        upsert_incomplete_email($pdo_connection, $email, $metadata);
    }

    json_response(['ok' => false, 'errors' => $errors], 422);
}

try {
    $pdo_connection->beginTransaction();
    $user_id = insert_registered_user($pdo_connection, $payload, $metadata);

    $email = clean_unique_value($payload['email'] ?? '');
    $statement = $pdo_connection->prepare(
        "UPDATE civic_incomplete_emails SET estado = 'convertido', fecha_ultimo_registro = CURRENT_TIMESTAMP WHERE email = :email"
    );
    $statement->execute(['email' => $email]);

    $pdo_connection->commit();
} catch (PDOException $exception) {
    if ($pdo_connection->inTransaction()) {
        $pdo_connection->rollBack();
    }

    if ($exception->getCode() === '23000') {
        json_response([
            'ok' => false,
            'message' => 'Uno de los datos unicos ya fue registrado. Revisa el formulario.',
        ], 409);
    }

    json_response(['ok' => false, 'message' => 'No se pudo completar el registro.'], 500);
}

json_response([
    'ok' => true,
    'message' => 'Registro creado correctamente.',
    'user_id' => $user_id,
]);
