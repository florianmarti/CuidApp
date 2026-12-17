# Fase 0: seguridad y bugs

Esta fase no agrega funciones nuevas: cierra huecos para poder cobrar (Fase 1)
sin exponer datos de vecinos y vigiladores.

## Qué cambió y por qué

| Problema | Riesgo | Arreglo |
|---|---|---|
| Aceptar, rechazar o marcar turno en contratos ajenos cambiando el número en la URL (IDOR) | Cualquiera con cuenta podía quedarse con contratos | `ContratoPolicy` + `Gate::authorize` en `ZonaController` |
| Documentos (INE, antecedentes, selfie) en `storage/app/public` | Cualquiera con la URL los veía sin iniciar sesión | Disco privado + ruta `/documents/{id}` con `DocumentPolicy` |
| Token de confirmación, documentos y nombres en el log | Quien lee el log puede confirmar cuentas o ver datos | Se quitaron esos logs; el token se guarda como hash sha256 |
| Error técnico mostrado al registrarse | Revela detalles internos | Mensaje general, detalle solo en el log |
| `role`, `is_suspended`, etc. en `$fillable` | Un formulario mal hecho podía dar permisos | Se asignan solo con `forceFill()` a propósito |
| Dashboard buscaba avisos por `notifiable_id` (nunca se guardaba) | El dashboard siempre salía vacío | Se busca por `user_id` |
| Botones "marcar todo / borrar todo" sin método | Error 500 | Métodos agregados |
| `contracts:complete-expired` marcaba "rechazado" | Contratos cumplidos parecían rechazados | Ahora "finalizado"; avisa a todos los admins y al vecino |
| Rechazar una oferta borraba el contrato | Se perdía el historial | El mismo contrato vuelve a "pendiente" y suma un rechazo al vigilador |
| El admin podía ofrecer contratos a cualquier usuario | Ofertas a vecinos o vigiladores sin verificar | Solo vigiladores activos con al menos un documento aprobado |
| Teléfonos en formatos mezclados y WhatsApp con +54 | Mensajes al país equivocado, duplicados | Todo en `+52XXXXXXXXXX` |
| Migraciones con `INFORMATION_SCHEMA` | Los tests no corrían en SQLite | Se saltan fuera de MySQL (su efecto neto era cero) |
| Ruta `/test` pública | Superficie innecesaria | Eliminada |
| Dependencias de 2025 (Laravel 12.0.1) con 131 avisos de seguridad conocidos | Fallas públicas sin parchar en Laravel, Symfony y Guzzle | `composer update` dentro de las mismas versiones mayores (Laravel 12.77); `composer audit` queda en cero |
| Sin aviso de emergencias | Un vecino podría creer que CuidApp reemplaza al 911 | Aviso visible en el dashboard y al pedir vigilador |

## Cómo desplegar esta fase

Respaldo primero. Cada comando dice dónde se corre.

1. **SERVIDOR** — respaldo de la base:
   ```bash
   mysqldump -u USUARIO -p NOMBRE_BD > ~/respaldo-antes-fase-0.sql
   ```
2. **SERVIDOR** — traer el código ya fusionado:
   ```bash
   cd /ruta/a/cuidapp && git pull origin main
   ```
3. **SERVIDOR** — dependencias y migración (normaliza teléfonos a +52):
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   ```
4. **SERVIDOR** — mover los documentos viejos al disco privado. Primero en modo prueba:
   ```bash
   php artisan documents:move-to-private --dry-run
   php artisan documents:move-to-private
   ```
5. **SERVIDOR** — en el `.env` del servidor, agrega el correo de contacto:
   ```
   CUIDAPP_CONTACT_EMAIL=tu-correo@dominio.com
   ```
   y limpia la caché de configuración:
   ```bash
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
6. **SERVIDOR** — revisa que el cron de Laravel esté activo (`crontab -l` debe tener `php artisan schedule:run`).

## Cómo correr los tests

**LOCAL**
```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan test
```
Los tests usan SQLite en memoria; no tocan tu base de datos.
