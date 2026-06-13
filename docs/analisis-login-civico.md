# Analisis del circuito de login de Civico y brecha de compatibilidad

## Objetivo

Este documento resume el analisis del flujo de login de la copia local de `analisis civico.ar`, identifica las variables y tablas que participan en el acceso, y compara esos requisitos con el esquema actual del proyecto en `database/schema.sql`.

## Archivos y tablas analizados

- `analisis civico.ar/wp-login.php`
- `analisis civico.ar/wp-includes/user.php`
- `analisis civico.ar/wp-includes/pluggable.php`
- `analisis civico.ar/wp-content/plugins/buddyboss-platform/bp-members/classes/class-bp-signup.php`
- `analisis civico.ar/wp-content/plugins/buddyboss-platform/bp-members/bp-members-functions.php`
- `analisis civico.ar/BD/NTOyI6O0u_users.sql`
- `analisis civico.ar/BD/NTOyI6O0u_signups.sql`
- `src/functions.php`
- `database/schema.sql`

## Resumen ejecutivo

El acceso en Civico no depende de la tabla `NTOyI6O0u_signups` para validar la clave en forma directa. El login se resuelve principalmente contra `NTOyI6O0u_users`, usando:

- `user_login` o `user_email` como identificador.
- `user_pass` como hash de password.
- cookies de WordPress para sostener la sesion.

Sin embargo, el sitio corre BuddyBoss y agrega una capa muy importante:

- los usuarios pendientes quedan con `user_status = 2`;
- BuddyBoss intercepta `authenticate` y bloquea el acceso de esos usuarios;
- la tabla `NTOyI6O0u_signups` mantiene el registro pendiente y su estado de activacion;
- mientras el usuario no se active, aunque exista en `NTOyI6O0u_users`, no debe poder entrar.

Ademas, el proyecto actual guarda usuarios en tablas propias (`civic_users` y `civic_user_public_aliases`) y hoy no genera:

- fila en `wp_users`;
- fila en `signups`;
- metadatos y perfil compatibles con BuddyBoss;
- estado de activacion compatible con BuddyBoss.

## Circuito real de login

### 1. Formulario y variables POST de `wp-login.php`

En `analisis civico.ar/wp-login.php:1519-1556`, el formulario de login envia:

- `log`: usuario o email.
- `pwd`: password en texto plano.
- `rememberme`: recordarme.
- `redirect_to`: URL de redireccion posterior.
- `testcookie`: WordPress tambien usa la cookie de prueba en el formulario completo.

Antes de autenticar, `wp-login.php` llama a `wp_signon()` en `analisis civico.ar/wp-login.php:1322`.

### 2. `wp_signon()` toma las credenciales

En `analisis civico.ar/wp-includes/user.php:41-115`, `wp_signon()`:

- lee `$_POST['log']` y lo pasa como `user_login`;
- lee `$_POST['pwd']` y lo pasa como `user_password`;
- lee `$_POST['rememberme']`;
- ejecuta el hook `wp_authenticate`;
- agrega el filtro `authenticate` para cookies;
- llama a `wp_authenticate()`;
- si todo sale bien, emite cookies con `wp_set_auth_cookie()`.

### 3. WordPress autentica por usuario o email

En `analisis civico.ar/wp-includes/user.php:153-228`, `wp_authenticate_username_password()`:

- busca al usuario en `wp_users` por `user_login`;
- valida `user_pass` con `wp_check_password()`.

En `analisis civico.ar/wp-includes/user.php:242-299`, `wp_authenticate_email_password()`:

- si el identificador tiene formato email, busca por `user_email`;
- valida `user_pass` con `wp_check_password()`.

### 4. El hash usado en `user_pass`

En `analisis civico.ar/wp-includes/pluggable.php:2839-2867`, `wp_check_password()`:

- acepta hashes modernos con prefijo `$wp`;
- acepta hashes legacy `phpass` (`$P$`);
- acepta hashes bcrypt comunes sin prefijo mediante `password_verify()`.

Esto significa que el `password_hash()` actual del proyecto es tecnicamente verificable por WordPress, aunque no usa el prefijo moderno `$wp`. Si se insertara en `wp_users.user_pass`, WordPress deberia poder validarlo y luego rehashearlo al formato nativo en un login exitoso.

### 5. Persistencia de sesion

Si la autenticacion es correcta, `wp_signon()` ejecuta `wp_set_auth_cookie()` en `analisis civico.ar/wp-includes/user.php:115`, y `wp-login.php` luego redirige segun `redirect_to` en `analisis civico.ar/wp-login.php:1348-1426`.

## Restriccion extra de BuddyBoss

### 1. Usuarios pendientes se crean con `user_status = 2`

BuddyBoss, en `analisis civico.ar/wp-content/plugins/buddyboss-platform/bp-members/classes/class-bp-signup.php:391-399`, marca usuarios nuevos no activados asi:

