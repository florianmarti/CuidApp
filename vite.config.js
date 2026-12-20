import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/landing.css',
                'resources/js/landing.js',
                'resources/js/mi-turno.js',
                'resources/js/mapa-puntos.js',
                'resources/js/reporte-mapa.js',
            ],
            refresh: true,
        }),
    ],
});
