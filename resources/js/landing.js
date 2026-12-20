// Movimiento de la portada pública. Sin dependencias.
//
// 1. Aparición al hacer scroll (.reveal → .visible).
// 2. Contadores y barras del reporte de ejemplo (data-contar).
// 3. Rondín del hero: el guardia va de punto en punto; cada punto y su fila
//    de la bitácora pasan a "Revisado". Se pausa cuando no se ve.
// 4. Botón fijo de celular que se esconde al llegar al formulario.
//
// Sin JS, o con "reducir movimiento", la página queda en su estado final.

const movimiento = window.matchMedia('(prefers-reduced-motion: reduce)');
const hayObservador = 'IntersectionObserver' in window;

// ---------- 1. Aparición ----------
const aparecen = document.querySelectorAll('.reveal, [data-contadores]');
if (movimiento.matches || !hayObservador) {
    aparecen.forEach((el) => el.classList.add('visible'));
} else {
    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach((entrada) => {
            if (!entrada.isIntersecting) return;
            entrada.target.classList.add('visible');
            if (entrada.target.matches('[data-contadores]')) contar(entrada.target);
            observador.unobserve(entrada.target);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    aparecen.forEach((el) => observador.observe(el));
}

// ---------- 2. Contadores ----------
function contar(contenedor) {
    contenedor.querySelectorAll('[data-contar]').forEach((el) => {
        const final = Number(el.dataset.contar);
        let inicio = null;
        const paso = (ahora) => {
            if (inicio === null) inicio = ahora;
            const t = Math.min(Math.max((ahora - inicio) / 1400, 0), 1);
            el.textContent = String(Math.round(final * (1 - Math.pow(1 - t, 3))));
            if (t < 1) requestAnimationFrame(paso);
        };
        requestAnimationFrame(paso);
    });
}

// ---------- 3. Rondín ----------
const mapa = document.querySelector('[data-rondin]');
if (mapa) {
    const ruta = mapa.querySelector('[data-ruta]');
    const hecha = mapa.querySelector('[data-ruta-hecha]');
    const guardia = mapa.querySelector('[data-guardia]');
    const puntos = [...mapa.querySelectorAll('[data-punto]')];
    const filas = [...document.querySelectorAll('[data-fila]')];
    const largo = ruta.getTotalLength();
    // Dónde está cada punto sobre la ruta (fracción del largo total).
    const paradas = [0, 154, 494, 648].map((m) => m / largo);
    const VUELTA = 9000;   // ms de Acceso a Estacionamiento
    const PAUSA = 2200;    // ms quieto al final, antes de reiniciar

    const pintar = (t) => {
        const p = ruta.getPointAtLength(t * largo);
        guardia.setAttribute('transform', `translate(${p.x} ${p.y})`);
        hecha.style.strokeDasharray = `${largo}`;
        hecha.style.strokeDashoffset = `${largo * (1 - t)}`;
        paradas.forEach((en, i) => {
            const listo = t >= en - 0.001;
            puntos[i].classList.toggle('revisado', listo);
            filas[i]?.classList.toggle('revisado', listo);
        });
    };

    let inicio = null;
    let cuadroId = null;
    let visible = false;

    const cuadro = (ahora) => {
        if (inicio === null) inicio = ahora;
        const transcurrido = (ahora - inicio) % (VUELTA + PAUSA);
        pintar(Math.min(transcurrido / VUELTA, 1));
        cuadroId = requestAnimationFrame(cuadro);
    };
    const parar = () => { if (cuadroId) cancelAnimationFrame(cuadroId); cuadroId = null; };
    const decidir = () => {
        parar();
        if (movimiento.matches) { pintar(1); return; }
        if (visible) cuadroId = requestAnimationFrame(cuadro);
    };

    if (hayObservador) {
        new IntersectionObserver(([e]) => { visible = e.isIntersecting; decidir(); }).observe(mapa);
    } else {
        pintar(1);
    }
    movimiento.addEventListener?.('change', decidir);
}

// ---------- 4. Botón fijo de celular ----------
const barra = document.querySelector('[data-barra-movil]');
const demo = document.getElementById('demo');
if (barra && demo && hayObservador) {
    new IntersectionObserver(([e]) => barra.classList.toggle('oculta', e.isIntersecting), { threshold: 0.05 }).observe(demo);
}
