<?php

/*
| Configuración propia de CuidApp.
| Los valores reales van en el .env de cada entorno; aquí solo hay defaults.
*/

return [
    // Correo al que escriben vecinos y vigiladores cuando su cuenta tiene un problema.
    'contact_email' => env('CUIDAPP_CONTACT_EMAIL'),

    // Al registrarse, revisar que el dominio del correo exista (registro MX o A).
    'verificar_dominio_correo' => (bool) env('CUIDAPP_VERIFICAR_DOMINIO_CORREO', true),

    // WhatsApp de ventas de la portada (solo dígitos, con 52). Vacío = sin botón.
    'whatsapp_ventas' => env('CUIDAPP_WHATSAPP_VENTAS', '525578501972'),

    /*
    | Datos legales del aviso de privacidad y los términos. Mientras falte
    | alguno, esas dos páginas no existen (404) y el pie no las enlaza:
    | no se publican datos legales inventados.
    */
    'legal' => [
        // Quien responde por los datos: persona o empresa, tal como está registrada.
        'responsable' => env('CUIDAPP_LEGAL_RESPONSABLE'),
        // Domicilio para recibir notificaciones.
        'domicilio' => env('CUIDAPP_LEGAL_DOMICILIO'),
        // Correo para pedir acceso, corrección o borrado de datos.
        'correo' => env('CUIDAPP_LEGAL_CORREO'),
        // Fecha de la última actualización que se muestra en las páginas.
        'actualizado' => env('CUIDAPP_LEGAL_ACTUALIZADO', '20 de diciembre de 2026'),
    ],

    // Nombre de la empresa de seguridad que aparece en el encabezado del reporte.
    'empresa_nombre' => env('CUIDAPP_EMPRESA_NOMBRE', 'CuidApp Seguridad'),

    // La base de datos guarda las horas en UTC; esta es la hora con la que
    // piensan guardias y dueños de predios.
    'zona_horaria' => env('CUIDAPP_ZONA_HORARIA', 'America/Mexico_City'),
    'zona_horaria_nombre' => env('CUIDAPP_ZONA_HORARIA_NOMBRE', 'Ciudad de México'),

    /*
    | Fase 2: rondines. Cada número es una regla de verificación; viven aquí
    | para poder ajustarlas sin tocar código.
    */
    'rondines' => [
        'radio_default_m' => 25,
        // Margen sobre el radio: el GPS urbano falla entre 5 y 30 m.
        'margen_m' => (int) env('CUIDAPP_RONDIN_MARGEN_M', 10),
        // Si el teléfono dice que su error es mayor, no se acepta el rondín.
        'precision_max_m' => (int) env('CUIDAPP_RONDIN_PRECISION_MAX_M', 50),
        // Un mismo guardia no puede registrar el mismo punto dos veces en este lapso.
        'minutos_entre_rondines' => 5,
        // Horario de cada tipo de contrato, para calcular huecos en el reporte.
        // Si el fin es menor que el inicio, el turno cruza la medianoche.
        'horarios' => [
            'diurno' => ['07:00', '19:00'],
            'nocturno' => ['19:00', '07:00'],
            // 24x24: siempre hay un guardia (inicio = fin = día completo).
            '24x24' => ['00:00', '00:00'],
        ],
        // Días que vive el enlace público del reporte.
        'dias_enlace_reporte' => 30,
        // Fuente con acentos y ñ para estampar las fotos.
        'fuente' => resource_path('fonts/DejaVuSans.ttf'),
    ],

    /*
    | Turnos y relevos.
    */
    'turnos' => [
        // Minutos después de la llegada del relevo sin reporte de entrega:
        // se avisa al admin y el que entra puede pedir recibir sin reporte.
        'minutos_sin_reporte' => 15,
        // Un relevo hecho más de estos minutos antes de la hora queda "fuera
        // de horario" y no cuenta en el balance (salvo que el admin lo valide).
        'minutos_fuera_de_horario' => 120,
        // Avisos cuando el relevo no llega (minutos después de la hora).
        'aviso_retraso_1_min' => 15,
        'aviso_retraso_2_min' => 120,
    ],
];
