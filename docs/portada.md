# Portada pública (landing)

20 dic 2026. Reemplaza la portada sencilla del PR 5. Rediseñada el mismo día (PR siguiente al 10)
porque Florian la vio "simple, con cara de IA". Diseño aprobado por él en el lienzo de Claude
"CuidApp · Portada"; Figma no se pudo usar por el límite de su plan gratis.

## Identidad (sale del logo)
- Fondo negro #070B14, rojo de botones #D71200 (el rojo del ojo, #F61500, solo en acentos), azul #004AAD,
  crema #F2EDDB para la sección del reporte, que se ve como una hoja impresa.
- Títulos Barlow Condensed en mayúsculas, texto Barlow, datos (horas, coordenadas) IBM Plex Mono. Google Fonts.
- Se evitó el look de plantilla: nada de rótulos en mayúsculas con letra de máquina, numeración 01/02/03,
  palabra de otro color en el título, tarjetas iguales en rejilla ni degradados morados.
- La portada carga solo `landing.css` y `landing.js` (no `app.css` ni Alpine).

## Registro de clientes
- Sección "Regístrate como cliente" para dueños de predios, con los pasos reales: crear cuenta, confirmar
  el correo, dar de alta el predio y pedir vigilancia, seguir cada turno. Botón a /register.
- "Regístrate" junto a "Entrar" en el encabezado y una línea bajo los botones del inicio.
- Ojo: con MAIL_MAILER=log el correo de confirmación no llega. Hace falta correo real antes de promover el registro.

## Foto real
- La franja "Antes: sí pasé / Ahora: foto, hora y lugar" usa `public/images/portada-guardia.jpg` si existe
  (foto real de un guardia en rondín, sin fotos de banco). Si no existe, muestra una textura oscura.

## Público y acción principal
- Público principal: empresas de seguridad. Secundario: dueños o administradores de predios.
- No hay cobro en línea (la Fase 1 con Stripe no está en master), así que la acción principal es
  **Solicitar demo**: un formulario al final de la página que guarda en `solicitudes_demo` y avisa a
  los admins en la campanita. El admin las ve en `/admin/solicitudes` con botón de WhatsApp.
- Alternativa: botón de WhatsApp de ventas. Número en `CUIDAPP_WHATSAPP_VENTAS` (solo dígitos, con 52);
  por defecto el de Mostrodev. Vacío = sin botón.

## Estructura
1. Hero: la promesa en una frase, Solicitar demo, WhatsApp, línea para clientes y una consola con un rondín animado.
2. Franja de foto con el contraste "antes / ahora".
3. El problema: bitácora de papel contra un registro de CuidApp (marcado como ejemplo).
4. Cómo funciona en 3 pasos (panel, celular del guardia, WhatsApp del cliente).
5. El reporte como hoja impresa, con contadores y barras (Datos de demostración).
6. Beneficios para la empresa y para el dueño del predio.
7. Registro de clientes.
8. Preguntas frecuentes.
9. Formulario de demo en una franja roja, aviso del 911 y pie "Hecho por Mostrodev" con enlace a www.mostrodev.com.
En celular hay un botón fijo "Solicitar demo" que se esconde al llegar al formulario.

## Reglas
- Sin testimonios, logos de clientes ni cifras inventadas. Los números de la maqueta dicen
  "Datos de demostración" / "Ejemplo".
- No prometer lo que no garantizamos: el FAQ dice que ningún sistema por GPS es infalible.
- El aviso del 911 se queda.

## Movimiento y rendimiento
- Aparición al hacer scroll con IntersectionObserver; contadores y barras del reporte; rondín animado
  (el guardia va de punto en punto y la bitácora marca "Revisado") que se pausa cuando no se ve.
- Sin JS todo queda visible y quieto. Con "reducir movimiento" del sistema, también.

## Anti-spam del formulario
- Campo trampa oculto (`sitio_web`): si viene lleno, se responde "listo" y no se guarda.
- Máximo 5 envíos por minuto por IP.

## Desplegar
Además de lo de siempre (`git pull`, compilar assets, `optimize`), esta versión trae una migración
nueva: `php artisan migrate --force`.

## Pie común y páginas legales

El pie es el mismo de los otros productos de Mostrodev: "© año CuidApp. Todos los derechos reservados. | Producto desarrollado por Mostrodev · ¿Necesitas un sistema así? →" y debajo "Aviso de Privacidad · Términos y Condiciones · Soporte". Está en `resources/views/partials/pie.blade.php` y se usa en la portada y en las pantallas de acceso.

- "Mostrodev" lleva a https://www.mostrodev.com/?utm_source=cuidapp&utm_medium=footer, para que la analítica de mostrodev.com muestre que el visitante vino de CuidApp.
- "¿Necesitas un sistema así?" abre WhatsApp con el mensaje "Hola, vengo de CuidApp y quiero un sistema así para mi negocio", así cada contacto dice su origen.
- Soporte abre WhatsApp con `CUIDAPP_WHATSAPP_VENTAS`.
- El aviso de privacidad (`/aviso-de-privacidad`) y los términos (`/terminos`) solo existen cuando el `.env` tiene `CUIDAPP_LEGAL_RESPONSABLE`, `CUIDAPP_LEGAL_DOMICILIO` y `CUIDAPP_LEGAL_CORREO`. Sin esos tres datos dan 404 y el pie no los enlaza, para no publicar datos legales inventados.
- El texto describe solo lo que la app hace de verdad (qué datos guarda, cuándo toma la ubicación, quién ve los reportes). Es un borrador: conviene que lo revise un abogado antes de vender a empresas.
