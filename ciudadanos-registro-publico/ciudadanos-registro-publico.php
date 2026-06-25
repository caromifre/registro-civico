<?php
/**
 * Descripcion general: plugin para exponer un formulario publico de registro,
 * crear usuarios subscriber pendientes de activacion, enviar correos de
 * activacion y registrar auditoria y errores estructurados en JSON.
 *
 * Plugin Name: Ciudadanos Registro Publico
 * Plugin URI: https://ciudadanos.ar
 * Description: Formulario publico de registro con activacion por correo para WordPress.
 * Version: 1.0.0
 * Author: Proyecto Civico
 * Text Domain: ciudadanos-registro-publico
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CIUDADANOS_REGISTRO_PLUGIN_VERSION', '1.0.0' );
define( 'CIUDADANOS_REGISTRO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CIUDADANOS_REGISTRO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CIUDADANOS_REGISTRO_SHORTCODE', 'ciudadanos_registro_publico' );
define( 'CIUDADANOS_REGISTRO_OPTION_PAGE_ID', 'ciudadanos_registro_page_id' );
define( 'CIUDADANOS_REGISTRO_META_DNI', 'ciudadanos_dni' );
define( 'CIUDADANOS_REGISTRO_META_LANGUAGE', 'ciudadanos_language' );
define( 'CIUDADANOS_REGISTRO_META_STATUS', 'ciudadanos_activation_status' );
define( 'CIUDADANOS_REGISTRO_META_TOKEN', 'ciudadanos_activation_token' );
define( 'CIUDADANOS_REGISTRO_META_TOKEN_EXPIRES', 'ciudadanos_activation_token_expires' );
define( 'CIUDADANOS_REGISTRO_META_REQUEST_IP', 'ciudadanos_registration_ip' );
define( 'CIUDADANOS_REGISTRO_META_REQUEST_AGENT', 'ciudadanos_registration_agent' );

/**
 * Descripcion general: devuelve el nombre completo de la tabla de auditoria.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - string con el nombre completo de la tabla.
 */
function ciudadanos_registro_get_audit_table_name() {
	global $wpdb;

	return $wpdb->prefix . 'ciudadanos_audit_log';
}

/**
 * Descripcion general: devuelve el nombre completo de la tabla de perfiles de wpForo.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - string con el nombre completo de la tabla.
 */
function ciudadanos_registro_get_wpforo_profiles_table_name() {
	global $wpdb;

	return $wpdb->prefix . 'wpforo_profiles';
}

/**
 * Descripcion general: devuelve el nombre completo de la tabla de grupos de wpForo.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - string con el nombre completo de la tabla.
 */
function ciudadanos_registro_get_wpforo_usergroups_table_name() {
	global $wpdb;

	return $wpdb->prefix . 'wpforo_usergroups';
}

/**
 * Descripcion general: devuelve la ruta absoluta del archivo JSON de errores.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - string con la ruta absoluta al archivo JSON.
 */
function ciudadanos_registro_get_error_log_path() {
	$upload_data = wp_upload_dir();
	$log_dir     = trailingslashit( $upload_data['basedir'] ) . 'ciudadanos-logs';

	if ( ! file_exists( $log_dir ) ) {
		wp_mkdir_p( $log_dir );
	}

	return trailingslashit( $log_dir ) . 'registro-errores.json';
}

/**
 * Descripcion general: registra errores o eventos tecnicos en un archivo JSON.
 *
 * Parametros:
 * - string $error_code: identificador corto del error.
 * - string $message: mensaje legible del error o evento.
 * - array $context_data: datos de contexto serializables en JSON.
 *
 * Devuelve:
 * - void.
 */
function ciudadanos_registro_log_error( $error_code, $message, $context_data = array() ) {
	$log_path      = ciudadanos_registro_get_error_log_path();
	$current_items = array();

	if ( file_exists( $log_path ) ) {
		$raw_content = file_get_contents( $log_path );
		$decoded_log = json_decode( $raw_content, true );

		if ( is_array( $decoded_log ) ) {
			$current_items = $decoded_log;
		}
	}

	$current_items[] = array(
		'error_code'   => sanitize_key( $error_code ),
		'message'      => sanitize_text_field( $message ),
		'context_data' => $context_data,
		'request_uri'  => isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
		'request_ip'   => ciudadanos_registro_get_request_ip(),
		'logged_at'    => current_time( 'mysql', true ),
	);

	if ( count( $current_items ) > 500 ) {
		$current_items = array_slice( $current_items, -500 );
	}

	file_put_contents( $log_path, wp_json_encode( $current_items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ), LOCK_EX );
}

/**
 * Descripcion general: devuelve la IP de origen de la peticion actual.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - string con la IP saneada o vacia si no existe.
 */
function ciudadanos_registro_get_request_ip() {
	$request_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';

	return sanitize_text_field( $request_ip );
}

