# Portada pública (landing)

20 dic 2026. Reemplaza la portada sencilla del PR 5.

## Público y acción principal
- Público principal: empresas de seguridad. Secundario: dueños o administradores de predios.
- No hay cobro en línea (la Fase 1 con Stripe no está en master), así que la acción principal es
  **Solicitar demo**: un formulario al final de la página que guarda en `solicitudes_demo` y avisa a
  los admins en la campanita. El admin las ve en `/admin/solicitudes` con botón de WhatsApp.
- Alternativa: botón de WhatsApp de ventas. Número en `CUIDAPP_WHATSAPP_VENTAS` (solo dígitos, con 52);
  por defecto el de Mostrodev. Vacío = sin botón.
- "Crear cuenta" no se ofrece en la portada: el registro actual es para vecinos y vigiladores, no para
  empresas, y mandar ahí a una empresa la confundiría.

## Estructura (tomada de cómo lo hacen las plataformas de rondines, sin copiar textos ni diseños)
1. Hero: la promesa en una frase + Solicitar demo + WhatsApp + mapa con un rondín animado.
2. El problema: bitácora de papel, fotos sueltas, "confía en nosotros".
3. Cómo funciona en 3 pasos.
4. La evidencia: foto estampada y tarjeta del reporte semanal (maqueta, marcada como ejemplo).
5. Beneficios para la empresa y para el dueño del predio.
6. Preguntas frecuentes (incluye 911 y precio "en la demo").
7. Formulario de demo + WhatsApp. Aviso del 911.
En celular hay un botón fijo "Solicitar demo" que se esconde al llegar al formulario.

## Reglas
- Sin testimonios, logos de clientes ni cifras inventadas. Los números de la maqueta dicen
  "Datos de demostración" / "Ejemplo".
- No prometer lo que no garantizamos: el FAQ dice que ningún sistema por GPS es infalible.
- El aviso del 911 se queda.

## Movimiento y rendimiento
- `resources/css/landing.css` y `resources/js/landing.js` (sin dependencias, ~1 KB gzip). La portada no carga
  `app.js` (Alpine, axios) porque no lo necesita.
- Aparición al hacer scroll con IntersectionObserver; contadores; rondín animado que se pausa cuando no se ve.
- Sin JS todo queda visible y quieto. Con "reducir movimiento" del sistema, también.

## Anti-spam del formulario
- Campo trampa oculto (`sitio_web`): si viene lleno, se responde "listo" y no se guarda.
- Máximo 5 envíos por minuto por IP.

## Desplegar
Además de lo de siempre (`git pull`, compilar assets, `optimize`), esta versión trae una migración
nueva: `php artisan migrate --force`.
