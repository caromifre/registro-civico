# Proyecto civico - Sistema de registro

Sistema web en HTML, CSS, JavaScript, PHP 8.4 y MySQL para registrar usuarios con validacion de datos unicos, clave de acceso, recoleccion de metadata tecnica y provision minima de acceso en un sitio WordPress + BuddyBoss separado.

## Funcionalidades

- Formulario publico con nombre, apellido, DNI, email, celular de WhatsApp, seudonimo publico inicial, seudonimo secreto visible y clave de acceso.
- Validacion server-side de campos requeridos, email, DNI, celular, seudonimos y clave.
- Control de duplicados para email, DNI, seudonimo publico, seudonimo secreto y celular.
- Clave con minimo 8 caracteres, al menos 1 mayuscula, 1 numero y 1 simbolo.
- Captura de metadata: fecha de registro, dispositivo, navegador, version, sistema operativo, resolucion de pantalla, idioma, zona horaria, user agent e IP hasheada.
- Guardado de emails incompletos para posible remarketing cuando el usuario informa email pero no finaliza el registro.
- Estructura preparada para multiples seudonimos publicos por usuario mediante una tabla de alias.
- Tablas base para una futura API de login federado similar a "login con Google".
- Provision automatica del acceso minimo en Civico al momento del registro: `wp_users`, `wp_usermeta` y `bp_xprofile_data`.
- Vinculacion persistente entre `civic_users.id` y el `ID` creado en Civico para futuras sincronizaciones y activacion por email.

## Estructura

- `public/index.php`: formulario publico.
- `public/api/register.php`: endpoint que crea registros completos.
- `public/api/check_unique.php`: endpoint para validar duplicados en vivo.
- `public/api/incomplete_email.php`: endpoint para guardar emails incompletos.
- `src/functions.php`: funciones compartidas de validacion, metadata y persistencia.
- `config/database.php`: configuracion de conexion MySQL.
- `database/schema.sql`: creacion de base de datos y tablas.
- `database/migration_add_password_and_public_aliases.sql`: migracion para una base ya existente.
- `database/migration_add_civico_sync_columns.sql`: migracion para agregar campos de activacion y vinculacion con Civico.
- `docs/analisis-login-civico.md`: analisis del circuito de login de Civico/BuddyBoss y brecha de compatibilidad con este proyecto.
- `public/assets/css/register.css`: estilos del formulario.
- `public/assets/js/register.js`: logica frontend del formulario.

## Instalacion

1. Crear la base de datos ejecutando `database/schema.sql` desde phpMyAdmin, MySQL CLI o el panel del hosting.
2. Si ya existia una base anterior con un solo seudonimo publico, aplicar `database/migration_add_password_and_public_aliases.sql`.
3. Editar `config/database.php` con:
   `registro`: base local del sistema de registro.
   `civico`: base WordPress/BuddyBoss donde se debe provisionar el acceso minimo.
4. En `config/database.php`, completar `civico.xprofile_public_alias_field_id` con el `field_id` real del alias publico en `bp_xprofile_data`.
5. Si la base ya existia, aplicar tambien `database/migration_add_civico_sync_columns.sql`.
6. Subir las carpetas del proyecto al servidor.
7. Abrir `public/index.php` desde el dominio o integrarlo como ruta dentro del servidor WordPress.

## Notas para WordPress

El sistema esta hecho como modulo PHP independiente. Puede convivir en un servidor WordPress si se sube a una carpeta propia, por ejemplo `/registro-civico/public/`.

Si se desea integrarlo como plugin o shortcode de WordPress, la logica actual ya separa vista, endpoints y funciones para facilitar ese paso.

La sincronizacion actual comparte con Civico solo los datos minimos necesarios para operar:

- email
- hash de clave
- alias publico inicial
- fecha de alta
- metadatos minimos de rol y perfil para WordPress/BuddyBoss

El resto de los datos sensibles permanece en la base local de `civico.registro`.

## Futuro login/API

El esquema incluye:

- `api_subject` en `civic_users`, pensado como identificador publico estable para integraciones.
- `civic_user_public_aliases`, pensada para que cada usuario pueda tener multiples alias publicos unicos.
- `civic_api_clients`, preparada para aplicaciones externas autorizadas.
- `civic_api_login_events`, preparada para auditoria de intentos de login.

La emision de tokens, autorizacion OAuth-like, scopes y endpoints de login quedan pendientes por decision de arquitectura.

## Documentacion adicional

- `docs/analisis-login-civico.md`: describe como autentica `wp-login.php` en el sitio Civico, que campos usa WordPress/BuddyBoss para habilitar acceso, y que datos faltaban en el esquema original para sincronizar usuarios compatibles.