/**
 * Descripcion general: devuelve el user agent de la peticion actual.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - string con el user agent saneado o vacio si no existe.
 */
function ciudadanos_registro_get_request_agent() {
	$request_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';

	return sanitize_text_field( $request_agent );
}

/**
 * Descripcion general: guarda una accion relevante del usuario en la base de datos.
 *
 * Parametros:
 * - int $user_id: ID del usuario relacionado, o 0 si aun no existe.
 * - string $action_name: accion realizada.
 * - string $source_module: modulo donde ocurre la accion.
 * - array $context_data: datos de contexto serializables en JSON.
 *
 * Devuelve:
 * - void.
 */
function ciudadanos_registro_log_audit( $user_id, $action_name, $source_module, $context_data = array() ) {
	global $wpdb;

	$wpdb->insert(
		ciudadanos_registro_get_audit_table_name(),
		array(
			'user_id'       => absint( $user_id ),
			'action_name'   => sanitize_key( $action_name ),
			'source_module' => sanitize_text_field( $source_module ),
			'context_data'  => wp_json_encode( $context_data, JSON_UNESCAPED_UNICODE ),
			'created_at'    => current_time( 'mysql', true ),
		),
		array( '%d', '%s', '%s', '%s', '%s' )
	);
}

/**
 * Descripcion general: crea la tabla de auditoria y la pagina publica al activar el plugin.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - void.
 */
function ciudadanos_registro_activate_plugin() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table_name      = ciudadanos_registro_get_audit_table_name();
	$charset_collate = $wpdb->get_charset_collate();
	$sql_statement   = "CREATE TABLE {$table_name} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action_name varchar(120) NOT NULL DEFAULT '',
		source_module varchar(120) NOT NULL DEFAULT '',
		context_data longtext NULL,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id),
		KEY action_name (action_name),
		KEY created_at (created_at)
	) {$charset_collate};";

	dbDelta( $sql_statement );

	$page_title = 'Registro ciudadano';
	$page_slug  = 'registro-ciudadano';
	$page_id    = (int) get_option( CIUDADANOS_REGISTRO_OPTION_PAGE_ID, 0 );

	if ( $page_id > 0 && get_post( $page_id ) ) {
		return;
	}

	$existing_page = get_page_by_path( $page_slug );

	if ( $existing_page instanceof WP_Post ) {
		update_option( CIUDADANOS_REGISTRO_OPTION_PAGE_ID, (int) $existing_page->ID );
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => $page_title,
			'post_name'    => $page_slug,
			'post_content' => '[' . CIUDADANOS_REGISTRO_SHORTCODE . ']',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		)
	);

	if ( ! is_wp_error( $page_id ) ) {
		update_option( CIUDADANOS_REGISTRO_OPTION_PAGE_ID, (int) $page_id );
	}
}

register_activation_hook( __FILE__, 'ciudadanos_registro_activate_plugin' );

/**
 * Descripcion general: carga los recursos del formulario en el frontend.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - void.
 */
function ciudadanos_registro_enqueue_assets() {
	wp_register_style(
		'ciudadanos-registro-publico',
		CIUDADANOS_REGISTRO_PLUGIN_URL . 'assets/css/ciudadanos-registro-publico.css',
		array(),
		CIUDADANOS_REGISTRO_PLUGIN_VERSION
	);

	wp_register_script(
		'ciudadanos-registro-publico',
		CIUDADANOS_REGISTRO_PLUGIN_URL . 'assets/js/ciudadanos-registro-publico.js',
		array(),
		CIUDADANOS_REGISTRO_PLUGIN_VERSION,
		true
	);
}

add_action( 'wp_enqueue_scripts', 'ciudadanos_registro_enqueue_assets' );

/**
 * Descripcion general: valida si una clave cumple con la politica definida.
 *
 * Parametros:
 * - string $plain_password: clave en texto plano.
 *
 * Devuelve:
 * - bool true si cumple la politica, false en caso contrario.
 */
function ciudadanos_registro_is_password_valid( $plain_password ) {
	$password_pattern = '/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/';

	return (bool) preg_match( $password_pattern, $plain_password );
}

/**
 * Descripcion general: valida y normaliza los datos del formulario publico.
 *
 * Parametros:
 * - array $raw_form_data: datos recibidos por POST.
 *
 * Devuelve:
 * - array con dos claves:
 *   - sanitized_data: array con datos saneados.
 *   - errors: array de mensajes de validacion.
 */