- `user_status = 2`;
- elimina `capabilities` y `user_level` del usuario hasta la activacion.

### 2. BuddyBoss bloquea login de usuarios inactivos

En `analisis civico.ar/wp-content/plugins/buddyboss-platform/bp-members/bp-members-functions.php:2425-2473`, BuddyBoss agrega:

- `add_filter( 'authenticate', 'bp_core_signup_disable_inactive', 30, 3 )`

Ese filtro:

- detecta si el usuario tiene `user_status = 2`;
- busca la fila correspondiente en `signups`;
- devuelve error `bp_account_not_activated`;
- ofrece reenviar el mail de activacion.

### 3. `user_status = 2` tambien afecta visibilidad en BuddyBoss

BuddyBoss trata `user_status = 2` como usuario no activo o equivalente a eliminado en varias consultas. Por ejemplo:

- `analisis civico.ar/wp-content/plugins/buddyboss-platform/bp-members/bp-members-functions.php:1060-1062`
- `analisis civico.ar/wp-content/plugins/buddyboss-platform/bp-core/bp-core-wpabstraction.php` y otras consultas del plugin filtran `user_status = 0`

Conclusion: para que el usuario no solo pueda loguearse sino tambien existir correctamente en la comunidad, no alcanza con `wp_users`; el estado `user_status` es parte del circuito funcional.

## Papel de la tabla `NTOyI6O0u_signups`

La tabla `NTOyI6O0u_signups` no valida el password durante el login normal. Su funcion es:

- mantener el estado de activacion;
- conservar `activation_key`;
- guardar metadata serializada del alta;
- dar soporte al flujo de reenvio y activacion de BuddyBoss.

Campos relevantes detectados en `analisis civico.ar/BD/NTOyI6O0u_signups.sql`:

- `user_login`
- `user_email`
- `registered`
- `activated`
- `active`
- `activation_key`
- `meta`

El campo mas critico para la habilitacion es:

- `active = 1`: signup activado.
- `active = 0`: signup pendiente.

En los ejemplos exportados, los usuarios pendientes tambien aparecen en `NTOyI6O0u_users.user_status = 2`, lo que coincide con la logica de BuddyBoss.

## Variables y datos que realmente usa el acceso

### Minimo estricto para autenticar password

Para que WordPress pueda validar usuario y clave, necesita en `wp_users`:

- `user_login` o `user_email`
- `user_pass`
- `ID`

### Minimo real para que Civico/BuddyBoss permita operar

Ademas del punto anterior, este sitio necesita:

- `user_status = 0` para usuario activo;
- una fila consistente en `signups` si el alta pasa por flujo de activacion;
- capacidades y nivel de usuario en `wp_usermeta` luego de activar;
- perfil BuddyBoss/xProfile si el sitio consume esos campos en comunidad o grupos.

## Hallazgos en los datos exportados

### Tabla `NTOyI6O0u_users`

Campos observados:

- `ID`
- `user_login`
- `user_pass`
- `user_nicename`
- `user_email`
- `user_url`
- `user_registered`
- `user_activation_key`
- `user_status`
- `display_name`

Hallazgos:

- `user_login` es el nombre de usuario real.
- `user_email` tambien sirve para entrar.
- `display_name` parece almacenar el alias visible.
- `user_nicename` es un slug derivado para URLs/perfiles.
- usuarios pendientes en la muestra tienen `user_status = 2`.

### Tabla `NTOyI6O0u_signups`

Hallazgos sobre `meta` serializado:

- `field_1` parece corresponder al alias visible o nombre mostrado.
- `field_2` parece corresponder al apellido.
- `field_3` parece corresponder al nombre.
- `field_19` parece almacenar DNI o CUIL/CUIT.
- `password` guarda el hash del password.
- `profile_field_ids` indica que esos campos alimentan perfil BuddyBoss.

En algunos registros aparecen tambien:

- `field_23`
- `field_24`
- `field_25`

Esos campos existen en el esquema social del sitio, pero con la evidencia disponible no son necesarios para el login basico. Probablemente pertenezcan a campos adicionales de perfil BuddyBoss.

## Plugin adicional de activacion por email

Se encontro un plugin empaquetado en:

- `analisis civico.ar/wp-content/upgrade/civic-email-activation/civic-email-activation/civic-email-activation.php`

Ese codigo tambien engancha `authenticate` y usa `user_meta` propios para bloquear acceso hasta activar email:

- `_civic_email_activation_pending`
- `_civic_email_activation_token_hash`
- `_civic_email_activation_expires`
- `_civic_email_activation_activated_at`

Pero hay dos indicios de que no forma parte del flujo activo principal de esta copia:

- el plugin esta en `wp-content/upgrade`, no en `wp-content/plugins`;
- `analisis civico.ar/wp-admin/error_log` registra intentos fallidos de leer `wp-content/plugins/civic-email-activation/...`.

