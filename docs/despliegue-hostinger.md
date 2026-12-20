# Despliegue en Hostinger (hosting compartido)

Esta guía pone CuidApp en línea en `https://cuidapp.mostrodev.com`, en el mismo
hosting compartido de Hostinger donde ya corre Turnine, con datos de
demostración para enseñárselo a una empresa de seguridad. No necesita la Fase 1
(cobros).

Cada comando dice dónde se corre:

- **LOCAL**: tu laptop Linux, dentro de la carpeta del repo.
- **SERVIDOR**: la terminal SSH del hosting.
- **hPANEL** y **CLOUDFLARE**: pantallas del navegador, sin comandos.

## Qué ofrece el hosting y qué pide CuidApp

Revisado el 20 dic 2026 en la cuenta `u641816309`:

| CuidApp necesita | El hosting tiene | Estado |
|---|---|---|
| PHP 8.2 o más | PHP 8.3.38 en `mostrodev.com` y `turnine.mostrodev.com` | ✅ |
| `gd` con FreeType y `exif` (estampar fotos) | `gd` habilitado, `exif` integrado, también `imagick` | ✅ (se comprueba en el paso 9) |
| `mbstring`, `dom`, `fileinfo`, `zip`, `intl`, `bcmath`, `pdo_mysql` | Todos habilitados | ✅ |
| Fotos de hasta 8 MB | `upload_max_filesize` y `post_max_size` en 2048M | ✅ |
| MySQL | Bases MySQL (cada una hasta 3 GB) | ✅ falta crear la de CuidApp |
| SSH | Activo, puerto 65002 | ✅ |
| Cron para el scheduler | Cron por minuto disponible (MenuVisu y Rosario Delicias ya lo usan) | ✅ falta crear el de CuidApp |
| HTTPS (sin él el celular no da GPS ni cámara) | SSL gratis de Hostinger + Cloudflare | ✅ falta emitirlo para el subdominio |
| Node para compilar CSS y JS | Node no está disponible por SSH en hosting compartido | ➡️ se compila en LOCAL y se sube |
| `php artisan storage:link` | La función `symlink()` de PHP está deshabilitada | ➡️ no hace falta: todas las fotos van al disco privado |
| Cola de trabajos | No hay proceso permanente | ➡️ `QUEUE_CONNECTION=sync`; CuidApp no encola nada hoy |

**Por qué el código va fuera de `public_html`.** Si todo el proyecto quedara
dentro de `public_html`, el `.env` (con la contraseña de la base) y las fotos
privadas podrían quedar al alcance de una URL. Por eso el código vive en
`~/apps/cuidapp` (igual que `excel-a-sistema`) y el subdominio solo apunta a su
carpeta `public/`.

## Datos que vas a usar

| Dato | Valor |
|---|---|
| Subdominio | `cuidapp.mostrodev.com` |
| Carpeta del subdominio | `/home/u641816309/domains/mostrodev.com/public_html/cuidapp` |
| Código | `/home/u641816309/apps/cuidapp` |
| PHP para cron | `/opt/alt/php83/usr/bin/php` |
| SSH | `ssh -p 65002 u641816309@82.112.247.234` |
| Base de datos | `u641816309_cuidapp` (usuario `u641816309_cuidapp`) |

## Paso a paso

### 1. hPANEL — crear el subdominio

1. *Sitios web* → `mostrodev.com` → *Dominios* → *Subdominios*.
2. Nombre: `cuidapp`. Deja la carpeta que propone (`public_html/cuidapp`).
3. Revisa en *Avanzado* → *Configuración de PHP* que `cuidapp.mostrodev.com`
   use **PHP 8.3**.

### 2. CLOUDFLARE — registro DNS

1. `mostrodev.com` → *DNS* → *Registros*.
2. Abre el registro de `turnine` y copia su valor (la IP del hosting).
3. *Agregar registro*: tipo `A`, nombre `cuidapp`, el mismo valor que Turnine,
   **proxy apagado (nube gris)** por ahora.

La nube gris deja que Hostinger compruebe el dominio y emita el certificado en
el paso 3. Con la nube naranja esa comprobación a veces falla.

### 3. hPANEL y CLOUDFLARE — HTTPS