function ciudadanos_registro_validate_form_data( $raw_form_data ) {
	$sanitized_data = array(
		'user_login'   => isset( $raw_form_data['user_login'] ) ? sanitize_user( wp_unslash( $raw_form_data['user_login'] ), true ) : '',
		'user_email'   => isset( $raw_form_data['user_email'] ) ? sanitize_email( wp_unslash( $raw_form_data['user_email'] ) ) : '',
		'user_dni'     => isset( $raw_form_data['user_dni'] ) ? preg_replace( '/\D+/', '', wp_unslash( $raw_form_data['user_dni'] ) ) : '',
		'first_name'   => isset( $raw_form_data['first_name'] ) ? sanitize_text_field( wp_unslash( $raw_form_data['first_name'] ) ) : '',
		'last_name'    => isset( $raw_form_data['last_name'] ) ? sanitize_text_field( wp_unslash( $raw_form_data['last_name'] ) ) : '',
		'user_locale'  => isset( $raw_form_data['user_locale'] ) ? sanitize_text_field( wp_unslash( $raw_form_data['user_locale'] ) ) : 'es_ES',
		'user_pass'    => isset( $raw_form_data['user_pass'] ) ? (string) wp_unslash( $raw_form_data['user_pass'] ) : '',
	);
	$validation_errors = array();

	if ( empty( $sanitized_data['user_login'] ) ) {
		$validation_errors[] = 'El alias publico es obligatorio.';
	} elseif ( username_exists( $sanitized_data['user_login'] ) ) {
		$validation_errors[] = 'El alias publico ya esta en uso.';
	}

	if ( empty( $sanitized_data['user_email'] ) ) {
		$validation_errors[] = 'El correo electronico es obligatorio.';
	} elseif ( ! is_email( $sanitized_data['user_email'] ) ) {
		$validation_errors[] = 'El correo electronico no es valido.';
	} elseif ( email_exists( $sanitized_data['user_email'] ) ) {
		$validation_errors[] = 'El correo electronico ya esta registrado.';
	}

	if ( empty( $sanitized_data['user_dni'] ) ) {
		$validation_errors[] = 'El DNI es obligatorio.';
	} elseif ( ciudadanos_registro_dni_exists( $sanitized_data['user_dni'] ) ) {
		$validation_errors[] = 'El DNI ya esta registrado.';
	}

	if ( empty( $sanitized_data['user_pass'] ) ) {
		$validation_errors[] = 'La clave es obligatoria.';
	} elseif ( ! ciudadanos_registro_is_password_valid( $sanitized_data['user_pass'] ) ) {
		$validation_errors[] = 'La clave debe tener al menos 8 caracteres, una mayuscula, un numero y un simbolo.';
	}

	if ( empty( $sanitized_data['user_locale'] ) ) {
		$sanitized_data['user_locale'] = 'es_ES';
	}

	return array(
		'sanitized_data' => $sanitized_data,
		'errors'         => $validation_errors,
	);
}

/**
 * Descripcion general: verifica si un DNI ya existe en los metadatos de usuario.
 *
 * Parametros:
 * - string $user_dni: numero de documento solo con digitos.
 *
 * Devuelve:
 * - bool true si el DNI existe, false si no existe.
 */
function ciudadanos_registro_dni_exists( $user_dni ) {
	$user_query = new WP_User_Query(
		array(
			'number'     => 1,
			'meta_key'   => CIUDADANOS_REGISTRO_META_DNI,
			'meta_value' => $user_dni,
			'fields'     => 'ID',
		)
	);

	return ! empty( $user_query->get_results() );
}

/**
 * Descripcion general: genera y guarda un token de activacion para un usuario.
 *
 * Parametros:
 * - int $user_id: ID del usuario.
 *
 * Devuelve:
 * - string token plano para enviar por correo.
 */
function ciudadanos_registro_create_activation_token( $user_id ) {
	$plain_token   = wp_generate_password( 48, false, false );
	$hashed_token  = wp_hash_password( $plain_token );
	$expire_at_gmt = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS * 2 );

	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_TOKEN, $hashed_token );
	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_TOKEN_EXPIRES, $expire_at_gmt );
	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_STATUS, 'pending' );

	return $plain_token;
}

/**
 * Descripcion general: construye la URL de activacion para un usuario.
 *
 * Parametros:
 * - int $user_id: ID del usuario.
 * - string $plain_token: token plano generado para activacion.
 *
 * Devuelve:
 * - string con la URL completa de activacion.
 */
function ciudadanos_registro_get_activation_url( $user_id, $plain_token ) {
	$page_id          = (int) get_option( CIUDADANOS_REGISTRO_OPTION_PAGE_ID, 0 );
	$default_base_url = home_url( '/' );
	$base_url         = $page_id > 0 ? get_permalink( $page_id ) : $default_base_url;

	if ( empty( $base_url ) ) {
		$base_url = $default_base_url;
	}

	return add_query_arg(
		array(
			'ciudadanos_action' => 'activate_account',
			'user_id'           => absint( $user_id ),
			'activation_token'  => rawurlencode( $plain_token ),
		),
		$base_url
	);
}

/**
 * Descripcion general: envia el correo de activacion al usuario recien creado.
 *
 * Parametros:
 * - WP_User $user_object: objeto del usuario destinatario.
 * - string $activation_url: URL publica para activar la cuenta.
 *
 * Devuelve:
 * - bool true si WordPress acepta el envio, false en caso contrario.
 */