Por eso, el flujo que si se puede afirmar como vigente con evidencia local es el de WordPress + BuddyBoss signup activation.

## Comparacion con el proyecto actual

### Datos que el proyecto actual ya tiene

Segun `database/schema.sql` y `src/functions.php`, el sistema actual ya captura:

- `nombre`
- `apellido`
- `dni`
- `email`
- `celular_whatsapp`
- `seudonimo_publico`
- `seudonimo_secreto`
- `clave_hash`
- metadata tecnica del cliente

### Datos que faltan para compatibilizar con Civico

Para poder crear usuarios compatibles con el login del sitio, hoy faltan al menos estos datos o estructuras:

- `wp_users.user_login`
- `wp_users.user_pass`
- `wp_users.user_nicename`
- `wp_users.display_name`
- `wp_users.user_registered`
- `wp_users.user_status`
- fila correspondiente en `signups`
- `signups.activation_key`
- `signups.active`
- `signups.registered`
- `signups.activated`
- `signups.meta` serializado con campos de perfil BuddyBoss y `password`
- filas de `wp_usermeta` para rol/capacidades una vez activado

### Brecha de modelado mas importante

El proyecto actual no define un campo separado para el username de WordPress.

Hoy existen:

- `seudonimo_publico`
- `seudonimo_secreto`

Pero Civico necesita un `user_login` concreto, estable y unico. Con la evidencia disponible:

- `display_name` se parece mas a `seudonimo_publico`;
- `user_login` no parece ser necesariamente igual al alias visible;
- `user_nicename` es un slug derivado del username o del nombre visible.

Por lo tanto falta definir una regla de negocio explicita para construir:

- `user_login`
- `user_nicename`
- `display_name`

### Brecha de activacion

El proyecto actual guarda `estado` como `activo` o `bloqueado`, pero Civico/BuddyBoss espera otra semantica operativa:

- `user_status = 2` mientras espera activacion;
- `signups.active = 0` mientras espera activacion;
- `signups.active = 1`, `activated` con fecha y `user_status = 0` cuando queda habilitado.

### Brecha de perfil social

La tabla `signups.meta` muestra que BuddyBoss conserva datos de perfil serializados, incluyendo `field_1`, `field_2`, `field_3`, `field_19` y en algunos casos otros campos.

El proyecto actual no genera:

- `bp_xprofile_data`
- `bp_xprofile_fields`
- ni el `meta` serializado equivalente de `signups`

Esto no necesariamente bloquea el login tecnico si se crea un usuario ya activo por otro mecanismo, pero si deja incompleta la compatibilidad con el circuito de alta del sitio.

## Mapeo sugerido entre el proyecto actual y Civico

Mapeo posible con la informacion disponible:

- `email` -> `wp_users.user_email` y `signups.user_email`
- `clave_hash` -> `wp_users.user_pass` y `signups.meta.password`
- `seudonimo_publico` -> `wp_users.display_name` y probablemente `signups.meta.field_1`
- `apellido` -> probablemente `signups.meta.field_2`
- `nombre` -> probablemente `signups.meta.field_3`
- `dni` -> probablemente `signups.meta.field_19`

Mapeo aun no resuelto:

- `user_login`
- `user_nicename`
- campos BuddyBoss `field_23`, `field_24`, `field_25`
- politica exacta de rol/capacidades iniciales

## Conclusion

El login de Civico usa el mecanismo estandar de WordPress sobre `wp_users`, pero la habilitacion real del usuario depende del circuito de activacion de BuddyBoss:

- `wp-login.php` recibe `log` y `pwd`;
- WordPress valida contra `user_login` o `user_email` y `user_pass`;
- BuddyBoss bloquea el acceso si `user_status = 2`;
- `signups.active` y `activation_key` sostienen la logica de activacion pendiente.

El proyecto actual todavia no produce los artefactos necesarios para que un usuario registrado externamente sea compatible con ese sitio. La brecha principal no es solo la password, sino la generacion coordinada de:

- `wp_users`
- `signups`
- `user_status`
- metadata de activacion
- capacidades/usermeta
- y posiblemente datos de perfil BuddyBoss.

## Recomendacion tecnica

La forma mas segura de compatibilizar el sistema actual con Civico no es insertar solo en `civic_users`, sino agregar una capa de provisionamiento que:

- cree o sincronice el usuario en las tablas WordPress/BuddyBoss;
- defina una estrategia clara para `user_login`;
- cree el registro pendiente en `signups`;
- marque `user_status = 2` hasta activacion;
- al activar, pase a `user_status = 0` y asigne rol/capacidades.

Si se decide avanzar, el siguiente paso recomendado es documentar el contrato de sincronizacion exacto entre:

- `civic_users`
- `NTOyI6O0u_users`
- `NTOyI6O0u_signups`
- `wp_usermeta`
- y, si aplica, `bp_xprofile_data`