1. **hPANEL** → *Seguridad* → *SSL* → instala el SSL gratis para
   `cuidapp.mostrodev.com`. Espera a que diga *Activo* (unos minutos).
2. **CLOUDFLARE** → vuelve al registro `cuidapp` y enciende el proxy (nube
   naranja).
3. **CLOUDFLARE** → *SSL/TLS* → *Información general*: el modo debe ser
   **Completo (estricto)**.

Por qué estricto: con el modo *Flexible*, Cloudflare habla con el hosting sin
cifrar, Laravel cree que la visita es HTTP y fallan los enlaces firmados del
reporte (y a veces aparece un ciclo de redirecciones).

**LOCAL** — comprueba:
```bash
curl -sI https://cuidapp.mostrodev.com | head -3
```
Debe responder sin error de certificado (todavía mostrará la página vacía de
Hostinger).

### 4. hPANEL — base de datos

*Bases de datos* → *Administración* → crear:

- Base: `cuidapp` (Hostinger le pone el prefijo: `u641816309_cuidapp`)
- Usuario: `cuidapp` (queda `u641816309_cuidapp`)
- Contraseña: una larga generada al azar. Guárdala en tu gestor de
  contraseñas; va solo en el `.env` del servidor, nunca en el repo.

### 5. LOCAL — compilar CSS y JS

```bash
cd ~/ruta/a/CuidApp
git checkout master && git pull origin master
npm ci
npm run build
```
Esto crea `public/build/` (unos 340 KB). Esa carpeta no se sube a git; la
subes al servidor en el paso 7.

### 6. SERVIDOR — traer el código e instalar dependencias

```bash
ssh -p 65002 u641816309@82.112.247.234
php -v          # debe decir 8.3; si no, mira "Si algo falla"
mkdir -p ~/apps
git clone https://github.com/florianmarti/CuidApp.git ~/apps/cuidapp
cd ~/apps/cuidapp
composer install --no-dev --optimize-autoloader
```
`--no-dev` deja fuera las herramientas de desarrollo (tests, Faker). El
seeder de demostración no las necesita.

### 7. LOCAL — subir los recursos compilados

```bash
cd ~/ruta/a/CuidApp
scp -P 65002 -r public/build u641816309@82.112.247.234:apps/cuidapp/public/
```

### 8. SERVIDOR — el `.env`

```bash
cd ~/apps/cuidapp
cp .env.example .env
chmod 600 .env
nano .env
```
Cambia o agrega estas líneas (deja las demás como vienen):
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://cuidapp.mostrodev.com
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u641816309_cuidapp
DB_USERNAME=u641816309_cuidapp
DB_PASSWORD=la-contraseña-del-paso-4

SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=sync
MAIL_MAILER=log

CUIDAPP_CONTACT_EMAIL=tu-correo-de-contacto
CUIDAPP_EMPRESA_NOMBRE="Nombre de la empresa de seguridad"
```
Quita el `#` de las líneas `DB_` que vienen comentadas. Para la demo puedes
poner en `CUIDAPP_EMPRESA_NOMBRE` el nombre de la empresa a la que se lo vas a
enseñar: sale en el encabezado del reporte y del PDF.

Luego genera la llave de la app:
```bash
php artisan key:generate --force
```

`APP_DEBUG=false` es obligatorio: con `true`, cualquier error muestra en
pantalla rutas del servidor y datos del `.env`.

### 9. SERVIDOR — revisar PHP y migrar

```bash
cd ~/apps/cuidapp
php -r 'var_dump(gd_info()["FreeType Support"] ?? false, extension_loaded("exif"));'
php artisan migrate --force
```
La primera línea debe imprimir dos `bool(true)` (sin eso no se pueden estampar
las fotos). `--force` hace falta porque Laravel pide confirmación para migrar
en producción.

### 10. SERVIDOR — apuntar el subdominio a `public/`

```bash
cd ~/domains/mostrodev.com/public_html
ls -la cuidapp                 # debe tener solo el archivo de bienvenida de Hostinger
mv cuidapp ~/cuidapp-carpeta-original
ln -s ~/apps/cuidapp/public cuidapp
ls -la cuidapp                 # debe mostrar: cuidapp -> /home/u641816309/apps/cuidapp/public
```
`ln -s` en la terminal sí funciona (lo deshabilitado es la función de PHP).