function ciudadanos_registro_send_activation_email( $user_object, $activation_url ) {
	$mail_subject = 'Activa tu cuenta en Ciudadanos';
	$mail_message = implode(
		"\n\n",
		array(
			'Hola ' . $user_object->display_name . ',',
			'Recibimos tu solicitud de registro. Para activar tu cuenta, hace clic en el siguiente enlace:',
			$activation_url,
			'El enlace vence en 48 horas.',
			'Si no hiciste esta solicitud, podes ignorar este mensaje.',
		)
	);
	$mail_headers = array( 'Content-Type: text/plain; charset=UTF-8' );

	return wp_mail( $user_object->user_email, $mail_subject, $mail_message, $mail_headers );
}

/**
 * Descripcion general: crea el usuario pendiente de activacion y guarda sus metadatos.
 *
 * Parametros:
 * - array $sanitized_data: datos saneados del formulario.
 *
 * Devuelve:
 * - int|WP_Error ID del usuario creado o error de WordPress.
 */
function ciudadanos_registro_create_user( $sanitized_data ) {
	$display_name = trim( $sanitized_data['first_name'] . ' ' . $sanitized_data['last_name'] );

	if ( '' === $display_name ) {
		$display_name = $sanitized_data['user_login'];
	}

	$user_id = wp_insert_user(
		array(
			'user_login'   => $sanitized_data['user_login'],
			'user_pass'    => $sanitized_data['user_pass'],
			'user_email'   => $sanitized_data['user_email'],
			'first_name'   => $sanitized_data['first_name'],
			'last_name'    => $sanitized_data['last_name'],
			'display_name' => $display_name,
			'role'         => 'subscriber',
			'locale'       => $sanitized_data['user_locale'],
		)
	);

	if ( is_wp_error( $user_id ) ) {
		return $user_id;
	}

	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_DNI, $sanitized_data['user_dni'] );
	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_LANGUAGE, $sanitized_data['user_locale'] );
	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_REQUEST_IP, ciudadanos_registro_get_request_ip() );
	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_REQUEST_AGENT, ciudadanos_registro_get_request_agent() );
	ciudadanos_registro_sync_wpforo_profile( $user_id, false );

	return $user_id;
}

/**
 * Descripcion general: obtiene el grupo por defecto de wpForo para nuevos usuarios.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - array|null con los datos del grupo o null si no existe.
 */
function ciudadanos_registro_get_default_wpforo_group() {
	global $wpdb;

	$usergroups_table = ciudadanos_registro_get_wpforo_usergroups_table_name();
	$group_row        = $wpdb->get_row(
		"SELECT groupid, name, utitle, role, access, color, cans, visible, secondary, is_default
		FROM {$usergroups_table}
		WHERE is_default = 1
		ORDER BY groupid ASC
		LIMIT 1",
		ARRAY_A
	);

	if ( empty( $group_row ) ) {
		return null;
	}

	return $group_row;
}

/**
 * Descripcion general: crea o actualiza el perfil del usuario en wpForo y su cache en usermeta.
 *
 * Parametros:
 * - int $user_id: ID del usuario WordPress.
 * - bool $is_email_confirmed: indica si el correo ya fue confirmado.
 *
 * Devuelve:
 * - bool true si la sincronizacion fue exitosa, false si no pudo ejecutarse.
 */
