<?php
// Template HTML del correo de activacion enviado a usuarios pendientes del sistema civico.

declare(strict_types=1);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Activacion de cuenta</title>
    <style><?= $email_css ?></style>
</head>
<body>
    <div class="mail_shell">
        <div class="mail_card">
            <p class="mail_eyebrow">Registro Civico</p>
            <h1>Activa tu cuenta</h1>
            <p class="mail_copy">
                Hola <?= escape_html($full_name !== '' ? $full_name : ''); ?>, ya recibimos tu registro.
                Para habilitar tu acceso, confirma tu email desde el siguiente boton.
            </p>
            <p class="mail_cta_row">
                <a class="mail_cta" href="<?= escape_html($activation_url); ?>">Activar cuenta</a>
            </p>
            <p class="mail_copy">
                Este enlace tiene una validez de <?= escape_html($expiration_hours); ?> horas.
                Si vence antes de usarlo, el sistema te enviara uno nuevo automaticamente cuando intentes abrirlo.
            </p>
            <p class="mail_link_label">Si el boton no funciona, copia y pega este enlace en tu navegador:</p>
            <p class="mail_link_plain"><?= escape_html($activation_url); ?></p>
            <p class="mail_footer">
                Si no reconoces este registro, puedes ignorar este mensaje.
                <a href="<?= escape_html($support_url); ?>">Volver al registro</a>
            </p>
        </div>
    </div>
</body>
</html>
