// Funciones sin Leaflet, para pantallas que no muestran mapa (Mi turno).
// Así el celular del guardia no descarga la librería del mapa.
export function distanciaMetros(lat1, lng1, lat2, lng2) {
    const R = 6371000;
    const rad = (g) => (g * Math.PI) / 180;
    const dLat = rad(lat2 - lat1);
    const dLng = rad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) ** 2;

    return 2 * R * Math.asin(Math.min(1, Math.sqrt(a)));
}

export function leerJson(id) {
    const nodo = document.getElementById(id);

    return nodo ? JSON.parse(nodo.textContent) : null;
}