function ciudadanos_registro_sync_wpforo_profile( $user_id, $is_email_confirmed ) {
	global $wpdb;

	$user_object = get_user_by( 'id', $user_id );

	if ( ! ( $user_object instanceof WP_User ) ) {
		return false;
	}

	$default_group = ciudadanos_registro_get_default_wpforo_group();

	if ( empty( $default_group ) ) {
		ciudadanos_registro_log_error(
			'wpforo_group_missing',
			'No se encontro un grupo por defecto en wpForo.',
			array(
				'user_id' => $user_id,
			)
		);
		return false;
	}

	$profiles_table   = ciudadanos_registro_get_wpforo_profiles_table_name();
	$existing_profile = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$profiles_table} WHERE userid = %d LIMIT 1",
			$user_id
		),
		ARRAY_A
	);
	$profile_fields   = array(
		'facebook'  => '',
		'linkedin'  => '',
		'instagram' => '',
		'vkontakte' => '',
		'twitter'   => '',
		'youtube'   => '',
		'telegram'  => '',
		'skype'     => '',
	);
	$profile_data     = array(
		'userid'             => $user_id,
		'title'              => 'Member',
		'groupid'            => (int) $default_group['groupid'],
		'secondary_groupids' => '',
		'avatar'             => '',
		'cover'              => '',
		'posts'              => isset( $existing_profile['posts'] ) ? (int) $existing_profile['posts'] : 0,
		'topics'             => isset( $existing_profile['topics'] ) ? (int) $existing_profile['topics'] : 0,
		'questions'          => isset( $existing_profile['questions'] ) ? (int) $existing_profile['questions'] : 0,
		'answers'            => isset( $existing_profile['answers'] ) ? (int) $existing_profile['answers'] : 0,
		'comments'           => isset( $existing_profile['comments'] ) ? (int) $existing_profile['comments'] : 0,
		'reactions_in'       => null,
		'reactions_out'      => null,
		'points'             => isset( $existing_profile['points'] ) ? (int) $existing_profile['points'] : 0,
		'custom_points'      => isset( $existing_profile['custom_points'] ) ? (int) $existing_profile['custom_points'] : 0,
		'online_time'        => isset( $existing_profile['online_time'] ) ? (int) $existing_profile['online_time'] : 0,
		'timezone'           => '',
		'location'           => '',
		'signature'          => '',
		'about'              => '',
		'occupation'         => '',
		'status'             => 'active',
		'is_email_confirmed' => $is_email_confirmed ? 1 : 0,
		'is_mention_muted'   => 0,
		'fields'             => wp_json_encode( $profile_fields, JSON_UNESCAPED_UNICODE ),
	);

	if ( empty( $existing_profile ) ) {
		$insert_result = $wpdb->insert(
			$profiles_table,
			$profile_data,
			array(
				'%d', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%d',
				'%d', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s',
				'%s', '%s', '%d', '%d', '%s',
			)
		);

		if ( false === $insert_result ) {
			ciudadanos_registro_log_error(
				'wpforo_profile_insert_error',
				'No fue posible insertar el perfil de wpForo.',
				array(
					'user_id' => $user_id,
				)
			);
			return false;
		}
	} else {
		$update_result = $wpdb->update(
			$profiles_table,
			$profile_data,
			array( 'userid' => $user_id ),
			array(
				'%d', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%d',
				'%d', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s',
				'%s', '%s', '%d', '%d', '%s',
			),
			array( '%d' )
		);

		if ( false === $update_result ) {
			ciudadanos_registro_log_error(
				'wpforo_profile_update_error',
				'No fue posible actualizar el perfil de wpForo.',
				array(
					'user_id' => $user_id,
				)
			);
			return false;
		}
	}

	update_user_meta(
		$user_id,
		'_wpf_member_obj',
		ciudadanos_registro_build_wpforo_member_cache( $user_object, $profile_data, $default_group )
	);

	return true;
}

/**
 * Descripcion general: construye el objeto cacheado que wpForo guarda en usermeta.
 *
 * Parametros:
 * - WP_User $user_object: usuario de WordPress.
 * - array $profile_data: fila normalizada del perfil de wpForo.
 * - array $group_data: fila del grupo de wpForo.
 *
 * Devuelve:
 * - array con la estructura cacheada del usuario para wpForo.
 */
function ciudadanos_registro_build_wpforo_member_cache( $user_object, $profile_data, $group_data ) {
	$first_name   = get_user_meta( $user_object->ID, 'first_name', true );
	$last_name    = get_user_meta( $user_object->ID, 'last_name', true );
	$display_name = $user_object->display_name;

	return array(
		'ID'                  => (string) $user_object->ID,
		'user_login'          => (string) $user_object->user_login,
		'user_pass'           => (string) $user_object->user_pass,
		'user_nicename'       => (string) $user_object->user_nicename,
		'user_email'          => (string) $user_object->user_email,
		'user_url'            => (string) $user_object->user_url,
		'user_registered'     => (string) $user_object->user_registered,
		'user_activation_key' => (string) $user_object->user_activation_key,
		'user_status'         => (string) $user_object->user_status,
		'display_name'        => (string) $display_name,
		'userid'              => (string) $user_object->ID,
		'title'               => (string) $profile_data['title'],
		'groupid'             => (string) $profile_data['groupid'],
		'secondary_groupids'  => (string) $profile_data['secondary_groupids'],
		'avatar'              => (string) $profile_data['avatar'],
		'cover'               => (string) $profile_data['cover'],
		'posts'               => (string) $profile_data['posts'],
		'topics'              => (string) $profile_data['topics'],
		'questions'           => (string) $profile_data['questions'],
		'answers'             => (string) $profile_data['answers'],
		'comments'            => (string) $profile_data['comments'],
		'reactions_in'        => null,
		'reactions_out'       => null,
		'points'              => (string) $profile_data['points'],
		'custom_points'       => (string) $profile_data['custom_points'],
		'online_time'         => (string) $profile_data['online_time'],
		'timezone'            => (string) $profile_data['timezone'],
		'location'            => (string) $profile_data['location'],
		'signature'           => (string) $profile_data['signature'],
		'about'               => (string) $profile_data['about'],
		'occupation'          => (string) $profile_data['occupation'],
		'status'              => (string) $profile_data['status'],
		'is_email_confirmed'  => (string) $profile_data['is_email_confirmed'],
		'is_mention_muted'    => (string) $profile_data['is_mention_muted'],
		'fields'              => (string) $profile_data['fields'],
		'name'                => (string) $group_data['name'],
		'cans'                => (string) $group_data['cans'],
		'description'         => (string) ( $group_data['description'] ?? '' ),
		'utitle'              => (string) $group_data['utitle'],
		'role'                => (string) $group_data['role'],
		'access'              => (string) $group_data['access'],
		'color'               => (string) $group_data['color'],
		'visible'             => (string) $group_data['visible'],
		'secondary'           => (string) $group_data['secondary'],
		'is_default'          => (string) $group_data['is_default'],
		'group_name'          => (string) $group_data['name'],
		'group_color'         => (string) $group_data['color'],
		'first_name'          => (string) $first_name,
		'last_name'           => (string) $last_name,
	);
}

