// Piezas comunes de los mapas de CuidApp (Leaflet + OpenStreetMap).
// Leaflet viene de npm y Vite lo empaqueta: no dependemos de un CDN.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Centro por defecto si el predio todavía no tiene puntos: Ciudad de México.
export const CENTRO_CDMX = [19.4326, -99.1332];

export function crearMapa(elemento, { centro = CENTRO_CDMX, zoom = 17 } = {}) {
    const mapa = L.map(elemento, { scrollWheelZoom: false }).setView(centro, zoom);

    // Teselas de OpenStreetMap: gratis y sin llave, con la atribución que pide
    // su política de uso. Para mucho tráfico conviene un proveedor propio.
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; colaboradores de <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(mapa);

    return mapa;
}

export { distanciaMetros, leerJson } from './mapa-base-lite';

export { L };
