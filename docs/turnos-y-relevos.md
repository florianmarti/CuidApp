# Turnos 24x24 y relevo cara a cara

Aprobado por Florian el 20 dic 2026. Plan en Notion: "Turno y relevo del guardia: plan (para aprobar)".

## Cómo funciona

- **Predio:** tiene una hora de relevo (07:00 por defecto). Se cambia en *Predios y puntos*. Puede tener dos guardias 24x24 que se turnan.
- **Primera entrada:** si nadie está en el predio, el guardia toca *Marcar entrada* en *Mi turno* estando cerca de un punto activo (radio del punto + 10 m, GPS con 50 m de error como máximo). No hay ventana de horario.
- **Bloqueo:** con el turno abierto el guardia no puede cerrarlo. El switch del panel solo muestra el estado y lleva a *Mi turno*. Solo el admin cierra un turno, con un motivo.
- **Entrega con reporte (desde el PR 14):**
  1. El que entra toca *Llegué para el relevo* cerca de un punto. Esa hora mide si llegó tarde.
  2. El que sale llena el reporte de entrega (*Sin novedades* o *Con novedades*, qué encontró y una foto opcional) y toca *Entregar turno* cerca de un punto.
  3. El que entra lee el reporte, revisa el predio y toca *Acepto la entrega* cerca de un punto. El turno pasa a él y desde ese momento las anomalías son su responsabilidad.
  4. Si toca *No acepto* con el motivo, el que sale sigue a cargo y decide el admin en *Turnos ahora*: *Autorizar la entrega* (con nota) o *Pedir otro reporte*.
- **Sin reporte:** no hay cambio automático. A los 15 minutos de la llegada sin reporte se avisa al admin y al dueño, y el que entra puede *Recibir sin reporte* (escribe su propio reporte) y pedir autorización. El turno pasa cuando el admin autoriza.
- **Constancia:** cada relevo guarda la hora programada, la llegada, la aceptación y la diferencia (desde la llegada). Si el entrante llega tarde, esos minutos van a su cargo y a favor del saliente. Si llega antes, al revés. El balance del mes está en *Relevos*.
- **Fuera de horario:** un relevo con llegada más de 2 horas antes de la hora queda marcado y no cuenta en el balance; el admin puede contarlo desde *Relevos*.
- **Relevo que no llega:** aviso al admin y al dueño a los 15 minutos y a las 2 horas. Sin cierre automático: el saliente sigue en la zona y su tiempo extra se suma.
- **Rondines:** solo con el turno abierto. Los incidentes se pueden reportar siempre.
- **Admin:** tarjeta *Turnos ahora* arriba del panel (se actualiza cada minuto) y página *Relevos*.
- **Suspender o dar de baja** a un guardia cierra su turno abierto.

Reglas ajustables en `config/cuidapp.php`, bloque `turnos`. La tarea `turnos:revisar` corre cada minuto con el cron del scheduler que ya existe.

## Publicar el PR 14 (entrega con reporte)

1. SERVIDOR: `cp ~/apps/cuidapp/database/database.sqlite ~/cuidapp-db-antes-pr14.sqlite && chmod 600 ~/cuidapp-db-antes-pr14.sqlite`
2. SERVIDOR: `cd ~/apps/cuidapp && git pull`, compilar assets (cambió `mi-turno.js`), `php artisan migrate --force`, `php artisan optimize:clear && php artisan optimize`.
3. La migración agrega el reporte, la aceptación y la decisión del admin a `relevos`, y marca como fuera de horario los relevos ya guardados con más de 2 horas de adelanto.

## Publicar el PR 13 (turnos y relevos)

1. SERVIDOR: respaldo de la base.
   ```bash
   cp ~/apps/cuidapp/database/database.sqlite ~/cuidapp-db-antes-pr13.sqlite && chmod 600 ~/cuidapp-db-antes-pr13.sqlite
   ```
2. SERVIDOR: traer el código.
   ```bash
   cd ~/apps/cuidapp && git pull
   ```
3. Compilar CSS y JS (cambió `mi-turno.js`): en LOCAL con `npm ci && npm run build` y subir `public/build` con scp, o en el servidor si hay Node disponible.
4. SERVIDOR: migración y caché.
   ```bash
   php artisan migrate --force
   php artisan optimize:clear && php artisan optimize
   ```
   La migración crea `turnos` y `relevos`, agrega `hora_relevo` a los predios y deja a todos los guardias fuera de la zona (marcan su entrada en *Mi turno*).
5. SERVIDOR (opcional, para la demo): agregar al guardia de relevo Pedro López al predio de demostración. Pasa los dos contratos a 24x24 y rehace el historial del predio demo (solo ese predio) con turnos alternados. Muestra la contraseña nueva una sola vez.
   ```bash
   php artisan db:seed --class=DemoRelevoSeeder --force
   ```

## Probar

- Con el guardia de demo, en *Mi turno*: *Marcar entrada* solo se activa cerca de un punto.
- Con el segundo guardia: *Llegué para el relevo*; con el primero: *Entregar turno*.
- Como admin: *Turnos ahora* en el panel y la página *Relevos*.
