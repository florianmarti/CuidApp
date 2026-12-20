# Fase 2: rondines por geolocalización, incidentes y reporte

Esta fase convierte a CuidApp en algo que se puede vender a un dueño de predio:
el guardia marca cada punto del recorrido desde su teléfono, con foto en vivo y
ubicación, y el dueño recibe cada semana un reporte que puede revisar y
compartir por WhatsApp. No depende de la Fase 1 (cobros).

## Qué cambió y por qué

| Pieza | Qué hace | Por qué así |
|---|---|---|
| Puntos de control (`puntos_control`) | Cada zona (predio) tiene puntos con latitud, longitud, radio (10 a 200 m) y frecuencia (10 a 720 min). El admin los pone sobre un mapa | El radio es la "geocerca": el guardia solo puede marcar si está dentro. La frecuencia dice cada cuánto se espera una revisión |
| Mapa con Leaflet + OpenStreetMap | Editor de puntos, mapa del reporte | Gratis y sin llave de API. Leaflet se instala con npm y lo empaqueta Vite, sin CDN |
| "Mi turno" (celular) | El teléfono sigue la ubicación; el botón de cada punto se activa solo dentro del radio y con buena precisión. Foto obligatoria con la cámara, comprimida en el navegador | Comprimir en el teléfono ahorra datos móviles y hace la subida rápida (de ~4 MB a ~300 KB) |
| Validación en el servidor | Distancia con la fórmula de haversine ≤ radio + margen (10 m), precisión ≤ 50 m, hora del servidor, `PuntoControlPolicy`, límite de 10 registros por minuto y 5 min entre rondines del mismo punto | El navegador se puede manipular; lo único confiable es lo que revisa el servidor |
| Foto estampada | El servidor escribe en la foto: nombre o sobrenombre del guardia, fecha y hora, coordenadas con su precisión, zona y punto. Se guardan la original y la estampada | La estampada es la que ve el dueño. La original queda como respaldo por si alguien duda de la edición |
| Huella sha256 de cada foto | Una misma foto no se acepta dos veces | Evita reciclar la foto de ayer para simular una revisión que no se hizo |
| Expediente del guardia | Para hacer rondines necesita INE, antecedentes penales y selfie aprobados, teléfono verificado y contacto de emergencia. El admin puede rechazar un documento con motivo | Florian pidió que los documentos los apruebe el administrador antes de que el guardia trabaje |
| Incidentes | Tipo, nota, foto y ubicación. Avisa a los admins. Aviso al 911 en Mi turno y en el reporte | El aviso al vigilador no sustituye al 911, y la app lo dice donde se reporta un incidente |
| Reporte semanal | Rondines, cumplimiento por punto, huecos, incidentes con foto y mapa. Web y PDF (dompdf) con el nombre de la empresa en el encabezado | Es el producto que ve el cliente; tiene que verse profesional |
| Enlace público firmado | Link de 30 días para WhatsApp. Se puede anular | La firma impide que alguien cambie el link para ver otro reporte; anularlo sirve si se mandó a quien no debía |
| Fotos por rutas firmadas | Las fotos viven en el disco privado (`storage/app/private`) y solo se sirven por rutas que revisan permiso o firma | Las fotos muestran el predio y al guardia; no deben quedar en una URL pública para siempre |
| Seeder de demostración | `DemoRondinesSeeder` crea un predio de ejemplo con 8 noches de rondines, huecos e incidentes | Para enseñar el producto a un prospecto sin datos reales |
| Tablas viejas `ubicaciones` y `emergencias` | Se borran solo si están vacías | No se usaban. Si tienen datos, la migración avisa y no toca nada |

## Decisiones explicadas

**La hora oficial es la del servidor.** El teléfono del guardia puede tener la
hora mal (o cambiada a propósito). Por eso la hora de cada rondín la pone el
servidor cuando recibe la foto, no el teléfono.

**Todo se valida dos veces.** El botón de "Mi turno" se activa dentro del radio
para que el guardia sepa dónde está, pero eso es solo ayuda visual. El servidor
vuelve a calcular la distancia con haversine (la fórmula que mide distancia
sobre la esfera terrestre) y rechaza si no cuadra. Regla general: nunca confíes
en el navegador para algo que importa.

**Margen de 10 m y precisión de 50 m.** El GPS de un teléfono en ciudad se
equivoca entre 5 y 30 m. El margen evita rechazar a un guardia que sí está en
el punto. La precisión máxima rechaza lecturas tan malas que no prueban nada.
Ambos valores se ajustan en el `.env` sin tocar código.

**Hueco.** Un hueco es un lapso sin rondín en un punto mayor que su frecuencia,
contado solo dentro del horario del contrato (diurno 7 a 19 h, nocturno 19 a
7 h). Si el punto pide revisión cada 60 min y pasaron 61 sin rondín, es un
hueco. Fuera del horario contratado no hay huecos, porque nadie estaba pagando
vigilancia.

**Cumplimiento.** El horario se parte en tramos del tamaño de la frecuencia. El
porcentaje es: tramos con al menos un rondín ÷ tramos esperados. El último
tramo, si está incompleto, solo cuenta cuando ya tuvo rondín (así no baja el
porcentaje de un turno que todavía está corriendo).

**Firma vs. anulación del enlace.** La firma de Laravel (`URL::temporarySignedRoute`)
garantiza que nadie alteró el link y que no venció. Pero una firma no se puede
"retirar". Por eso cada enlace también es un registro en `reportes_compartidos`:
si el admin lo anula, el servidor contesta "este reporte ya no está disponible"
aunque la firma siga siendo válida.

