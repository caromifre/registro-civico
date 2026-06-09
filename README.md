# Proyecto civico - Sistema de registro

Sistema web en HTML, CSS, JavaScript, PHP 8.4 y MySQL para registrar usuarios con validacion de datos unicos y recoleccion de metadata tecnica.

## Funcionalidades

- Formulario publico con nombre, apellido, DNI, email, celular de WhatsApp, seudonimo publico y seudonimo secreto.
- Validacion server-side de campos requeridos, email, DNI, celular y seudonimos.
- Control de duplicados para email, DNI, seudonimo publico, seudonimo secreto y celular.
- Captura de metadata: fecha de registro, dispositivo, navegador, version, sistema operativo, resolucion de pantalla, idioma, zona horaria, user agent e IP hasheada.
- Guardado de emails incompletos para posible remarketing cuando el usuario informa email pero no finaliza el registro.
- Tablas base para una futura API de login federado similar a "login con Google".

## Estructura

- `public/index.php`: formulario publico.
- `public/api/register.php`: endpoint que crea registros completos.
- `public/api/check_unique.php`: endpoint para validar duplicados en vivo.
- `public/api/incomplete_email.php`: endpoint para guardar emails incompletos.
- `src/functions.php`: funciones compartidas de validacion, metadata y persistencia.
- `config/database.php`: configuracion de conexion MySQL.
- `database/schema.sql`: creacion de base de datos y tablas.
- `public/assets/css/register.css`: estilos del formulario.
- `public/assets/js/register.js`: logica frontend del formulario.

## Instalacion

1. Crear la base de datos ejecutando `database/schema.sql` desde phpMyAdmin, MySQL CLI o el panel del hosting.
2. Editar `config/database.php` con host, nombre de base, usuario y password de MySQL.
3. Subir las carpetas del proyecto al servidor.
4. Abrir `public/index.php` desde el dominio o integrarlo como ruta dentro del servidor WordPress.

## Notas para WordPress

El sistema esta hecho como modulo PHP independiente. Puede convivir en un servidor WordPress si se sube a una carpeta propia, por ejemplo `/registro-civico/public/`.

Si se desea integrarlo como plugin o shortcode de WordPress, la logica actual ya separa vista, endpoints y funciones para facilitar ese paso.

## Futuro login/API

El esquema incluye:

- `api_subject` en `civic_users`, pensado como identificador publico estable para integraciones.
- `civic_api_clients`, preparada para aplicaciones externas autorizadas.
- `civic_api_login_events`, preparada para auditoria de intentos de login.

La emision de tokens, autorizacion OAuth-like, scopes y endpoints de login quedan pendientes por decision de arquitectura.
