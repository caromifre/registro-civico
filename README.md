# Proyecto Civico

Este proyecto contiene la instalacion WordPress del sitio ubicada en [analisis ciudadanos/public_html](</D:/smt3/Documents/Proyecto civico/analisis ciudadanos/public_html>) y documenta las personalizaciones locales del registro publico.

## Registro publico de usuarios

Se agrego el plugin [ciudadanos-registro-publico.php](/D:/smt3/Documents/Proyecto civico/ciudadanos-registro-publico/ciudadanos-registro-publico.php) para crear un alta publica con activacion por correo.

### Que hace

- Expone el shortcode `[ciudadanos_registro_publico]`.
- Crea automaticamente la pagina publica `registro-ciudadano` al activar el plugin.
- Registra usuarios con rol fijo `subscriber`.
- Guarda `dni`, lenguaje, IP y user agent en `usermeta`.
- Bloquea el login hasta que el usuario active su cuenta por correo.
- Crea o actualiza el perfil base en `wpForo` dentro de `Bm1uRI_wpforo_profiles`.
- Asigna el grupo por defecto de `wpForo`, que hoy es `Registered` (`groupid = 3`).
- Marca `is_email_confirmed = 1` en `wpForo` cuando el usuario activa su cuenta.
- Registra auditoria en la tabla `Bm1uRI_ciudadanos_audit_log`.
- Guarda errores tecnicos en `wp-content/uploads/ciudadanos-logs/registro-errores.json`.

### Campos del formulario

- `alias publico (username)` obligatorio.
- `email` obligatorio.
- `dni` obligatorio y unico.
- `nombres`.
- `apellido`.
- `lenguaje` con `es_ES` por defecto.
- `rol` fijo `subscriber`.
- `clave` con minimo 8 caracteres, 1 mayuscula, 1 numero y 1 simbolo.

### Como activarlo

1. Copiar la carpeta [ciudadanos-registro-publico](/D:/smt3/Documents/Proyecto civico/ciudadanos-registro-publico) dentro de `wp-content/plugins/` del sitio.
2. Ingresar a `WordPress > Plugins`.
3. Activar `Ciudadanos Registro Publico`.
4. Verificar que exista la pagina `https://misitio.x/registro-ciudadano/`.
5. Probar el flujo completo de alta y el correo de activacion.

### Archivos principales

- [Plugin principal](/D:/smt3/Documents/Proyecto civico/ciudadanos-registro-publico/ciudadanos-registro-publico.php)
- [Estilos del formulario](/D:/smt3/Documents/Proyecto civico/ciudadanos-registro-publico/assets/css/ciudadanos-registro-publico.css)
- [Script del formulario](/D:/smt3/Documents/Proyecto civico/ciudadanos-registro-publico/assets/js/ciudadanos-registro-publico.js)

### Tablas utiles para seguir revisando la base

Si necesitas validar mas integracion con WordPress y `wpForo`, las tablas mas utiles para exportar despues son:

- `Bm1uRI_usermeta`
- `Bm1uRI_options`
- `Bm1uRI_wpforo_usergroups`
- `Bm1uRI_wpforo_profiles`
