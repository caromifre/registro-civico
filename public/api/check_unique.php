<?php
// Endpoint JSON para verificar si un campo unico ya existe.

declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metodo no permitido.'], 405);
}

$payload = read_json_request();
$field_name = clean_text($payload['field_name'] ?? '');
$field_value = $field_name === 'email'
    ? clean_unique_value($payload['field_value'] ?? '')
    : clean_text($payload['field_value'] ?? '');

if ($field_name === '' || $field_value === '') {
    json_response(['ok' => false, 'message' => 'Campo incompleto.'], 422);
}

$exists = unique_value_exists_in_any_system(
    $pdo_connection,
    $civico_pdo_connection,
    $application_config['civico'],
    $field_name,
    $field_value
);

json_response([
    'ok' => true,
    'field_name' => $field_name,
    'exists' => $exists,
]);
