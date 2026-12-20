# Correo real (SMTP de Hostinger)

CuidApp manda correos de confirmación de cuenta y de recuperación de contraseña.
En producción salen desde `noreply@mostrodev.com` (buzón gratuito de Hostinger).

La contraseña del buzón **solo la escribe Florian** en el servidor. Nunca va en el
repositorio, en un PR ni en un chat.

## Configurarlo (una vez)

SERVIDOR (SSH de Hostinger, dentro de la carpeta de la app):

```bash
cd ~/apps/cuidapp
read -rsp "Contraseña del buzón noreply: " C; echo
printf '%s\n' "$C" | /opt/alt/php83/usr/bin/php artisan cuidapp:configurar-correo noreply@mostrodev.com --clave-stdin --probar=TU_CORREO@gmail.com
unset C
/opt/alt/php83/usr/bin/php artisan optimize
```

- `read -s` no muestra lo que escribes.
- El comando guarda en `.env`: `MAIL_MAILER=smtp`, `smtp.hostinger.com`, puerto 465
  con SSL, usuario, contraseña y remitente "CuidApp".
- `--probar` manda un correo de prueba a la dirección que pongas. Si llega (revisa
  spam), quedó listo.

## Cambiar la contraseña después

SERVIDOR: repite los mismos comandos con la contraseña nueva.

## Qué pasa si el correo falla

La cuenta se crea igual y el error queda en `storage/logs/laravel.log`. La persona
puede pedir otro enlace en `/confirmacion/reenviar`.

## Revisar el dominio de los correos

Al registrarse, CuidApp revisa que el dominio del correo exista (que tenga registros
de correo o de sitio). Así se frenan errores como `@gmial.com`. No garantiza que el
buzón exista: eso lo confirma el enlace que llega al correo.

Para apagar esta revisión (por ejemplo, sin internet en LOCAL):

LOCAL: en `.env` pon `CUIDAPP_VERIFICAR_DOMINIO_CORREO=false`.
