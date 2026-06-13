<?php
// Funciones compartidas para validacion, metadata, respuestas JSON y persistencia del registro.

declare(strict_types=1);

/**
 * Crea una conexion PDO a MySQL.
 *
 * @param array<string, mixed> $database_config Configuracion con host, database, username, password y charset.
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
 * Indica si la sincronizacion con Civico esta habilitada y configurada.
 *
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @return bool Verdadero si se debe intentar sincronizar el alta.
 */
function is_civico_sync_enabled(array $civico_database_config): bool
{
    return ($civico_database_config['enabled'] ?? false) === true;
}

/**
 * Devuelve el nombre completo de una tabla de Civico usando el prefijo configurado.
 *
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @param string $table_suffix Nombre base de la tabla sin prefijo.
 * @return string Nombre completo de la tabla.
 */
function get_civico_table_name(array $civico_database_config, string $table_suffix): string
{
    $table_prefix = (string) ($civico_database_config['table_prefix'] ?? '');
    return $table_prefix . $table_suffix;
}

/**
 * Devuelve el alias publico inicial usado como identidad minima en Civico.
 *
 * @param array<string, mixed> $payload Datos recibidos desde el frontend.
 * @return string Alias publico inicial normalizado.
 */
function get_primary_public_alias(array $payload): string
{
    return clean_text($payload['seudonimo_publico'] ?? '');
}

/**
 * Genera el valor para user_nicename en WordPress a partir del alias publico.
 *
 * @param string $public_alias Alias publico inicial del usuario.
 * @return string Nicename con formato slug y longitud compatible con WordPress.
 */
function create_wordpress_user_nicename(string $public_alias): string
{
    $lowercase_alias = mb_strtolower($public_alias, 'UTF-8');
    $slug = preg_replace('/[^a-z0-9_.-]+/i', '-', $lowercase_alias);
    $slug = trim((string) $slug, '-');

    if ($slug === '') {
        $slug = 'usuario';
    }

    return substr($slug, 0, 50);
}

/**
 * Devuelve el estado de activacion local segun el modo de alta configurado.
 *
 * @param string $activation_mode Modo de activacion configurado.
 * @return string Estado de activacion para civic_users.
 */
function get_local_activation_status(string $activation_mode): string
{
    return $activation_mode === 'direct' ? 'activa' : 'pendiente';
}

/**
 * Verifica que la sincronizacion con Civico tenga los datos minimos necesarios.
 *
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @return string|null Mensaje de error o null si la configuracion esta lista.
 */
