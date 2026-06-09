<?php
// Funciones compartidas para validacion, metadata, respuestas JSON y persistencia del registro.

declare(strict_types=1);

/**
 * Crea una conexion PDO a MySQL.
 *
 * @param array<string, string> $database_config Configuracion con host, database, username, password y charset.
 * @return PDO Conexion PDO lista para consultas preparadas.
 */
function create_pdo_connection(array $database_config): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $database_config['host'],
        $database_config['database'],
        $database_config['charset']
    );

    return new PDO($dsn, $database_config['username'], $database_config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * Envia una respuesta JSON y finaliza el endpoint.
 *
 * @param array<string, mixed> $payload Datos serializables a JSON.
 * @param int $status_code Codigo HTTP de respuesta.
 * @return never
 */
function json_response(array $payload, int $status_code = 200): never
{
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Lee JSON del cuerpo de la peticion.
 *
 * @return array<string, mixed> Datos decodificados o arreglo vacio.
 */
function read_json_request(): array
{
    $raw_body = file_get_contents('php://input');
    if ($raw_body === false || trim($raw_body) === '') {
        return [];
    }

    $decoded_body = json_decode($raw_body, true);
    return is_array($decoded_body) ? $decoded_body : [];
}

/**
 * Normaliza texto ingresado por el usuario.
 *
 * @param mixed $value Valor recibido desde POST o JSON.
 * @return string Texto recortado y sin etiquetas HTML.
 */
function clean_text(mixed $value): string
{
    return trim(strip_tags((string) $value));
}

/**
 * Normaliza campos que deben ser unicos para evitar duplicados por mayusculas o espacios.
 *
 * @param mixed $value Valor recibido desde POST o JSON.
 * @return string Texto normalizado en minusculas.
 */
function clean_unique_value(mixed $value): string
{
    return mb_strtolower(clean_text($value), 'UTF-8');
}

/**
 * Genera un UUID version 4 para identificar usuarios o clientes API.
 *
 * @return string UUID v4.
 */
function create_uuid_v4(): string
{
    $random_bytes = random_bytes(16);
    $random_bytes[6] = chr((ord($random_bytes[6]) & 0x0f) | 0x40);
    $random_bytes[8] = chr((ord($random_bytes[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($random_bytes), 4));
}

/**
 * Detecta datos basicos del navegador desde el user agent.
 *
 * @param string $user_agent Cadena user agent enviada por el navegador.
 * @return array{name: string, version: string} Nombre y version detectados.
 */
function detect_browser(string $user_agent): array
{
    $browser_patterns = [
        'Edg' => 'Microsoft Edge',
        'OPR' => 'Opera',
        'Chrome' => 'Chrome',
        'Firefox' => 'Firefox',
        'Safari' => 'Safari',
    ];

    foreach ($browser_patterns as $pattern => $browser_name) {
        if (preg_match('/' . preg_quote($pattern, '/') . '\/([0-9.]+)/', $user_agent, $matches) === 1) {
            return ['name' => $browser_name, 'version' => $matches[1]];
        }
    }

    return ['name' => 'Desconocido', 'version' => 'Desconocida'];
}

/**
 * Detecta sistema operativo desde el user agent.
 *
 * @param string $user_agent Cadena user agent enviada por el navegador.
 * @return string Sistema operativo detectado.
 */
function detect_operating_system(string $user_agent): string
{
    $os_patterns = [
        '/Windows NT/i' => 'Windows',
        '/Android/i' => 'Android',
        '/iPhone|iPad|iPod/i' => 'iOS',
        '/Mac OS X/i' => 'macOS',
        '/Linux/i' => 'Linux',
    ];

    foreach ($os_patterns as $pattern => $os_name) {
        if (preg_match($pattern, $user_agent) === 1) {
            return $os_name;
        }
    }

    return 'Desconocido';
}

/**
 * Detecta tipo de dispositivo desde user agent y ancho de pantalla.
 *
 * @param string $user_agent Cadena user agent enviada por el navegador.
 * @param int $screen_width Ancho de pantalla informado por JavaScript.
 * @return string Tipo de dispositivo detectado.
 */
function detect_device_type(string $user_agent, int $screen_width): string
{
    if (preg_match('/Mobile|Android|iPhone|iPod/i', $user_agent) === 1 || ($screen_width > 0 && $screen_width < 768)) {
        return 'mobile';
    }

    if (preg_match('/iPad|Tablet/i', $user_agent) === 1 || ($screen_width >= 768 && $screen_width < 1024)) {
        return 'tablet';
    }

    return 'desktop';
}

/**
 * Recolecta metadata del cliente combinando datos del servidor y JavaScript.
 *
 * @param array<string, mixed> $payload Datos enviados por JavaScript.
 * @return array<string, string|null> Metadata lista para guardar.
 */
function collect_client_metadata(array $payload): array
{
    $metadata_payload = is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [];
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? clean_text($metadata_payload['user_agent'] ?? '');
    $screen_width = (int) ($metadata_payload['screen_width'] ?? 0);
    $screen_height = (int) ($metadata_payload['screen_height'] ?? 0);
    $browser = detect_browser($user_agent);
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $ip_hash = $ip_address !== '' ? hash('sha256', $ip_address) : null;

    return [
        'dispositivo' => detect_device_type($user_agent, $screen_width),
        'navegador_nombre' => $browser['name'],
        'navegador_version' => $browser['version'],
        'sistema_operativo' => detect_operating_system($user_agent),
        'resolucion_pantalla' => $screen_width . 'x' . $screen_height,
        'user_agent' => $user_agent,
        'idioma' => clean_text($metadata_payload['language'] ?? ''),
        'zona_horaria' => clean_text($metadata_payload['timezone'] ?? ''),
        'ip_hash' => $ip_hash,
    ];
}

/**
 * Valida la clave de acceso del usuario.
 *
 * @param string $plain_password Clave sin hash recibida desde el formulario.
 * @return string|null Mensaje de error o null si cumple con las reglas.
 */
function validate_plain_password(string $plain_password): ?string
{
    if (strlen($plain_password) < 8) {
        return 'La clave debe tener al menos 8 caracteres.';
    }

    if (preg_match('/[A-Z]/', $plain_password) !== 1) {
        return 'La clave debe incluir al menos una mayuscula.';
    }

    if (preg_match('/[0-9]/', $plain_password) !== 1) {
        return 'La clave debe incluir al menos un numero.';
    }

    if (preg_match('/[^a-zA-Z0-9]/', $plain_password) !== 1) {
        return 'La clave debe incluir al menos un simbolo.';
    }

    return null;
}

/**
 * Valida los datos completos del formulario de registro.
 *
 * @param array<string, mixed> $payload Datos recibidos desde el frontend.
 * @return array<string, string> Errores indexados por nombre de campo.
 */
function validate_registration_payload(array $payload): array
{
    $errors = [];
    $required_fields = [
        'nombre' => 'Ingresa tu nombre.',
        'apellido' => 'Ingresa tu apellido.',
        'dni' => 'Ingresa tu DNI.',
        'email' => 'Ingresa tu email.',
        'celular_whatsapp' => 'Ingresa tu celular de WhatsApp.',
        'seudonimo_publico' => 'Ingresa tu seudonimo publico.',
        'seudonimo_secreto' => 'Ingresa tu seudonimo secreto.',
        'clave_acceso' => 'Ingresa una clave para tu cuenta.',
    ];

    foreach ($required_fields as $field_name => $message) {
        if (clean_text($payload[$field_name] ?? '') === '') {
            $errors[$field_name] = $message;
        }
    }

    if (!isset($errors['email']) && filter_var(clean_unique_value($payload['email'] ?? ''), FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Ingresa un email valido.';
    }

    if (!isset($errors['dni']) && preg_match('/^[0-9]{7,12}$/', clean_text($payload['dni'] ?? '')) !== 1) {
        $errors['dni'] = 'El DNI debe tener entre 7 y 12 numeros.';
    }

    if (!isset($errors['celular_whatsapp']) && preg_match('/^[0-9+()\-\s]{8,30}$/', clean_text($payload['celular_whatsapp'] ?? '')) !== 1) {
        $errors['celular_whatsapp'] = 'Ingresa un celular valido.';
    }

    foreach (['seudonimo_publico', 'seudonimo_secreto'] as $nickname_field) {
        if (!isset($errors[$nickname_field]) && preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', clean_text($payload[$nickname_field] ?? '')) !== 1) {
            $errors[$nickname_field] = 'Usa entre 3 y 60 caracteres: letras, numeros, punto, guion o guion bajo.';
        }
    }

    if (!isset($errors['clave_acceso'])) {
        $password_error = validate_plain_password((string) ($payload['clave_acceso'] ?? ''));
        if ($password_error !== null) {
            $errors['clave_acceso'] = $password_error;
        }
    }

    return $errors;
}

/**
 * Devuelve la consulta SQL que corresponde a un campo unico.
 *
 * @param string $field_name Campo permitido a verificar.
 * @return array{sql: string, uses_lowercase: bool}|null Configuracion de consulta o null si el campo no es valido.
 */
function get_unique_field_query_config(string $field_name): ?array
{
    $query_map = [
        'email' => [
            'sql' => 'SELECT 1 FROM civic_users WHERE email = :field_value LIMIT 1',
            'uses_lowercase' => true,
        ],
        'dni' => [
            'sql' => 'SELECT 1 FROM civic_users WHERE dni = :field_value LIMIT 1',
            'uses_lowercase' => false,
        ],
        'celular_whatsapp' => [
            'sql' => 'SELECT 1 FROM civic_users WHERE celular_whatsapp = :field_value LIMIT 1',
            'uses_lowercase' => false,
        ],
        'seudonimo_secreto' => [
            'sql' => 'SELECT 1 FROM civic_users WHERE seudonimo_secreto = :field_value LIMIT 1',
            'uses_lowercase' => false,
        ],
        'seudonimo_publico' => [
            'sql' => 'SELECT 1 FROM civic_user_public_aliases WHERE seudonimo_publico = :field_value LIMIT 1',
            'uses_lowercase' => false,
        ],
    ];

    return $query_map[$field_name] ?? null;
}

/**
 * Busca si un valor unico ya existe en la base.
 *
 * @param PDO $pdo_connection Conexion PDO activa.
 * @param string $field_name Campo permitido a verificar.
 * @param string $field_value Valor normalizado que se desea consultar.
 * @return bool Verdadero si el valor ya existe.
 */
function unique_value_exists(PDO $pdo_connection, string $field_name, string $field_value): bool
{
    $query_config = get_unique_field_query_config($field_name);
    if ($query_config === null) {
        return false;
    }

    $statement = $pdo_connection->prepare($query_config['sql']);
    $statement->execute(['field_value' => $field_value]);

    return $statement->fetchColumn() !== false;
}

/**
 * Devuelve errores de duplicado para todos los campos unicos del registro.
 *
 * @param PDO $pdo_connection Conexion PDO activa.
 * @param array<string, mixed> $payload Datos recibidos desde el frontend.
 * @return array<string, string> Errores indexados por campo duplicado.
 */
function validate_unique_registration_fields(PDO $pdo_connection, array $payload): array
{
    $errors = [];
    $unique_fields = [
        'email' => 'Este email ya esta registrado.',
        'dni' => 'Este DNI ya esta registrado.',
        'celular_whatsapp' => 'Este celular ya esta registrado.',
        'seudonimo_publico' => 'Este seudonimo publico ya esta en uso.',
        'seudonimo_secreto' => 'Este seudonimo secreto ya esta en uso.',
    ];

    foreach ($unique_fields as $field_name => $message) {
        $query_config = get_unique_field_query_config($field_name);
        $field_value = ($query_config !== null && $query_config['uses_lowercase'] === true)
            ? clean_unique_value($payload[$field_name] ?? '')
            : clean_text($payload[$field_name] ?? '');

        if ($field_value !== '' && unique_value_exists($pdo_connection, $field_name, $field_value)) {
            $errors[$field_name] = $message;
        }
    }

    return $errors;
}

/**
 * Guarda un usuario completo y su primer seudonimo publico en la base de datos.
 *
 * @param PDO $pdo_connection Conexion PDO activa.
 * @param array<string, mixed> $payload Datos del formulario.
 * @param array<string, string|null> $metadata Metadata recolectada del cliente.
 * @return int ID autoincremental del usuario creado.
 */
function insert_registered_user(PDO $pdo_connection, array $payload, array $metadata): int
{
    $statement = $pdo_connection->prepare(
        'INSERT INTO civic_users (
            nombre, apellido, dni, email, celular_whatsapp, seudonimo_secreto, clave_hash,
            dispositivo, navegador_nombre, navegador_version, sistema_operativo, resolucion_pantalla,
            user_agent, idioma, zona_horaria, ip_hash, api_subject
        ) VALUES (
            :nombre, :apellido, :dni, :email, :celular_whatsapp, :seudonimo_secreto, :clave_hash,
            :dispositivo, :navegador_nombre, :navegador_version, :sistema_operativo, :resolucion_pantalla,
            :user_agent, :idioma, :zona_horaria, :ip_hash, :api_subject
        )'
    );

    $statement->execute([
        'nombre' => clean_text($payload['nombre'] ?? ''),
        'apellido' => clean_text($payload['apellido'] ?? ''),
        'dni' => clean_text($payload['dni'] ?? ''),
        'email' => clean_unique_value($payload['email'] ?? ''),
        'celular_whatsapp' => clean_text($payload['celular_whatsapp'] ?? ''),
        'seudonimo_secreto' => clean_text($payload['seudonimo_secreto'] ?? ''),
        'clave_hash' => password_hash((string) ($payload['clave_acceso'] ?? ''), PASSWORD_DEFAULT),
        'dispositivo' => $metadata['dispositivo'],
        'navegador_nombre' => $metadata['navegador_nombre'],
        'navegador_version' => $metadata['navegador_version'],
        'sistema_operativo' => $metadata['sistema_operativo'],
        'resolucion_pantalla' => $metadata['resolucion_pantalla'],
        'user_agent' => $metadata['user_agent'],
        'idioma' => $metadata['idioma'],
        'zona_horaria' => $metadata['zona_horaria'],
        'ip_hash' => $metadata['ip_hash'],
        'api_subject' => create_uuid_v4(),
    ]);

    $user_id = (int) $pdo_connection->lastInsertId();

    $alias_statement = $pdo_connection->prepare(
        'INSERT INTO civic_user_public_aliases (
            user_id, seudonimo_publico, es_principal
        ) VALUES (
            :user_id, :seudonimo_publico, :es_principal
        )'
    );

    $alias_statement->execute([
        'user_id' => $user_id,
        'seudonimo_publico' => clean_text($payload['seudonimo_publico'] ?? ''),
        'es_principal' => 1,
    ]);

    return $user_id;
}

/**
 * Guarda o actualiza un email incompleto para remarketing.
 *
 * @param PDO $pdo_connection Conexion PDO activa.
 * @param string $email Email validado y normalizado.
 * @param array<string, string|null> $metadata Metadata recolectada del cliente.
 * @return void
 */
function upsert_incomplete_email(PDO $pdo_connection, string $email, array $metadata): void
{
    $statement = $pdo_connection->prepare(
        'INSERT INTO civic_incomplete_emails (
            email, dispositivo, navegador_nombre, navegador_version, sistema_operativo,
            resolucion_pantalla, user_agent, idioma, zona_horaria, ip_hash
        ) VALUES (
            :email, :dispositivo, :navegador_nombre, :navegador_version, :sistema_operativo,
            :resolucion_pantalla, :user_agent, :idioma, :zona_horaria, :ip_hash
        )
        ON DUPLICATE KEY UPDATE
            fecha_ultimo_registro = CURRENT_TIMESTAMP,
            dispositivo = VALUES(dispositivo),
            navegador_nombre = VALUES(navegador_nombre),
            navegador_version = VALUES(navegador_version),
            sistema_operativo = VALUES(sistema_operativo),
            resolucion_pantalla = VALUES(resolucion_pantalla),
            user_agent = VALUES(user_agent),
            idioma = VALUES(idioma),
            zona_horaria = VALUES(zona_horaria),
            ip_hash = VALUES(ip_hash)'
    );

    $statement->execute([
        'email' => $email,
        'dispositivo' => $metadata['dispositivo'],
        'navegador_nombre' => $metadata['navegador_nombre'],
        'navegador_version' => $metadata['navegador_version'],
        'sistema_operativo' => $metadata['sistema_operativo'],
        'resolucion_pantalla' => $metadata['resolucion_pantalla'],
        'user_agent' => $metadata['user_agent'],
        'idioma' => $metadata['idioma'],
        'zona_horaria' => $metadata['zona_horaria'],
        'ip_hash' => $metadata['ip_hash'],
    ]);
}
