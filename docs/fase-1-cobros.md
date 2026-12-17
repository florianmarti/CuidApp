# Fase 1: cobrar la cuota mensual

Esta guía explica qué hace la Fase 1, por qué se hizo así y cómo ponerla en
marcha. Cada comando dice dónde se ejecuta:

- **LOCAL**: en tu laptop, dentro de la carpeta del proyecto.
- **SERVIDOR**: conectado por SSH al servidor de producción.

## Qué hay de nuevo

| Pantalla | Quién la usa | Qué hace |
|---|---|---|
| **Mi cuenta** (`/mi-cuenta`) | Vecinos | Ven sus adeudos, lo pagado y pagan con tarjeta o SPEI |
| **Cobranza de la zona** (`/zonas/{zona}/cobranza`) | Comité (dueño de la zona) y admin | Definen la cuota, dan de alta casas, vinculan vecinos, generan los adeudos del mes, registran pagos en efectivo o transferencia con comprobante y cancelan adeudos mal hechos |

Tareas programadas (zona horaria de CDMX):

- `cobros:generar-cargos` todos los días a las 06:00. Crea el adeudo del mes de
  cada casa activa si todavía no existe. Puede correr mil veces y nunca duplica.
- `cobros:recordatorios` todos los días a las 09:00. Manda correo y aviso dentro
  de la app 3 días antes del vencimiento, el día que vence y cuando pasa a mora.
  Cada tipo de recordatorio sale una sola vez por adeudo.

## Decisiones importantes (y por qué)

1. **La cuota se cobra por casa, no por usuario.** En una casa pueden vivir
   varias personas con cuenta; la que paga es la casa. Por eso el modelo
   `Casa` es el "cliente" de Stripe (`Cashier::useCustomerModel(Casa::class)`) y
   tiene vecinos vinculados, uno de ellos titular.

2. **Nuestro propio libro de cargos y pagos.** Las tablas `cargos` y `pagos` son
   la fuente de verdad, no Stripe. Así un pago en efectivo, una transferencia y
   un pago con tarjeta se ven igual en el estado de cuenta y el comité puede
   cuadrar la caja sin entrar a Stripe.

3. **El dinero se guarda en centavos enteros.** `$350.00` se guarda como
   `35000`. Los decimales en punto flotante pierden centavos al sumar; los
   enteros no. La clase `App\Support\Dinero` convierte lo que escribe el
   comité ("350", "$1,200.50") y lo muestra con formato.

4. **Cada mes es un pago con Stripe Checkout, con tarjeta o SPEI.** El vecino
   toca "Pagar", Stripe le muestra su página segura y elige tarjeta o
   transferencia SPEI (Stripe le da una CLABE). Nosotros nunca vemos ni guardamos
   datos de tarjeta. **Todavía no hay cargo automático mensual a tarjeta
   (domiciliación):** eso queda como siguiente paso, cuando tengamos casas
   pagando y sepamos que lo quieren.

5. **Un pago solo se marca cuando Stripe lo confirma por webhook.** Volver de
   la página de Stripe no prueba nada (cualquiera puede abrir esa URL), así que
   esa pantalla solo dice "estamos esperando la confirmación". Con SPEI el
   dinero puede tardar: Stripe primero avisa "sesión completada, sin pagar" y
   después "pago asíncrono exitoso". Solo el segundo registra el pago.

6. **Los webhooks no duplican pagos.** Stripe puede mandar el mismo aviso varias
   veces. Guardamos el id de cada evento (`eventos_webhook`) y el id de cada
   sesión de pago es único en `pagos`. Además todo corre en una transacción que
   bloquea la fila del adeudo, para que dos avisos simultáneos no lo paguen dos
   veces.

7. **Sin secreto del webhook, no se acepta nada.** Laravel Cashier, si no hay
   secreto configurado, deja pasar los avisos sin revisar la firma. Nuestra ruta
   propia (`/stripe/webhook`) hace lo contrario: responde 403. Así nadie puede
   fingir un pago mandando un JSON a mano.

8. **"Vencido" y "En mora" no se guardan, se calculan.** Se sacan de la fecha de
   vencimiento y de los días de gracia del plan. Si mañana el comité cambia los
   días de gracia, el estado se corrige solo.

