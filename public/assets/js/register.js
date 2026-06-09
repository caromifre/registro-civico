// Logica del formulario de registro civico: metadata, validacion asincronica y envio JSON.

const registration_form = document.querySelector('#registration_form');
const form_status = document.querySelector('#form_status');
const unique_fields = ['email', 'dni', 'celular_whatsapp', 'seudonimo_publico', 'seudonimo_secreto'];
let registration_completed = false;

/**
 * Recolecta metadata disponible en el navegador.
 *
 * @returns {Object} Metadata tecnica del cliente.
 */
function collect_browser_metadata() {
    return {
        user_agent: navigator.userAgent || '',
        language: navigator.language || '',
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || '',
        screen_width: window.screen?.width || 0,
        screen_height: window.screen?.height || 0
    };
}

/**
 * Muestra un mensaje general del formulario.
 *
 * @param {string} message Mensaje visible para el usuario.
 * @param {string} type Tipo visual: info, error o success.
 * @returns {void}
 */
function show_status(message, type = 'info') {
    form_status.textContent = message;
    form_status.hidden = false;
    form_status.classList.toggle('is_error', type === 'error');
    form_status.classList.toggle('is_success', type === 'success');
}

/**
 * Limpia los errores visibles de campos.
 *
 * @returns {void}
 */
function clear_errors() {
    registration_form.querySelectorAll('[data-error-for]').forEach((error_node) => {
        error_node.textContent = '';
    });

    registration_form.querySelectorAll('.has_error').forEach((input_node) => {
        input_node.classList.remove('has_error');
    });
}

/**
 * Muestra errores de validacion bajo cada campo.
 *
 * @param {Object} errors Errores indexados por nombre de campo.
 * @returns {void}
 */
function show_field_errors(errors) {
    Object.entries(errors).forEach(([field_name, message]) => {
        const error_node = registration_form.querySelector(`[data-error-for="${field_name}"]`);
        const input_node = registration_form.elements[field_name];

        if (error_node) {
            error_node.textContent = message;
        }

        if (input_node) {
            input_node.classList.add('has_error');
        }
    });
}

/**
 * Convierte los campos del formulario en un objeto JSON.
 *
 * @returns {Object} Payload del formulario con metadata.
 */
function build_registration_payload() {
    const form_data = new FormData(registration_form);
    const payload = Object.fromEntries(form_data.entries());
    payload.metadata = collect_browser_metadata();

    return payload;
}

/**
 * Verifica en el servidor si un campo unico ya existe.
 *
 * @param {HTMLInputElement} input_node Campo que se desea verificar.
 * @returns {Promise<void>} Promesa de verificacion.
 */
async function check_unique_field(input_node) {
    const field_name = input_node.name;
    const field_value = input_node.value.trim();
    const error_node = registration_form.querySelector(`[data-error-for="${field_name}"]`);

    if (!unique_fields.includes(field_name) || field_value === '') {
        return;
    }

    const response = await fetch('api/check_unique.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({field_name, field_value})
    });

    if (!response.ok) {
        return;
    }

    const result = await response.json();
    if (result.exists && error_node) {
        input_node.classList.add('has_error');
        error_node.textContent = 'Este dato ya esta registrado.';
    }
}

/**
 * Guarda el email incompleto para remarketing si el formulario no fue finalizado.
 *
 * @returns {void}
 */
function save_incomplete_email() {
    if (registration_completed) {
        return;
    }

    const email = registration_form.elements.email.value.trim();
    if (!email || !email.includes('@')) {
        return;
    }

    const payload = {
        email,
        metadata: collect_browser_metadata()
    };

    const json_payload = JSON.stringify(payload);
    if (navigator.sendBeacon) {
        navigator.sendBeacon('api/incomplete_email.php', new Blob([json_payload], {type: 'application/json'}));
        return;
    }

    fetch('api/incomplete_email.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: json_payload,
        keepalive: true
    }).catch(() => {});
}

unique_fields.forEach((field_name) => {
    const input_node = registration_form.elements[field_name];
    if (!input_node) {
        return;
    }

    input_node.addEventListener('blur', () => {
        check_unique_field(input_node).catch(() => {});
        if (field_name === 'email') {
            save_incomplete_email();
        }
    });
});

registration_form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clear_errors();
    show_status('Procesando registro...');

    const submit_button = registration_form.querySelector('button[type="submit"]');
    submit_button.disabled = true;

    try {
        const response = await fetch('api/register.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(build_registration_payload())
        });
        const result = await response.json();

        if (!response.ok || !result.ok) {
            if (result.errors) {
                show_field_errors(result.errors);
            }
            show_status(result.message || 'Revisa los datos marcados antes de continuar.', 'error');
            return;
        }

        registration_completed = true;
        registration_form.reset();
        show_status(result.message || 'Registro creado correctamente.', 'success');
    } catch (error) {
        show_status('No se pudo conectar con el servidor. Intenta nuevamente.', 'error');
    } finally {
        submit_button.disabled = false;
    }
});

window.addEventListener('beforeunload', save_incomplete_email);
