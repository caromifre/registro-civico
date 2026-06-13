<?php
// Endpoint JSON para almacenar emails incompletos con posible uso de remarketing.

declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metodo no permitido.'], 405);
}

$payload = read_json_request();
$email = clean_unique_value($payload['email'] ?? '');

if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    json_response(['ok' => false, 'message' => 'Email invalido.'], 422);
}

if (unique_value_exists_in_any_system($pdo_connection, $civico_pdo_connection, $application_config['civico'], 'email', $email)) {
    json_response(['ok' => true, 'message' => 'Email ya registrado.']);
}

$metadata = collect_client_metadata($payload);
upsert_incomplete_email($pdo_connection, $email, $metadata);

json_response(['ok' => true, 'message' => 'Email guardado.']);
