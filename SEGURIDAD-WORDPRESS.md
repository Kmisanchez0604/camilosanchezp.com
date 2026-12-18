# Seguridad recomendada para camilosanchezp.com

## 1. Plugin propio: Swateck Security Guard

Instalar `swateck-security-guard.zip` desde WordPress. Version recomendada: `1.1.0`.

1. Ir a `Plugins > Anadir nuevo > Subir plugin`.
2. Subir `swateck-security-guard.zip`.
3. Activar el plugin.
4. Ir a `Ajustes > Swateck Security`.
5. Configurar el correo receptor, intentos por IP y, si aplica, las claves de Cloudflare Turnstile.

El plugin protege:

- Formulario del portafolio con endpoint REST validado.
- Captcha matematico inmediato y Turnstile opcional.
- Validacion server-side del CAPTCHA.
- Honeypot anti-bots.
- Rate limiting por IP para formulario.
- Sanitizacion de nombre, empresa, correo y mensaje.
- Rechazo de patrones comunes de XSS, SQL injection, path traversal y PHP injection.
- Captcha y limite de intentos en `wp-login.php`.
- Bloqueo de enumeracion de usuarios por REST.
- Desactivacion de XML-RPC y pingbacks.
- Bloqueo publico de oEmbed, feeds RSS y archivos de autor.
- Cierre global de comentarios y pings para evitar formularios heredados sin CSRF.
- Limpieza/redireccion de parametros sensibles en URL (`name`, `email`, `message`, `company`, `replytocom`, etc.).
- Rechazo temprano de patrones comunes de XSS, SQL injection, path traversal y PHP injection en peticiones GET.
- Limpieza de referencias publicas a Google Fonts (`link` y `@import`) para evitar la alerta de SRI sobre recursos externos dinamicos.
- Cabeceras: `Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Resource-Policy`, `X-Permitted-Cross-Domain-Policies` y HSTS en HTTPS.
- Redireccion 301 de HTTP a HTTPS para evitar que el navegador muestre el sitio como no seguro.
- Intento automatico de escribir reglas `.htaccess` para aplicar HTTPS, cabeceras y bloqueo de `xmlrpc.php` tambien sobre recursos estaticos cuando el hosting lo permita.

Despues de actualizar el plugin, entrar una vez a `Ajustes > Swateck Security` para que WordPress intente instalar las reglas del servidor si la actualizacion no dispara el hook de activacion.

## 2. Wordfence

Instalar `Wordfence Security - Firewall, Malware Scan, and Login Security`.

Configurar:

- Firewall en modo optimizado.
- Escaneo programado.
- Alertas al correo administrativo.
- 2FA para el usuario administrador.
- Limite de intentos de login.
- Bloqueo de XML-RPC si no se usa.
- Live Traffic solo temporalmente si necesitas diagnosticar ataques, porque puede aumentar carga.

## 3. Cloudflare Turnstile

Si el dominio esta en Cloudflare:

1. Crear un widget Turnstile para `camilosanchezp.com`.
2. Copiar `site key` y `secret key`.
3. Pegarlas en `Ajustes > Swateck Security`.

El secreto nunca debe ir al frontend. El plugin lo valida desde WordPress contra `siteverify`.

## 4. Reglas WAF / Hosting

En Cloudflare o en el firewall del hosting:

- Proteger `/wp-login.php` con challenge o rate limit.
- Proteger `/wp-admin/*` con challenge o restriccion por pais/IP cuando sea posible.
- Bloquear o desafiar `/xmlrpc.php`.
- Rate limit para `/wp-json/swateck/v1/contact`.
- Activar proteccion DDoS/Bot Fight Mode si esta disponible.
- Forzar HTTPS desde el panel del hosting o CDN. El plugin tiene fallback, pero el hosting debe ser la fuente principal.
- Eliminar `X-Powered-By` desde PHP/Apache/Nginx si el header sigue apareciendo despues de activar la version `1.1.0`.
- Aplicar HSTS y `X-Content-Type-Options: nosniff` de forma global para CSS, JS, imagenes y fuentes.

## 5. Mantenimiento minimo

- Mantener WordPress, tema y plugins actualizados.
- Usar contrasenas unicas y 2FA.
- Evitar usuarios administradores innecesarios.
- Revisar backups automaticos del hosting.
- No instalar plugins abandonados o sin actualizaciones recientes.
