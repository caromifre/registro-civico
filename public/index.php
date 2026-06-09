<?php
// Vista publica del formulario de registro civico.

declare(strict_types=1);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro civico</title>
    <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
    <main class="registration_shell">
        <section class="registration_panel" aria-labelledby="registration_title">
            <div class="panel_header">
                <p class="eyebrow">Identidad civica digital</p>
                <h1 id="registration_title">Crear registro</h1>
                <p class="header_copy">Completá tus datos para habilitar tu identidad de acceso en futuras aplicaciones vinculadas.</p>
            </div>

            <div id="form_status" class="form_status" role="status" aria-live="polite" hidden></div>

            <form id="registration_form" class="registration_form" novalidate>
                <div class="form_grid">
                    <label class="field_group">
                        <span>Nombre</span>
                        <input type="text" name="nombre" autocomplete="given-name" required maxlength="80">
                        <small data-error-for="nombre"></small>
                    </label>

                    <label class="field_group">
                        <span>Apellido</span>
                        <input type="text" name="apellido" autocomplete="family-name" required maxlength="80">
                        <small data-error-for="apellido"></small>
                    </label>

                    <label class="field_group">
                        <span>DNI</span>
                        <input type="text" name="dni" inputmode="numeric" autocomplete="off" required maxlength="12">
                        <small data-error-for="dni"></small>
                    </label>

                    <label class="field_group">
                        <span>Email</span>
                        <input type="email" name="email" autocomplete="email" required maxlength="190">
                        <small data-error-for="email"></small>
                    </label>

                    <label class="field_group">
                        <span>Nro celular (WhatsApp)</span>
                        <input type="tel" name="celular_whatsapp" autocomplete="tel" required maxlength="30">
                        <small data-error-for="celular_whatsapp"></small>
                    </label>

                    <label class="field_group">
                        <span>Seudónimo público</span>
                        <input type="text" name="seudonimo_publico" autocomplete="off" required maxlength="60">
                        <small data-error-for="seudonimo_publico"></small>
                    </label>

                    <label class="field_group field_full">
                        <span>Seudónimo secreto</span>
                        <input type="password" name="seudonimo_secreto" autocomplete="new-password" required maxlength="60">
                        <small data-error-for="seudonimo_secreto"></small>
                    </label>
                </div>

                <div class="privacy_note">
                    La fecha de registro y metadata técnica del acceso se guardan para seguridad, auditoría y soporte del futuro servicio de login.
                </div>

                <button class="primary_button" type="submit">Crear registro</button>
            </form>
        </section>
    </main>

    <script src="assets/js/register.js" defer></script>
</body>
</html>
