// Pantalla del admin para ubicar los puntos de control de un predio.
// Un clic en el mapa coloca el punto del formulario "activo"; el radio se
// ve como un círculo y se ajusta en vivo.
import { crearMapa, distanciaMetros, L } from './rondines/mapa-base';

const contenedor = document.getElementById('mapa-puntos');

if (contenedor) {
    const mapa = crearMapa(contenedor);
    const capas = new Map(); // formulario -> círculo en el mapa

    const color = (activo) => (activo ? '#2563eb' : '#9ca3af');

    function dibujar(form) {
        const lat = parseFloat(form.querySelector('[name=latitud]').value);
        const lng = parseFloat(form.querySelector('[name=longitud]').value);
        const radio = parseInt(form.querySelector('[name=radio_metros]').value, 10) || 25;
        if (Number.isNaN(lat) || Number.isNaN(lng)) return null;

        let circulo = capas.get(form);
        if (!circulo) {
            const activo = form.dataset.activo !== '0';
            circulo = L.circle([lat, lng], { radius: radio, color: color(activo), weight: 2, fillOpacity: 0.15 }).addTo(mapa);
            capas.set(form, circulo);
        }
        circulo.setLatLng([lat, lng]);
        circulo.setRadius(radio);
        const nombre = form.querySelector('[name=nombre]').value || 'Punto nuevo';
        circulo.bindTooltip(nombre, { permanent: true, direction: 'top', className: 'text-xs' });

        return circulo;
    }

    // Aviso si dos puntos quedan tan cerca que el error del GPS los confunde.
    function revisarSeparacion(form) {
        const aviso = form.querySelector('[data-aviso-separacion]');
        if (!aviso) return;
        const lat = parseFloat(form.querySelector('[name=latitud]').value);
        const lng = parseFloat(form.querySelector('[name=longitud]').value);
        const radio = parseInt(form.querySelector('[name=radio_metros]').value, 10) || 25;
        aviso.textContent = '';
        if (Number.isNaN(lat)) return;

        for (const otro of document.querySelectorAll('form[data-punto]')) {
            if (otro === form || otro.dataset.activo === '0') continue;
            const olat = parseFloat(otro.querySelector('[name=latitud]').value);
            const olng = parseFloat(otro.querySelector('[name=longitud]').value);
            const oradio = parseInt(otro.querySelector('[name=radio_metros]').value, 10) || 25;
            const d = distanciaMetros(lat, lng, olat, olng);
            if (d < radio + oradio + 20) {
                aviso.textContent = `Queda a ${Math.round(d)} m de "${otro.querySelector('[name=nombre]').value}". `
                    + 'Con el error del GPS el guardia podría registrar el punto equivocado; sepáralos más.';
                return;
            }
        }
    }

    let activo = document.getElementById('form-nuevo-punto');

    function activar(form) {
        document.querySelectorAll('form[data-punto]').forEach((f) => f.classList.remove('ring-2', 'ring-blue-500'));
        activo = form;
        form.classList.add('ring-2', 'ring-blue-500');
        const ayuda = document.getElementById('ayuda-mapa');
        if (ayuda) ayuda.textContent = `Haz clic en el mapa para ubicar: ${form.querySelector('[name=nombre]').value || 'punto nuevo'}`;
    }

    document.querySelectorAll('form[data-punto]').forEach((form) => {
        dibujar(form);
        form.querySelectorAll('[name=radio_metros], [name=nombre]').forEach((campo) => {
            campo.addEventListener('input', () => { dibujar(form); revisarSeparacion(form); });
        });
        form.querySelector('[data-mover]')?.addEventListener('click', () => activar(form));
    });

    mapa.on('click', (e) => {
        if (!activo) return;
        activo.querySelector('[name=latitud]').value = e.latlng.lat.toFixed(7);
        activo.querySelector('[name=longitud]').value = e.latlng.lng.toFixed(7);
        dibujar(activo);
        revisarSeparacion(activo);
    });

    // Encuadre: todos los puntos, o la ubicación del admin si no hay ninguno.
    const grupo = L.featureGroup([...capas.values()]);
    if (grupo.getLayers().length) {
        mapa.fitBounds(grupo.getBounds().pad(0.3));
    }

    document.getElementById('centrar-en-mi')?.addEventListener('click', () => {
        navigator.geolocation?.getCurrentPosition(
            (p) => mapa.setView([p.coords.latitude, p.coords.longitude], 18),
            () => alert('No pudimos leer tu ubicación. Revisa el permiso del navegador.'),
            { enableHighAccuracy: true, timeout: 15000 },
        );
    });

    activar(activo);
}
