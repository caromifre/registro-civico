<?php
// Pagina publica que informa al usuario que su link vencio y que el sistema ya reenvio uno nuevo.

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$activation_token_lifetime_hours = get_activation_token_lifetime_hours($application_config['app']);
$civico_login_url = get_civico_login_url($application_config['app']);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo correo enviado</title>
    <link rel="stylesheet" href="assets/css/activation.css">
</head>
<body>
    <main class="activation_shell">
        <section class="activation_card">
            <span class="activation_badge is_warning">Activacion</span>
            <h1>Tu link habia vencido</h1>
            <p>Detectamos que el enlace anterior ya no estaba vigente y reenviamos automaticamente un nuevo correo de activacion.</p>
            <p>Revisa tu bandeja de entrada y, si hace falta, tambien spam o correo no deseado. El nuevo enlace vuelve a tener una validez de <?= escape_html((string) $activation_token_lifetime_hours); ?> horas.</p>
            <div class="activation_actions">
                <a class="activation_link" href="<?= escape_html($civico_login_url !== '' ? $civico_login_url : rtrim((string) ($application_config['app']['public_base_url'] ?? ''), '/') . '/index.php'); ?>">Ir al login de Civico</a>
            </div>
        </section>
    </main>
</body>
</html>