/**
 * Descripcion general: procesa el envio del formulario publico y redirige con mensajes.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - void.
 */
function ciudadanos_registro_handle_form_submission() {
	if ( 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}

	if ( empty( $_POST['ciudadanos_registro_action'] ) || 'submit_public_registration' !== sanitize_key( wp_unslash( $_POST['ciudadanos_registro_action'] ) ) ) {
		return;
	}

	if ( empty( $_POST['ciudadanos_registro_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ciudadanos_registro_nonce'] ) ), 'ciudadanos_registro_submit' ) ) {
		ciudadanos_registro_log_error(
			'invalid_nonce',
			'Fallo de validacion del nonce en el formulario publico.',
			array()
		);
		ciudadanos_registro_safe_redirect(
			array(
				'registro_estado'  => 'error',
				'registro_mensaje' => rawurlencode( 'La solicitud no pudo validarse. Recarga la pagina e intenta nuevamente.' ),
			)
		);
	}

	$validation_result = ciudadanos_registro_validate_form_data( $_POST );

	if ( ! empty( $validation_result['errors'] ) ) {
		ciudadanos_registro_log_error(
			'validation_error',
			'El formulario publico contiene errores de validacion.',
			array(
				'errors'      => $validation_result['errors'],
				'user_login'  => $validation_result['sanitized_data']['user_login'],
				'user_email'  => $validation_result['sanitized_data']['user_email'],
				'user_dni'    => $validation_result['sanitized_data']['user_dni'],
				'user_locale' => $validation_result['sanitized_data']['user_locale'],
			)
		);

		ciudadanos_registro_safe_redirect(
			array(
				'registro_estado'  => 'error',
				'registro_mensaje' => rawurlencode( implode( ' ', $validation_result['errors'] ) ),
			)
		);
	}

	$user_id = ciudadanos_registro_create_user( $validation_result['sanitized_data'] );

	if ( is_wp_error( $user_id ) ) {
		ciudadanos_registro_log_error(
			'user_creation_error',
			'No fue posible crear el usuario en WordPress.',
			array(
				'errors'     => $user_id->get_error_messages(),
				'user_login' => $validation_result['sanitized_data']['user_login'],
				'user_email' => $validation_result['sanitized_data']['user_email'],
			)
		);

		ciudadanos_registro_safe_redirect(
			array(
				'registro_estado'  => 'error',
				'registro_mensaje' => rawurlencode( 'No fue posible completar el registro. Intenta nuevamente en unos minutos.' ),
			)
		);
	}

	$plain_token    = ciudadanos_registro_create_activation_token( $user_id );
	$user_object    = get_user_by( 'id', $user_id );
	$activation_url = ciudadanos_registro_get_activation_url( $user_id, $plain_token );
	$mail_sent      = ciudadanos_registro_send_activation_email( $user_object, $activation_url );

	ciudadanos_registro_log_audit(
		$user_id,
		'public_registration_submitted',
		'ciudadanos_registro_publico',
		array(
			'user_login'  => $user_object->user_login,
			'user_email'  => $user_object->user_email,
			'user_dni'    => get_user_meta( $user_id, CIUDADANOS_REGISTRO_META_DNI, true ),
			'user_locale' => get_user_meta( $user_id, CIUDADANOS_REGISTRO_META_LANGUAGE, true ),
		)
	);

	if ( ! $mail_sent ) {
		ciudadanos_registro_log_error(
			'activation_email_error',
			'WordPress no pudo enviar el correo de activacion.',
			array(
				'user_id'        => $user_id,
				'activation_url' => $activation_url,
			)
		);

		ciudadanos_registro_safe_redirect(
			array(
				'registro_estado'  => 'error',
				'registro_mensaje' => rawurlencode( 'Tu cuenta fue creada, pero no se pudo enviar el correo de activacion. Contacta al administrador.' ),
			)
		);
	}

	ciudadanos_registro_log_audit(
		$user_id,
		'activation_email_sent',
		'ciudadanos_registro_publico',
		array(
			'user_email' => $user_object->user_email,
		)
	);

	ciudadanos_registro_safe_redirect(
		array(
			'registro_estado'  => 'ok',
			'registro_mensaje' => rawurlencode( 'Registro completado. Revisa tu correo para activar la cuenta.' ),
		)
	);
}