**LOCAL** — comprueba:
```bash
curl -s -o /dev/null -w "%{http_code}\n" https://cuidapp.mostrodev.com/up
```
Debe imprimir `200`. Si ves la página vacía de Hostinger, espera un minuto
(caché) o revisa el paso 10.

### 11. SERVIDOR — caché de producción

```bash
cd ~/apps/cuidapp
php artisan optimize
```
Guarda en caché la configuración, las rutas y las vistas. Después de cada
cambio en el `.env` vuelve a correrlo.

### 12. hPANEL — cron del scheduler

*Avanzado* → *Trabajos Cron* → *Personalizado*, cada minuto (`* * * * *`):
```
/opt/alt/php83/usr/bin/php /home/u641816309/apps/cuidapp/artisan schedule:run >> /dev/null 2>&1
```
Hoy solo corre `contracts:complete-expired` una vez al día (cierra los
contratos vencidos). Se usa la ruta completa de PHP 8.3 porque el cron no
siempre usa la misma versión que la terminal.

### 12b. SERVIDOR — tu cuenta de administrador

```bash
cd ~/apps/cuidapp
php artisan cuidapp:crear-admin tu@correo.com --nombre="Tu nombre"
```
Pide la contraseña dos veces sin mostrarla (mínimo 12 caracteres). Si el
correo ya tiene cuenta, pregunta antes de convertirla en admin o de cambiarle
la contraseña.

En el SSH de Hostinger PHP no puede ocultar lo que escribes (no tiene `stty`).
Ahí el comando no te pide la contraseña y te muestra esta línea para pegar,
donde bash la oculta con `read -s` y no queda en el historial:
```bash
read -rsp "Contraseña: " C1; echo; read -rsp "Otra vez: " C2; echo; [ "$C1" = "$C2" ] && printf '%s\n' "$C1" | php artisan cuidapp:crear-admin tu@correo.com --clave-stdin --si || echo "No coinciden"; unset C1 C2
```
La misma línea sirve para cambiar la contraseña de un admin que ya existe. El admin ve
todo: verificar documentos, contratos, vigiladores, puntos de control y
reportes.

### 13. SERVIDOR — datos de demostración

```bash
cd ~/apps/cuidapp
php artisan db:seed --class=DemoRondinesSeeder --force
```
Crea el *Predio de demostración* (4 puntos, unas 450 revisiones en las 8
noches anteriores al día en que lo corres, con huecos y 2 incidentes) y dos
cuentas con correo `@cuidapp.test`: **Admin Demo**
y **Juan Pérez** (guardia). Las contraseñas se imprimen una sola vez: guárdalas
en tu gestor de contraseñas en ese momento. Ocupa unos 30 MB de fotos de
ejemplo en `storage/app/private`.

Si lo corres dos veces, la segunda no crea nada.

Las fechas de los rondines de ejemplo se calculan desde el día en que corres
el seeder. Córrelo uno o dos días antes de la demo, para que el reporte de la
semana se vea lleno.

## Cómo probarlo antes de enseñarlo

Los puntos del predio de demostración están en un terreno de ejemplo de la
CDMX, así que para hacer un rondín de verdad necesitas un punto donde estés tú.

1. **En la laptop** — entra con *Admin Demo* → *Puntos de control* →
   *Predio de demostración* → agrega un punto donde vas a estar parado, con
   radio de 30 m.
2. **En el celular** — abre `https://cuidapp.mostrodev.com` en una ventana de
   incógnito y entra con la cuenta del guardia (Juan Pérez).
3. Abre *Mi turno*. El navegador pide permiso de ubicación y de cámara:
   acepta los dos. Cuando estés dentro del círculo, el botón del punto se
   activa. Toma la foto.
4. **En la laptop** — *Reportes* → *Predio de demostración* → semana actual.
   Debe aparecer tu rondín con la foto estampada. Descarga el PDF.
5. Crea el enlace para WhatsApp y ábrelo en el celular **sin sesión** (otra
   ventana de incógnito): así lo verá el dueño del predio.
6. Opcional: desde *Mi turno* reporta un incidente de prueba y revisa que
   aparezca en el reporte y en las notificaciones del admin.

