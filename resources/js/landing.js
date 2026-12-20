// Movimiento de la portada pública. Sin dependencias, ~3 KB.
//
// 1. Aparición al hacer scroll (.reveal → .visible).
// 2. Contadores del reporte de ejemplo (data-contar).
// 3. Rondín animado del hero: el guardia recorre la ruta y cada punto se marca.
// 4. Botón fijo de celular que se esconde al llegar al formulario.
//
// Con "reducir movimiento" todo se muestra en su estado final, quieto.

const sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------- 1. Aparición ----------
const elementos = document.querySelectorAll('.reveal, [data-contadores]');
if (sinMovimiento || !('IntersectionObserver' in window)) {
    elementos.forEach((el) => el.classList.add('visible'));
} else {
    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach((entrada) => {
            if (!entrada.isIntersecting) return;
            entrada.target.classList.add('visible');
            if (entrada.target.matches('[data-contadores]')) contar(entrada.target);
            observador.unobserve(entrada.target);
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    elementos.forEach((el) => observador.observe(el));
}

// ---------- 2. Contadores ----------
function contar(contenedor) {
    contenedor.querySelectorAll('[data-contar]').forEach((el) => {
        const final = Number(el.dataset.contar);
        const duracion = 1400;
        const inicio = performance.now();
        const paso = (ahora) => {
            const t = Math.min((ahora - inicio) / duracion, 1);
            const suave = 1 - Math.pow(1 - t, 3);
            el.textContent = Math.round(final * suave).toString();
            if (t < 1) requestAnimationFrame(paso);
        };
        requestAnimationFrame(paso);
    });
}

// ---------- 3. Rondín animado ----------
const svg = document.querySelector('[data-rondin]');
if (svg) {
    const ruta = svg.querySelector('[data-ruta]');
    const hecha = svg.querySelector('[data-ruta-hecha]');
    const guardia = svg.querySelector('[data-guardia]');
    const puntos = [...svg.querySelectorAll('[data-punto]')];
    const bitacora = [...document.querySelectorAll('[data-bitacora]')];
    const largo = ruta.getTotalLength();

    const marcar = (i, si) => {
        puntos[i]?.classList.toggle('revisado', si);
        bitacora[i]?.classList.toggle('revisado', si);
    };

    if (sinMovimiento) {
        puntos.forEach((_, i) => marcar(i, true));
        hecha.style.strokeDasharray = 'none';
    } else {
        hecha.style.strokeDasharray = `${largo}`;
        hecha.style.strokeDashoffset = `${largo}`;

        const vuelta = 12000; // ms por recorrido completo
        const pausa = 1500;   // ms quieto al terminar, antes de reiniciar
        let inicio = null;
        let activo = true;

        const cuadro = (ahora) => {
            if (!activo) return;
            if (inicio === null) inicio = ahora;
            const transcurrido = (ahora - inicio) % (vuelta + pausa);
            const t = Math.min(transcurrido / vuelta, 1);
            const p = ruta.getPointAtLength(t * largo);
            guardia.setAttribute('transform', `translate(${p.x} ${p.y})`);
            hecha.style.strokeDashoffset = `${largo * (1 - t)}`;
            puntos.forEach((punto, i) => {
                // El primer punto (el acceso) se marca al salir; los demás, al llegar.
                const en = Number(punto.dataset.en);
                marcar(i, t >= en + (i === 0 ? 0.02 : 0) && t > 0);
            });
            if (t === 0) puntos.forEach((_, i) => marcar(i, false));
            requestAnimationFrame(cuadro);
        };

        // Solo anima cuando el mapa se ve: ahorra batería en celular.
        new IntersectionObserver(([e]) => {
            const antes = activo;
            activo = e.isIntersecting;
            if (activo && !antes) requestAnimationFrame(cuadro);
        }).observe(svg);
        requestAnimationFrame(cuadro);
    }
}

// ---------- 4. Botón fijo de celular ----------
const barra = document.querySelector('[data-barra-movil]');
const demo = document.getElementById('demo');
if (barra && demo && 'IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => barra.classList.toggle('oculta', e.isIntersecting), { threshold: 0.1 }).observe(demo);
}
