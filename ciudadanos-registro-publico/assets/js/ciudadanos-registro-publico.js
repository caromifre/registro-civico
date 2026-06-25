/**
 * Descripcion general: agrega mensajes de depuracion y validaciones de apoyo
 * para el formulario publico de registro.
 */

(function () {
	"use strict";

	/**
	 * Descripcion general: valida la clave antes de enviar el formulario.
	 *
	 * Parametros:
	 * - Event submit_event: evento submit del formulario HTML.
	 *
	 * Devuelve:
	 * - void.
	 */
	function validate_public_registration_form(submit_event) {
		var registration_form = submit_event.currentTarget;
		var password_input = registration_form.querySelector('input[name="user_pass"]');
		var password_pattern = /^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/;

		console.log("[Registro] Intentando enviar formulario publico de alta.");

		if (!password_input || !password_pattern.test(password_input.value)) {
			submit_event.preventDefault();
			console.log("[Registro] La clave no cumple la politica requerida.");
			window.alert("La clave debe tener al menos 8 caracteres, una mayuscula, un numero y un simbolo.");
			return;
		}

		console.log("[Registro] Validacion frontend completada.");
	}

	document.addEventListener("DOMContentLoaded", function () {
		var registration_form = document.querySelector(".ciudadanos-registro-form");

		if (!registration_form) {
			console.log("[Registro] No se encontro el formulario publico en esta pagina.");
			return;
		}

		console.log("[Registro] Formulario publico listo para usar.");
		registration_form.addEventListener("submit", validate_public_registration_form);
	});
})();