Si todo eso funciona, la demo está lista. Para la presentación, lo que más
luce es: el reporte del predio de demostración (cumplimiento por punto, huecos
e incidentes con foto y mapa), el PDF con el nombre de su empresa y un rondín en vivo desde tu
celular.

## Cómo actualizar después

Cada vez que fusiones un PR:

1. **LOCAL**
   ```bash
   git checkout master && git pull origin master
   npm ci && npm run build
   scp -P 65002 -r public/build u641816309@82.112.247.234:apps/cuidapp/public/
   ```
2. **SERVIDOR**
   ```bash
   cd ~/apps/cuidapp
   php artisan down
   git pull origin master
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize
   php artisan up
   ```

## Límites conocidos de la demo

- **El correo no sale** (`MAIL_MAILER=log`): el registro de cuentas nuevas,
  la confirmación de correo y "olvidé mi contraseña" no mandan nada. Para la
  demo se usan las cuentas del seeder. Antes de tener usuarios reales hay que
  configurar un buzón de Hostinger por SMTP.
- **La app tiene que estar abierta** mientras el guardia registra: un navegador
  no sigue la ubicación en segundo plano.
- **GPS urbano**: falla entre 5 y 30 m. Usa radios de al menos 20 m.
- **Mapas de OpenStreetMap**: sirven para demo y uso pequeño; con muchos
  usuarios conviene un proveedor de mapas (MapTiler tiene plan gratis).
- **La carpeta del subdominio está dentro de la de `mostrodev.com`**, así que
  `mostrodev.com/cuidapp` también llega a la app, pero se ve rota. No pasa
  nada; el enlace correcto es siempre `cuidapp.mostrodev.com`.
- **Los huecos no tienen tolerancia**: un rondín un minuto tarde ya cuenta
  como hueco.

## Riesgos y cómo cuidarlos

| Riesgo | Qué hacer |
|---|---|
| Datos de demostración en la base de producción | Están marcados y el reporte dice "Datos de demostración". Antes del primer cliente real, crea una base nueva o borra el predio y las cuentas `@cuidapp.test` |
| Contraseñas del seeder | Se imprimen una vez. Guárdalas en un gestor; no las mandes por WhatsApp ni las pegues en Notion |
| El repo es público | El código se puede leer, pero no tiene secretos: el `.env` solo existe en el servidor. Cuando haya clientes reales, conviene hacerlo privado (el `git pull` del servidor necesitará entonces una llave de despliegue) |
| Cualquiera puede abrir `/register` | Sin correo saliente, una cuenta nueva no se puede confirmar, y un guardia nuevo no hace rondines hasta que el admin aprueba sus documentos |
| Fotos reales de predios y guardias | Viven en `storage/app/private` y solo se ven con sesión o con el enlace firmado. Anula el enlace del reporte si lo mandaste a quien no debía |
| `APP_DEBUG=true` por error | Muestra datos internos. Revisa que diga `false` después de cualquier cambio en el `.env` |
| Respaldos | Hostinger hace respaldos de la cuenta según el plan. Antes de cada actualización grande, un respaldo manual de la base desde hPanel o con `mysqldump` |

## Si algo falla

| Síntoma | Causa probable | Arreglo |
|---|---|---|
| Error 500 | `.env` incompleto o permisos | **SERVIDOR**: `tail -50 ~/apps/cuidapp/storage/logs/laravel.log` |
| La página sale sin estilos | Falta `public/build` | Repite los pasos 5 y 7 |
| "Vite manifest not found" | Igual que arriba | Repite los pasos 5 y 7 |
| Ciclo de redirecciones o el reporte dice "firma no válida" | Cloudflare en modo *Flexible* | Paso 3: modo **Completo (estricto)** |
| El celular no pide ubicación ni cámara | El sitio no está en HTTPS | Paso 3 |
| `php -v` no dice 8.3 en la terminal | La terminal usa otra versión | Usa `/opt/alt/php83/usr/bin/php` en lugar de `php` en los comandos |
| El botón del punto no se activa | Estás fuera del radio o la precisión del GPS es peor que 50 m | Sal a cielo abierto, espera unos segundos o agranda el radio del punto |
| Mi turno da 403 | La cuenta no es de guardia o le faltan documentos aprobados | Usa la cuenta del guardia del seeder |
