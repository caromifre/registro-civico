<?php
// Pagina publica que consume el token de activacion y habilita la cuenta pendiente del usuario.

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$activation_token = clean_text($_GET['token'] ?? '');
$civico_login_url = get_civico_login_url($application_config['app']);
$page_title = 'Link de activacion invalido';
$page_badge = 'Activacion';
$page_badge_class = 'is_error';
$page_message = 'El enlace recibido no es valido o ya no se encuentra disponible.';
$secondary_message = 'Solicita un nuevo registro o revisa el correo mas reciente de activacion.';

if ($activation_token !== '') {
    try {
        $user_row = find_user_by_activation_token($pdo_connection, $activation_token);

        if ($user_row === null) {
            $page_message = 'No pudimos encontrar una cuenta pendiente asociada a este enlace.';
        } elseif ((string) ($user_row['estado_activacion'] ?? '') === 'activa') {
            $page_title = 'Cuenta ya activada';
            $page_badge_class = 'is_success';
            $page_message = 'Tu cuenta ya estaba activa. Ya puedes ingresar a Civico con tus credenciales.';
            $secondary_message = 'Si llegaste aqui desde un correo viejo, puedes ignorarlo.';
        } elseif (($user_row['token_activacion_expira_en'] ?? null) !== null
            && strtotime((string) $user_row['token_activacion_expira_en']) !== false
            && strtotime((string) $user_row['token_activacion_expira_en']) < time()
        ) {
            $mail_result = issue_and_send_activation_email(
                $pdo_connection,
                $application_config['app'],
                $user_row,
                'expired_link'
            );

            if ($mail_result['mail_sent'] === false) {
                throw new RuntimeException('No se pudo reenviar el correo de activacion despues del vencimiento.');
            }

            register_user_audit_event(
                $pdo_connection,
                (int) $user_row['id'],
                (string) $user_row['email'],
                'activation_link_expired',
                'public.activate_account',
                [
                    'previous_expiration' => $user_row['token_activacion_expira_en'],
                ]
            );

            header('Location: activation_expired.php');
            exit;
        } else {
            if (!$civico_pdo_connection instanceof PDO) {
                throw new RuntimeException('La conexion con Civico no esta disponible.');
            }

            $pdo_connection->beginTransaction();
            $civico_pdo_connection->beginTransaction();

            mark_local_user_as_activated($pdo_connection, (int) $user_row['id']);

            if ((int) ($user_row['civico_user_id'] ?? 0) > 0) {
                activate_civico_access_user(
                    $civico_pdo_connection,
                    $application_config['civico'],
                    (int) $user_row['civico_user_id']
                );
            }

            register_user_audit_event(
                $pdo_connection,
                (int) $user_row['id'],
                (string) $user_row['email'],
                'account_activated',
                'public.activate_account',
                [
                    'civico_user_id' => (int) ($user_row['civico_user_id'] ?? 0),
                ]
            );

            $civico_pdo_connection->commit();
            $pdo_connection->commit();

            $page_title = 'Cuenta activada';
            $page_badge_class = 'is_success';
            $page_message = 'Tu cuenta fue activada correctamente y ya puedes ingresar a Civico.';
            $secondary_message = 'Puedes volver al sitio y autenticarte con tu email o tu alias publico.';
        }
    } catch (Throwable $exception) {
        if ($civico_pdo_connection instanceof PDO && $civico_pdo_connection->inTransaction()) {
            $civico_pdo_connection->rollBack();
        }

        if ($pdo_connection->inTransaction()) {
            $pdo_connection->rollBack();
        }

        log_backend_error($application_config['app'], 'public.activate_account', $exception, [
            'token_prefix' => substr($activation_token, 0, 12),
        ]);

        $page_title = 'No pudimos activar tu cuenta';
        $page_badge_class = 'is_error';
        $page_message = 'Ocurrio un problema al procesar tu enlace de activacion.';
        $secondary_message = 'Intenta nuevamente mas tarde o solicita un nuevo correo de activacion.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape_html($page_title); ?></title>
    <link rel="stylesheet" href="assets/css/activation.css">
</head>
<body>
    <main class="activation_shell">
        <section class="activation_card">
            <span class="activation_badge <?= escape_html($page_badge_class); ?>"><?= escape_html($page_badge); ?></span>
            <h1><?= escape_html($page_title); ?></h1>
            <p><?= escape_html($page_message); ?></p>
            <p><?= escape_html($secondary_message); ?></p>
            <div class="activation_actions">
                <a class="activation_link" href="<?= escape_html($civico_login_url !== '' ? $civico_login_url : rtrim((string) ($application_config['app']['public_base_url'] ?? ''), '/') . '/index.php'); ?>">Ir al login de Civico</a>
            </div>
        </section>
    </main>
</body>
</html>