function validate_civico_sync_configuration(array $civico_database_config): ?string
{
    if (!is_civico_sync_enabled($civico_database_config)) {
        return 'La sincronizacion con Civico esta deshabilitada en config/database.php.';
    }

    if (clean_text($civico_database_config['table_prefix'] ?? '') === '') {
        return 'Falta definir el prefijo de tablas de Civico.';
    }

    if ((int) ($civico_database_config['xprofile_public_alias_field_id'] ?? 0) <= 0) {
        return 'Falta definir civico.xprofile_public_alias_field_id en config/database.php.';
    }

    if (($civico_database_config['activation_mode'] ?? 'direct') !== 'direct') {
        return 'Por ahora solo esta implementada la activacion directa en Civico.';
    }

    return null;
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
 * Devuelve la consulta SQL que corresponde a un campo unico en la base de Civico.
 *
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @param string $field_name Campo permitido a verificar.
 * @return array{sql: string, uses_lowercase: bool}|null Configuracion de consulta o null si el campo no participa de Civico.
 */
function get_civico_unique_field_query_config(array $civico_database_config, string $field_name): ?array
{
    $users_table = get_civico_table_name($civico_database_config, 'users');
    $xprofile_data_table = get_civico_table_name($civico_database_config, 'bp_xprofile_data');
    $alias_field_id = (int) ($civico_database_config['xprofile_public_alias_field_id'] ?? 0);

    // En Civico el field_id se repite entre usuarios porque identifica el tipo de
    // campo de perfil, pero el alias publico guardado en value no debe colisionar
    // con user_login, user_nicename ni con otros values del mismo campo xprofile.
    $public_alias_sql = "SELECT 1 FROM {$users_table} civic_users";

    if ($alias_field_id > 0) {
        $public_alias_sql .= "
                LEFT JOIN {$xprofile_data_table} civic_xprofile
                    ON civic_xprofile.user_id = civic_users.ID
                    AND civic_xprofile.field_id = :alias_field_id";
    }

    $public_alias_sql .= "
                WHERE civic_users.user_login = :user_login_value
                    OR civic_users.user_nicename = :user_nicename_value";

    if ($alias_field_id > 0) {
        $public_alias_sql .= "
                    OR civic_xprofile.value = :xprofile_value";
    }

    $public_alias_sql .= "
                LIMIT 1";

    $query_map = [
        'email' => [
            'sql' => "SELECT 1 FROM {$users_table} WHERE user_email = :field_value LIMIT 1",
            'uses_lowercase' => true,
        ],
        'seudonimo_publico' => [
            'sql' => $public_alias_sql,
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
 * Busca si un valor unico ya existe en la base WordPress/BuddyBoss de Civico.
 *
 * @param PDO $civico_pdo_connection Conexion PDO activa de Civico.
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @param string $field_name Campo permitido a verificar.
 * @param string $field_value Valor normalizado que se desea consultar.
 * @return bool Verdadero si el valor ya existe.
 */
function civico_unique_value_exists(PDO $civico_pdo_connection, array $civico_database_config, string $field_name, string $field_value): bool
{
    $query_config = get_civico_unique_field_query_config($civico_database_config, $field_name);
    if ($query_config === null) {
        return false;
    }

    $statement = $civico_pdo_connection->prepare($query_config['sql']);
    $parameters = [];

    if ($field_name === 'email') {
        $parameters['field_value'] = $field_value;
    }

    if ($field_name === 'seudonimo_publico') {
        $parameters['user_login_value'] = $field_value;
        $parameters['user_nicename_value'] = create_wordpress_user_nicename($field_value);
    }

    if ($field_name === 'seudonimo_publico'
        && (int) ($civico_database_config['xprofile_public_alias_field_id'] ?? 0) > 0
    ) {
        $parameters['alias_field_id'] = (int) ($civico_database_config['xprofile_public_alias_field_id'] ?? 0);
        $parameters['xprofile_value'] = $field_value;
    }

    $statement->execute($parameters);

    return $statement->fetchColumn() !== false;
}

/**
 * Busca si un valor unico ya existe en cualquiera de las bases involucradas en el registro.
 *
 * @param PDO $pdo_connection Conexion PDO activa del sistema de registro.
 * @param PDO|null $civico_pdo_connection Conexion PDO de Civico o null si no corresponde.
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @param string $field_name Campo permitido a verificar.
 * @param string $field_value Valor normalizado que se desea consultar.
 * @return bool Verdadero si el valor ya existe.
 */
function unique_value_exists_in_any_system(
    PDO $pdo_connection,
    ?PDO $civico_pdo_connection,
    array $civico_database_config,
    string $field_name,
    string $field_value
): bool {
    if (unique_value_exists($pdo_connection, $field_name, $field_value)) {
        return true;
    }

    if ($civico_pdo_connection === null || !is_civico_sync_enabled($civico_database_config)) {
        return false;
    }

    return civico_unique_value_exists($civico_pdo_connection, $civico_database_config, $field_name, $field_value);
}

/**
 * Devuelve errores de duplicado para todos los campos unicos del registro.
 *
 * @param PDO $pdo_connection Conexion PDO activa.
 * @param array<string, mixed> $payload Datos recibidos desde el frontend.
 * @return array<string, string> Errores indexados por campo duplicado.
 */
function validate_unique_registration_fields(
    PDO $pdo_connection,
    array $payload,
    ?PDO $civico_pdo_connection = null,
    array $civico_database_config = []
): array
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

        if ($field_value !== '' && unique_value_exists_in_any_system(
            $pdo_connection,
            $civico_pdo_connection,
            $civico_database_config,
            $field_name,
            $field_value
        )) {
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
 * @param string $password_hash Hash de clave ya generado para compartir entre ambas bases.
 * @param string $activation_status Estado inicial de activacion local.
 * @return int ID autoincremental del usuario creado.
 */
function insert_registered_user(
    PDO $pdo_connection,
    array $payload,
    array $metadata,
    string $password_hash,
    string $activation_status
): int
{
    $statement = $pdo_connection->prepare(
        'INSERT INTO civic_users (
            nombre, apellido, dni, email, celular_whatsapp, seudonimo_secreto, clave_hash,
            dispositivo, navegador_nombre, navegador_version, sistema_operativo, resolucion_pantalla,
            user_agent, idioma, zona_horaria, ip_hash, estado_activacion, fecha_activacion, api_subject
        ) VALUES (
            :nombre, :apellido, :dni, :email, :celular_whatsapp, :seudonimo_secreto, :clave_hash,
            :dispositivo, :navegador_nombre, :navegador_version, :sistema_operativo, :resolucion_pantalla,
            :user_agent, :idioma, :zona_horaria, :ip_hash, :estado_activacion, :fecha_activacion, :api_subject
        )'
    );

    $activation_timestamp = $activation_status === 'activa' ? date('Y-m-d H:i:s') : null;

    $statement->execute([
        'nombre' => clean_text($payload['nombre'] ?? ''),
        'apellido' => clean_text($payload['apellido'] ?? ''),
        'dni' => clean_text($payload['dni'] ?? ''),
        'email' => clean_unique_value($payload['email'] ?? ''),
        'celular_whatsapp' => clean_text($payload['celular_whatsapp'] ?? ''),
        'seudonimo_secreto' => clean_text($payload['seudonimo_secreto'] ?? ''),
        'clave_hash' => $password_hash,
        'dispositivo' => $metadata['dispositivo'],
        'navegador_nombre' => $metadata['navegador_nombre'],
        'navegador_version' => $metadata['navegador_version'],
        'sistema_operativo' => $metadata['sistema_operativo'],
        'resolucion_pantalla' => $metadata['resolucion_pantalla'],
        'user_agent' => $metadata['user_agent'],
        'idioma' => $metadata['idioma'],
        'zona_horaria' => $metadata['zona_horaria'],
        'ip_hash' => $metadata['ip_hash'],
        'estado_activacion' => $activation_status,
        'fecha_activacion' => $activation_timestamp,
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
 * Guarda el vinculo entre el usuario local y el usuario provisionado en Civico.
 *
 * @param PDO $pdo_connection Conexion PDO activa del sistema de registro.
 * @param int $registration_user_id ID del usuario en civic_users.
 * @param int $civico_user_id ID del usuario creado en la tabla users de Civico.
 * @return void
 */
function bind_civico_user_to_registration(PDO $pdo_connection, int $registration_user_id, int $civico_user_id): void
{
    $statement = $pdo_connection->prepare(
        'UPDATE civic_users
        SET civico_user_id = :civico_user_id,
            estado_activacion = :estado_activacion,
            fecha_activacion = COALESCE(fecha_activacion, CURRENT_TIMESTAMP)
        WHERE id = :registration_user_id'
    );

    $statement->execute([
        'civico_user_id' => $civico_user_id,
        'estado_activacion' => 'activa',
        'registration_user_id' => $registration_user_id,
    ]);
}

/**
 * Inserta o actualiza un metadato minimo de WordPress para el usuario provisionado.
 *
 * @param PDO $civico_pdo_connection Conexion PDO activa de Civico.
 * @param string $usermeta_table Nombre completo de la tabla usermeta.
 * @param int $civico_user_id ID del usuario en WordPress/BuddyBoss.
 * @param string $meta_key Clave del metadato.
 * @param string $meta_value Valor del metadato.
 * @return void
 */
function upsert_civico_usermeta(
    PDO $civico_pdo_connection,
    string $usermeta_table,
    int $civico_user_id,
    string $meta_key,
    string $meta_value
): void {
    $statement = $civico_pdo_connection->prepare(
        "SELECT umeta_id FROM {$usermeta_table} WHERE user_id = :user_id AND meta_key = :meta_key LIMIT 1"
    );
    $statement->execute([
        'user_id' => $civico_user_id,
        'meta_key' => $meta_key,
    ]);

    $existing_usermeta_id = $statement->fetchColumn();

    if ($existing_usermeta_id !== false) {
        $update_statement = $civico_pdo_connection->prepare(
            "UPDATE {$usermeta_table} SET meta_value = :meta_value WHERE umeta_id = :umeta_id"
        );
        $update_statement->execute([
            'meta_value' => $meta_value,
            'umeta_id' => $existing_usermeta_id,
        ]);

        return;
    }

    $insert_statement = $civico_pdo_connection->prepare(
        "INSERT INTO {$usermeta_table} (user_id, meta_key, meta_value) VALUES (:user_id, :meta_key, :meta_value)"
    );
    $insert_statement->execute([
        'user_id' => $civico_user_id,
        'meta_key' => $meta_key,
        'meta_value' => $meta_value,
    ]);
}

/**
 * Inserta o actualiza el alias publico vigente en la tabla xprofile de Civico.
 *
 * @param PDO $civico_pdo_connection Conexion PDO activa de Civico.
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @param int $civico_user_id ID del usuario en WordPress/BuddyBoss.
 * @param string $public_alias Alias publico visible en Civico.
 * @return void
 */
function upsert_civico_xprofile_public_alias(
    PDO $civico_pdo_connection,
    array $civico_database_config,
    int $civico_user_id,
    string $public_alias
): void {
    $xprofile_data_table = get_civico_table_name($civico_database_config, 'bp_xprofile_data');
    $alias_field_id = (int) ($civico_database_config['xprofile_public_alias_field_id'] ?? 0);

    $statement = $civico_pdo_connection->prepare(
        "SELECT id FROM {$xprofile_data_table} WHERE user_id = :user_id AND field_id = :field_id LIMIT 1"
    );
    $statement->execute([
        'user_id' => $civico_user_id,
        'field_id' => $alias_field_id,
    ]);

    $existing_profile_row_id = $statement->fetchColumn();

    if ($existing_profile_row_id !== false) {
        $update_statement = $civico_pdo_connection->prepare(
            "UPDATE {$xprofile_data_table}
            SET value = :value, last_updated = :last_updated
            WHERE id = :profile_row_id"
        );
        $update_statement->execute([
            'value' => $public_alias,
            'last_updated' => date('Y-m-d H:i:s'),
            'profile_row_id' => $existing_profile_row_id,
        ]);

        return;
    }

    $insert_statement = $civico_pdo_connection->prepare(
        "INSERT INTO {$xprofile_data_table} (field_id, user_id, value, last_updated)
        VALUES (:field_id, :user_id, :value, :last_updated)"
    );
    $insert_statement->execute([
        'field_id' => $alias_field_id,
        'user_id' => $civico_user_id,
        'value' => $public_alias,
        'last_updated' => date('Y-m-d H:i:s'),
    ]);
}

/**
 * Provisiona en Civico el acceso minimo para que el usuario opere en WordPress/BuddyBoss.
 *
 * @param PDO $civico_pdo_connection Conexion PDO activa de Civico.
 * @param array<string, mixed> $civico_database_config Configuracion de la base WordPress/BuddyBoss.
 * @param array<string, mixed> $payload Datos del formulario.
 * @param string $password_hash Hash ya almacenado en civic_users.
 * @param string $registered_at Fecha de registro a replicar en Civico.
 * @return int ID del usuario creado en la tabla users de Civico.
 */
function provision_civico_access_user(
    PDO $civico_pdo_connection,
    array $civico_database_config,
    array $payload,
    string $password_hash,
    string $registered_at
): int {
    $users_table = get_civico_table_name($civico_database_config, 'users');
    $usermeta_table = get_civico_table_name($civico_database_config, 'usermeta');
    $public_alias = get_primary_public_alias($payload);
    $user_nicename = create_wordpress_user_nicename($public_alias);
    $email = clean_unique_value($payload['email'] ?? '');
    $default_role = clean_text($civico_database_config['default_role'] ?? 'subscriber');
    $capabilities_key = (string) ($civico_database_config['table_prefix'] ?? '') . 'capabilities';
    $user_level_key = (string) ($civico_database_config['table_prefix'] ?? '') . 'user_level';
    $serialized_capabilities = sprintf('a:1:{s:%d:"%s";b:1;}', strlen($default_role), $default_role);

    $statement = $civico_pdo_connection->prepare(
        "INSERT INTO {$users_table} (
            user_login, user_pass, user_nicename, user_email, user_url,
            user_registered, user_activation_key, user_status, display_name
        ) VALUES (
            :user_login, :user_pass, :user_nicename, :user_email, :user_url,
            :user_registered, :user_activation_key, :user_status, :display_name
        )"
    );

    $statement->execute([
        'user_login' => $public_alias,
        'user_pass' => $password_hash,
        'user_nicename' => $user_nicename,
        'user_email' => $email,
        'user_url' => '',
        'user_registered' => $registered_at,
        'user_activation_key' => '',
        'user_status' => 0,
        'display_name' => $public_alias,
    ]);

    $civico_user_id = (int) $civico_pdo_connection->lastInsertId();

    upsert_civico_usermeta($civico_pdo_connection, $usermeta_table, $civico_user_id, 'nickname', $public_alias);
    upsert_civico_usermeta($civico_pdo_connection, $usermeta_table, $civico_user_id, $capabilities_key, $serialized_capabilities);
    upsert_civico_usermeta($civico_pdo_connection, $usermeta_table, $civico_user_id, $user_level_key, '0');
    upsert_civico_xprofile_public_alias($civico_pdo_connection, $civico_database_config, $civico_user_id, $public_alias);

    return $civico_user_id;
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