**EXIF.** Las fotos de celular traen la orientación en sus metadatos EXIF. El
servidor las endereza antes de estampar, para que no salgan de lado.

**Nada de reportes programados.** El reporte solo muestra rondines con foto,
ubicación y hora reales. No existe forma de generar revisiones automáticas.

## Límites conocidos

- **El GPS urbano falla entre 5 y 30 m.** Pon los puntos bien separados: el
  editor avisa si dos círculos quedan a menos de 20 m uno del otro. Usa radios
  de al menos 20 m.
- **Una app web no puede detectar GPS falso.** Las pruebas son la foto en vivo
  estampada, la precisión guardada y la huella de la foto. Si un guardia usa una
  app de ubicación falsa, la foto lo delata.
- **La app tiene que estar abierta** mientras el guardia registra. El navegador
  no sigue la ubicación en segundo plano.
- **La revisión de "foto recién tomada" es del navegador** (mira la fecha del
  archivo). Ayuda, pero no es una garantía; la garantía es la hora del servidor
  y la huella de la foto.
- **Mapas de OpenStreetMap:** su servidor de mapas pide uso moderado. Para un
  uso grande conviene un proveedor de mosaicos (por ejemplo MapTiler, que tiene
  plan gratis).
- **Los huecos no tienen tolerancia todavía.** Un rondín un minuto tarde ya
  cuenta como hueco. Si al cliente le parece muy estricto, se puede agregar un
  margen de minutos en `config/cuidapp.php`.

## Cómo desplegar esta fase

Estos pasos son para un servidor propio (VPS). Para el hosting compartido de
Hostinger, donde no hay Node ni `sudo`, sigue
[despliegue-hostinger.md](despliegue-hostinger.md).

Respaldo primero. Cada comando dice dónde se corre.

1. **SERVIDOR** — respaldo de la base:
   ```bash
   mysqldump -u USUARIO -p NOMBRE_BD > ~/respaldo-antes-fase-2.sql
   ```
2. **SERVIDOR** — revisa que PHP tenga GD con FreeType y EXIF (para estampar
   las fotos):
   ```bash
   php -r 'var_dump(gd_info()["FreeType Support"] ?? false, extension_loaded("exif"));'
   ```
   Deben salir dos `bool(true)`. Si no, instala `php8.3-gd` (y en algunos
   servidores habilita `exif` en el `php.ini`).
3. **SERVIDOR** — en el `php.ini` que usa la web, permite fotos de hasta 8 MB:
   ```
   upload_max_filesize = 8M
   post_max_size = 10M
   ```
   y reinicia PHP-FPM (`sudo systemctl restart php8.3-fpm`).
4. **SERVIDOR** — traer el código ya fusionado:
   ```bash
   cd /ruta/a/cuidapp && git pull origin master
   ```
5. **SERVIDOR** — dependencias, recursos y migración:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   ```
   Si la migración imprime "la tabla ubicaciones tiene datos; no se borró",
   no pasa nada: avísame y vemos qué hacer con esos datos.
6. **SERVIDOR** — en el `.env` del servidor agrega (los valores son ejemplo):
   ```
   CUIDAPP_EMPRESA_NOMBRE="Nombre de tu empresa de seguridad"
   CUIDAPP_ZONA_HORARIA=America/Mexico_City
   CUIDAPP_ZONA_HORARIA_NOMBRE="Ciudad de México"
   CUIDAPP_RONDIN_MARGEN_M=10
   CUIDAPP_RONDIN_PRECISION_MAX_M=50
   ```
   y limpia la caché:
   ```bash
   php artisan optimize:clear && php artisan optimize
   ```
7. **SERVIDOR** — el sitio debe estar en HTTPS. Sin HTTPS el navegador del
   celular no entrega la ubicación ni la cámara.
8. **SERVIDOR** (opcional) — datos de demostración para enseñar el producto.
   Crea usuarios con correos `@cuidapp.test` y contraseñas al azar que se
   imprimen una sola vez:
   ```bash
   php artisan db:seed --class=DemoRondinesSeeder --force
   ```
   El predio de demostración queda marcado y el reporte dice "Datos de
   demostración".

## Cómo probarlo

1. **SERVIDOR o LOCAL** — como admin, entra a *Puntos de control*, elige la
   zona y pon los puntos sobre el mapa.
2. Al guardia: que complete su perfil (sobrenombre y contacto de emergencia) y
   suba INE, antecedentes y selfie. Apruébalos en *Verificar documentos*.
3. **En el celular del guardia** — entra a *Mi turno*, acércate a un punto y
   toma la foto.
4. Como admin, abre *Reportes*, elige la zona y la semana, descarga el PDF o
   crea el enlace para WhatsApp.

## Cómo correr los tests

**LOCAL**
```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan test
```
Los tests usan SQLite en memoria; no tocan tu base de datos. Los de esta fase
están en `tests/Feature/Rondines` y `tests/Unit/GeoTest.php`.

## Capturas

- Reporte en PDF: [página 1](fase-2/reporte-pdf-pagina-1.png),
  [página 2](fase-2/reporte-pdf-pagina-2.png)
- Foto de rondín estampada: [foto-estampada-demo.jpg](fase-2/foto-estampada-demo.jpg)
- Foto de incidente: [incidente-demo.jpg](fase-2/incidente-demo.jpg)

Todas salen del seeder de demostración: no hay datos reales.
