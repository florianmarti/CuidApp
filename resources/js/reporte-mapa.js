// Mapa del reporte: cada punto pintado según qué tanto se cumplió.
import { crearMapa, leerJson, L } from './rondines/mapa-base';

const contenedor = document.getElementById('mapa-reporte');
const puntos = leerJson('datos-reporte-puntos') || [];

if (contenedor && puntos.length) {
    const mapa = crearMapa(contenedor);
    const colorPara = (p) => {
        if (p.porcentaje === null) return '#9ca3af';
        if (p.porcentaje >= 90) return '#16a34a';
        if (p.porcentaje >= 60) return '#d97706';
        return '#dc2626';
    };

    const capas = puntos.map((p) => L.circle([p.lat, p.lng], {
        radius: p.radio, color: colorPara(p), weight: 2, fillOpacity: 0.3,
    }).bindTooltip(`${p.nombre}: ${p.porcentaje === null ? 'sin turnos' : p.porcentaje + '%'}`, { permanent: true, direction: 'top' }).addTo(mapa));

    mapa.fitBounds(L.featureGroup(capas).getBounds().pad(0.3));
}