add_action( 'template_redirect', 'ciudadanos_registro_handle_form_submission', 1 );

/**
 * Descripcion general: procesa la activacion de la cuenta mediante token publico.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - void.
 */
function ciudadanos_registro_handle_activation_request() {
	if ( empty( $_GET['ciudadanos_action'] ) || 'activate_account' !== sanitize_key( wp_unslash( $_GET['ciudadanos_action'] ) ) ) {
		return;
	}

	$user_id         = isset( $_GET['user_id'] ) ? absint( wp_unslash( $_GET['user_id'] ) ) : 0;
	$plain_token     = isset( $_GET['activation_token'] ) ? sanitize_text_field( wp_unslash( $_GET['activation_token'] ) ) : '';
	$stored_token    = get_user_meta( $user_id, CIUDADANOS_REGISTRO_META_TOKEN, true );
	$token_expires   = get_user_meta( $user_id, CIUDADANOS_REGISTRO_META_TOKEN_EXPIRES, true );
	$activation_page = ciudadanos_registro_get_redirect_base_url();

	if ( $user_id <= 0 || empty( $plain_token ) || empty( $stored_token ) ) {
		ciudadanos_registro_log_error(
			'activation_request_invalid',
			'La solicitud de activacion no contiene datos validos.',
			array(
				'user_id' => $user_id,
			)
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'registro_estado'  => 'error',
					'registro_mensaje' => rawurlencode( 'El enlace de activacion no es valido.' ),
				),
				$activation_page
			)
		);
		exit;
	}

	if ( ! empty( $token_expires ) && strtotime( $token_expires . ' UTC' ) < time() ) {
		ciudadanos_registro_log_error(
			'activation_token_expired',
			'El token de activacion vencio antes de usarse.',
			array(
				'user_id' => $user_id,
			)
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'registro_estado'  => 'error',
					'registro_mensaje' => rawurlencode( 'El enlace de activacion vencio. Solicita asistencia al administrador.' ),
				),
				$activation_page
			)
		);
		exit;
	}

	if ( ! wp_check_password( $plain_token, $stored_token ) ) {
		ciudadanos_registro_log_error(
			'activation_token_mismatch',
			'El token recibido no coincide con el token almacenado.',
			array(
				'user_id' => $user_id,
			)
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'registro_estado'  => 'error',
					'registro_mensaje' => rawurlencode( 'El enlace de activacion no es valido.' ),
				),
				$activation_page
			)
		);
		exit;
	}

	update_user_meta( $user_id, CIUDADANOS_REGISTRO_META_STATUS, 'active' );
	delete_user_meta( $user_id, CIUDADANOS_REGISTRO_META_TOKEN );
	delete_user_meta( $user_id, CIUDADANOS_REGISTRO_META_TOKEN_EXPIRES );
	ciudadanos_registro_sync_wpforo_profile( $user_id, true );

	ciudadanos_registro_log_audit(
		$user_id,
		'account_activated',
		'ciudadanos_registro_publico',
		array(
			'user_id' => $user_id,
		)
	);

	wp_safe_redirect(
		add_query_arg(
			array(
				'registro_estado'  => 'ok',
				'registro_mensaje' => rawurlencode( 'Tu cuenta fue activada correctamente. Ya puedes iniciar sesion.' ),
			),
			$activation_page
		)
	);
	exit;
}

add_action( 'template_redirect', 'ciudadanos_registro_handle_activation_request', 2 );

/**
 * Descripcion general: bloquea el inicio de sesion hasta que la cuenta este activada.
 *
 * Parametros:
 * - WP_User|WP_Error $user_object: usuario autenticado o error previo.
 * - string $plain_password: clave ingresada en texto plano.
 *
 * Devuelve:
 * - WP_User|WP_Error usuario valido o error de acceso.
 */
function ciudadanos_registro_block_pending_login( $user_object, $plain_password ) {
	if ( is_wp_error( $user_object ) || ! ( $user_object instanceof WP_User ) ) {
		return $user_object;
	}

	$activation_status = get_user_meta( $user_object->ID, CIUDADANOS_REGISTRO_META_STATUS, true );

	if ( 'pending' !== $activation_status ) {
		return $user_object;
	}

	ciudadanos_registro_log_audit(
		$user_object->ID,
		'login_blocked_pending_activation',
		'ciudadanos_registro_publico',
		array(
			'user_login' => $user_object->user_login,
		)
	);

	return new WP_Error(
		'ciudadanos_pending_activation',
		'Tu cuenta aun no fue activada. Revisa tu correo electronico.'
	);
}