9. **Los comprobantes son privados.** Se guardan en el disco privado y solo los
   ven el comité de la zona, el admin y los vecinos de esa casa.

10. **Los tests nunca llaman a Stripe.** La app habla con Stripe a través de la
    interfaz `PasarelaPagos`; en los tests se cambia por `PasarelaFalsa`. Los
    webhooks de prueba se firman con un secreto de prueba igual que lo hace
    Stripe.

Recordatorio: los correos y la pantalla de Mi cuenta repiten que CuidApp no es
un servicio de emergencias y que ante una emergencia hay que llamar al 911.

## Probar en tu laptop

```bash
# LOCAL: traer la rama e instalar dependencias
git fetch origin
git checkout fase-1-cobros
composer install
```

Necesitas la extensión `bcmath` de PHP (la pide Cashier para calcular montos):

```bash
# LOCAL (Ubuntu/Debian): instalar bcmath
sudo apt-get install php8.3-bcmath
# LOCAL: comprobar que quedó
php -m | grep bcmath
```

```bash
# LOCAL: crear las tablas nuevas y correr los tests
php artisan migrate
php artisan test
```

### Pagos de prueba con Stripe (opcional)

Usa siempre las llaves de **modo de prueba** (empiezan con `pk_test_` y
`sk_test_`). Las copias desde el panel de Stripe en *Desarrolladores → Claves de
API* y las pegas en tu `.env` (nunca en `.env.example`):

```
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
```

Para que los webhooks lleguen a tu laptop se usa la CLI de Stripe:

```bash
# LOCAL: iniciar sesión en Stripe una vez
stripe login
# LOCAL: reenviar los avisos a tu app (deja esta terminal abierta)
stripe listen --forward-to http://localhost:8000/stripe/webhook \
  --events checkout.session.completed,checkout.session.async_payment_succeeded,checkout.session.async_payment_failed
```

`stripe listen` imprime un secreto `whsec_...`. Ponlo en tu `.env` como
`STRIPE_WEBHOOK_SECRET` y reinicia `php artisan serve`. Paga con la tarjeta de
prueba `4242 4242 4242 4242`, cualquier fecha futura y cualquier CVC.

## Poner en producción

```bash
# SERVIDOR: confirmar que PHP tiene bcmath (si no aparece, pide que lo instalen)
php -m | grep bcmath
```

```bash
# SERVIDOR: actualizar código, dependencias y base de datos
cd /ruta/de/cuidapp
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Agrega las llaves al `.env` del servidor (editándolo ahí mismo, nunca subiéndolo
al repo). Empieza con las de prueba; cambia a las reales (`pk_live_`, `sk_live_`)
solo cuando todo funcione:

```
STRIPE_KEY=pk_live_...
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

```bash
# SERVIDOR: que Laravel lea el .env nuevo
php artisan config:cache
```

El programador de tareas necesita una línea en el cron del servidor (solo una
vez):

```bash
# SERVIDOR: abrir el cron del usuario que corre la app
crontab -e
```

```
* * * * * cd /ruta/de/cuidapp && php artisan schedule:run >> /dev/null 2>&1
```

### En el panel de Stripe (desde el navegador)

1. *Desarrolladores → Webhooks → Agregar endpoint*.
   - URL: `https://TU-DOMINIO/stripe/webhook`
   - Eventos: `checkout.session.completed`,
     `checkout.session.async_payment_succeeded`,
     `checkout.session.async_payment_failed`.
   - Copia el "secreto de firma" (`whsec_...`) al `STRIPE_WEBHOOK_SECRET` del
     servidor.
2. *Configuración → Métodos de pago*: activa **Transferencias bancarias
   (SPEI)**. Sin esto, Stripe rechaza la sesión de pago.
3. Haz un pago de prueba de punta a punta antes de anunciarlo a los vecinos.

### Primer uso del comité

1. Entra a **Cobranza de la zona** y define la cuota, el día límite de pago
   (1 a 28) y los días de gracia.
2. Da de alta las casas y vincula a cada vecino por el correo con el que se
   registró.
3. Toca **Generar adeudos de este mes** (o espera a las 06:00 del día siguiente).

## Pendiente para después

- Cargo automático mensual a tarjeta (suscripción en Stripe).
- Facturas (CFDI) si los vecinos las piden.
- Reportes de cobranza para el comité en PDF.