add_filter( 'wp_authenticate_user', 'ciudadanos_registro_block_pending_login', 10, 2 );

/**
 * Descripcion general: devuelve la URL base para redirigir mensajes del formulario.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - string URL absoluta y segura.
 */
function ciudadanos_registro_get_redirect_base_url() {
	$page_id  = (int) get_option( CIUDADANOS_REGISTRO_OPTION_PAGE_ID, 0 );
	$page_url = $page_id > 0 ? get_permalink( $page_id ) : home_url( '/' );

	if ( empty( $page_url ) ) {
		$page_url = home_url( '/' );
	}

	return $page_url;
}

/**
 * Descripcion general: redirige al formulario publico con parametros de estado.
 *
 * Parametros:
 * - array $query_args: argumentos de query string.
 *
 * Devuelve:
 * - void.
 */
function ciudadanos_registro_safe_redirect( $query_args ) {
	wp_safe_redirect( add_query_arg( $query_args, ciudadanos_registro_get_redirect_base_url() ) );
	exit;
}

/**
 * Descripcion general: devuelve el mensaje visible del formulario desde la URL.
 *
 * Parametros:
 * - Ninguno.
 *
 * Devuelve:
 * - array con estado y mensaje saneados.
 */
function ciudadanos_registro_get_feedback_message() {
	$feedback_status  = isset( $_GET['registro_estado'] ) ? sanitize_key( wp_unslash( $_GET['registro_estado'] ) ) : '';
	$feedback_message = isset( $_GET['registro_mensaje'] ) ? sanitize_text_field( urldecode( wp_unslash( $_GET['registro_mensaje'] ) ) ) : '';

	return array(
		'status'  => $feedback_status,
		'message' => $feedback_message,
	);
}

/**
 * Descripcion general: renderiza el shortcode del formulario publico.
 *
 * Parametros:
 * - array $shortcode_attributes: atributos del shortcode.
 * - string|null $content: contenido interno del shortcode.
 *
 * Devuelve:
 * - string HTML del formulario completo.
 */
function ciudadanos_registro_render_shortcode( $shortcode_attributes = array(), $content = null ) {
	unset( $shortcode_attributes, $content );

	wp_enqueue_style( 'ciudadanos-registro-publico' );
	wp_enqueue_script( 'ciudadanos-registro-publico' );

	$feedback_data = ciudadanos_registro_get_feedback_message();

	ob_start();
	?>
	<div class="ciudadanos-registro-wrapper">
		<div class="ciudadanos-registro-card">
			<h2>Registro ciudadano</h2>
			<p class="ciudadanos-registro-intro">Completa el formulario para crear tu cuenta. El acceso queda habilitado despues de activar el correo.</p>
			<?php if ( ! empty( $feedback_data['message'] ) ) : ?>
				<div class="ciudadanos-registro-alert ciudadanos-registro-alert-<?php echo esc_attr( 'ok' === $feedback_data['status'] ? 'success' : 'error' ); ?>">
					<?php echo esc_html( $feedback_data['message'] ); ?>
				</div>
			<?php endif; ?>
			<form class="ciudadanos-registro-form" method="post" action="">
				<input type="hidden" name="ciudadanos_registro_action" value="submit_public_registration">
				<?php wp_nonce_field( 'ciudadanos_registro_submit', 'ciudadanos_registro_nonce' ); ?>
				<div class="ciudadanos-registro-grid">
					<label>
						<span>Alias publico *</span>
						<input type="text" name="user_login" maxlength="60" required>
					</label>
					<label>
						<span>Correo electronico *</span>
						<input type="email" name="user_email" maxlength="100" required>
					</label>
					<label>
						<span>DNI *</span>
						<input type="text" name="user_dni" inputmode="numeric" maxlength="16" required>
					</label>
					<label>
						<span>Nombres</span>
						<input type="text" name="first_name" maxlength="100">
					</label>
					<label>
						<span>Apellido</span>
						<input type="text" name="last_name" maxlength="100">
					</label>
					<label>
						<span>Lenguaje</span>
						<select name="user_locale">
							<option value="es_ES" selected>Español</option>
						</select>
					</label>
					<label class="ciudadanos-registro-field-full">
						<span>Rol</span>
						<input type="text" value="subscriber" disabled>
					</label>
					<label class="ciudadanos-registro-field-full">
						<span>Clave *</span>
						<input type="password" name="user_pass" minlength="8" required>
						<small>Minimo 8 caracteres, con al menos 1 mayuscula, 1 numero y 1 simbolo.</small>
					</label>
				</div>
				<button type="submit">Crear cuenta</button>
			</form>
		</div>
	</div>
	<?php

	return (string) ob_get_clean();
}

add_shortcode( CIUDADANOS_REGISTRO_SHORTCODE, 'ciudadanos_registro_render_shortcode' );
