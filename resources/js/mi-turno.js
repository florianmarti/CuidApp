// "Mi turno": la pantalla del vigilador en el celular.
//
// 1. Sigue la ubicación con watchPosition y muestra a cuántos metros está de
//    cada punto.
// 2. Activa "Registrar rondín" solo dentro del radio y con buena precisión.
//    (Es una ayuda: el servidor vuelve a revisar todo.)
// 3. La foto se toma en el momento con la cámara, se achica en el navegador
//    (lado mayor ~1600 px, JPEG 0.7) y se envía junto con la ubicación.
import { distanciaMetros, leerJson } from './rondines/mapa-base-lite';

const datos = leerJson('datos-turno');

if (datos) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const estadoGps = document.getElementById('estado-gps');
    let posicion = null;

    // ---------- Ubicación en vivo ----------
    function pintarEstado(texto, tipo) {
        estadoGps.textContent = texto;
        estadoGps.dataset.tipo = tipo;
    }

    function actualizarPuntos() {
        document.querySelectorAll('[data-punto-id]').forEach((tarjeta) => {
            const p = datos.puntos[tarjeta.dataset.puntoId];
            const etiqueta = tarjeta.querySelector('[data-distancia]');
            const boton = tarjeta.querySelector('[data-registrar]');
            if (!posicion) {
                etiqueta.textContent = 'Esperando GPS…';
                boton.disabled = true;
                return;
            }
            const d = distanciaMetros(posicion.lat, posicion.lng, p.lat, p.lng);
            const dentro = d <= p.maximo;
            const preciso = posicion.precision <= datos.precisionMax;
            etiqueta.textContent = dentro ? `Estás en el punto (${Math.round(d)} m)` : `A ${Math.round(d)} m`;
            tarjeta.dataset.dentro = dentro ? '1' : '0';
            boton.disabled = !(dentro && preciso) || boton.dataset.enviando === '1' || boton.dataset.bloqueado === '1';
            boton.title = !preciso ? 'Tu GPS todavía no es preciso' : (!dentro ? `Acércate a menos de ${p.radio} m` : '');
        });
        actualizarBotonesTurno();
    }

    // ---------- Turno: entrada, llegada para el relevo y entrega ----------
    // Se activan cuando el guardia está dentro de algún punto del predio.
    // (Es una ayuda: el servidor vuelve a revisar la ubicación.)
    function dentroDeAlgunPunto(ids) {
        if (!posicion || posicion.precision > datos.precisionMax) return false;
        return ids.some((id) => {
            const p = datos.puntos[id];
            return p && distanciaMetros(posicion.lat, posicion.lng, p.lat, p.lng) <= p.maximo;
        });
    }

    function actualizarBotonesTurno() {
        document.querySelectorAll('[data-turno-accion]').forEach((boton) => {
            const ids = (boton.dataset.puntos || '').split(',').filter(Boolean);
            const dentro = dentroDeAlgunPunto(ids);
            boton.disabled = !dentro || boton.dataset.enviando === '1';
            boton.title = dentro ? '' : 'Acércate a un punto del predio';
        });
    }

    document.querySelectorAll('[data-turno-accion]').forEach((boton) => {
        const mensaje = boton.closest('[data-turno]').querySelector('[data-mensaje]');
        boton.addEventListener('click', async () => {
            if (!posicion) {
                mostrar(mensaje, 'Todavía no tenemos tu ubicación.', 'error');
                return;
            }
            boton.dataset.enviando = '1';
            boton.disabled = true;
            boton.textContent = 'Enviando…';
            try {
                // Si el botón está dentro de un reporte de entrega, se mandan
                // también sus campos (novedades, texto y foto).
                const form = boton.closest('form[data-turno-form]');
                const formData = form ? new FormData(form) : new FormData();
                if (form) {
                    if (formData.get('con_novedades') === '1' && !String(formData.get('texto') || '').trim()) {
                        throw new Error('Escribe cuáles son las novedades.');
                    }
                    const foto = formData.get('foto');
                    formData.delete('foto');
                    if (foto && foto.size) formData.append('foto', await comprimir(foto));
                }
                formData.append('latitud', posicion.lat);
                formData.append('longitud', posicion.lng);
                formData.append('precision', posicion.precision);
                const respuesta = await fetch(boton.dataset.url, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: formData,
                    credentials: 'same-origin',
                });
                const cuerpo = await respuesta.json().catch(() => ({}));
                if (respuesta.ok) {
                    mostrar(mensaje, cuerpo.mensaje, 'ok');
                    setTimeout(() => window.location.reload(), 2500);
                    return;
                }
                const errores = cuerpo.errors ? Object.values(cuerpo.errors).flat() : [];
                mostrar(mensaje, errores[0] || cuerpo.message || 'No se pudo enviar. Intenta otra vez.', 'error');
            } catch (error) {
                mostrar(mensaje, error?.message?.startsWith('Escribe') ? error.message : 'Sin conexión. Intenta otra vez cuando tengas señal.', 'error');
            }
            boton.dataset.enviando = '0';
            boton.textContent = boton.dataset.texto;
            actualizarBotonesTurno();
        });
    });

    if (!('geolocation' in navigator)) {
        pintarEstado('Tu navegador no da la ubicación. Usa Chrome o Safari actualizados.', 'error');
    } else {
        navigator.geolocation.watchPosition(
            (p) => {
                posicion = { lat: p.coords.latitude, lng: p.coords.longitude, precision: p.coords.accuracy };
                const prec = Math.round(p.coords.accuracy);
                if (prec <= datos.precisionMax) {
                    pintarEstado(`GPS listo · precisión ±${prec} m`, 'ok');
                } else {
                    pintarEstado(`GPS impreciso (±${prec} m). Sal a cielo abierto y espera unos segundos.`, 'aviso');
                }
                actualizarPuntos();
            },
            (error) => {
                const mensajes = {
                    1: 'Bloqueaste la ubicación. Actívala en los permisos del navegador para registrar rondines.',
                    2: 'No encontramos tu ubicación. Revisa que el GPS esté prendido.',
                    3: 'El GPS tarda en responder. Sigue intentando…',
                };
                pintarEstado(mensajes[error.code] || 'Error de ubicación.', 'error');
            },
            { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 },
        );
    }

    // ---------- Foto: tomar, achicar y enviar ----------
    async function comprimir(archivo) {
        try {
            const imagen = await createImageBitmap(archivo, { imageOrientation: 'from-image' });
            const escala = Math.min(1, 1600 / Math.max(imagen.width, imagen.height));
            const lienzo = document.createElement('canvas');
            lienzo.width = Math.round(imagen.width * escala);
            lienzo.height = Math.round(imagen.height * escala);
            lienzo.getContext('2d').drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
            const blob = await new Promise((ok) => lienzo.toBlob(ok, 'image/jpeg', 0.7));

            return blob ? new File([blob], 'foto.jpg', { type: 'image/jpeg' }) : archivo;
        } catch {
            return archivo; // Navegador viejo: mandamos la original y el servidor la achica.
        }
    }

    // La cámara entrega una foto con fecha de "ahora". Si la fecha es vieja,
    // probablemente vino de la galería. Es solo un filtro amable: el servidor
    // no puede comprobarlo (ver "Límites conocidos" en la guía).
    function esFotoReciente(archivo) {
        return !archivo.lastModified || Date.now() - archivo.lastModified < 5 * 60 * 1000;
    }

    async function enviar(url, campos, archivo, mensajeNodo) {
        const formData = new FormData();
        Object.entries(campos).forEach(([k, v]) => v !== null && v !== undefined && formData.append(k, v));
        formData.append('foto', await comprimir(archivo));

        const respuesta = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: formData,
            credentials: 'same-origin',
        });
        const cuerpo = await respuesta.json().catch(() => ({}));

        if (respuesta.ok) {
            mostrar(mensajeNodo, cuerpo.mensaje, 'ok');
            return cuerpo;
        }
        const errores = cuerpo.errors ? Object.values(cuerpo.errors).flat() : [];
        const texto = respuesta.status === 429
            ? 'Vas muy rápido. Espera un minuto y vuelve a intentar.'
            : respuesta.status === 403 ? 'No tienes permiso para registrar aquí. Habla con tu administrador.'
            : (errores[0] || cuerpo.message || 'No se pudo enviar. Revisa tu señal e intenta otra vez.');
        mostrar(mensajeNodo, texto, 'error');
        return null;
    }

    function mostrar(nodo, texto, tipo) {
        nodo.textContent = texto;
        nodo.dataset.tipo = tipo;
        nodo.hidden = false;
    }

    document.querySelectorAll('[data-punto-id]').forEach((tarjeta) => {
        const p = datos.puntos[tarjeta.dataset.puntoId];
        const boton = tarjeta.querySelector('[data-registrar]');
        const entrada = tarjeta.querySelector('input[type=file]');
        const mensaje = tarjeta.querySelector('[data-mensaje]');

        boton.addEventListener('click', () => entrada.click());

        entrada.addEventListener('change', async () => {
            const archivo = entrada.files[0];
            entrada.value = '';
            if (!archivo) return;
            if (!esFotoReciente(archivo)) {
                mostrar(mensaje, 'Toma la foto en el momento con la cámara, no de la galería.', 'error');
                return;
            }
            if (!posicion) {
                mostrar(mensaje, 'Todavía no tenemos tu ubicación.', 'error');
                return;
            }
            // Guardamos la ubicación del momento de la foto.
            const enFoto = { ...posicion };
            boton.dataset.enviando = '1';
            boton.disabled = true;
            boton.textContent = 'Enviando…';
            try {
                const ok = await enviar(p.url, {
                    latitud: enFoto.lat, longitud: enFoto.lng, precision: enFoto.precision,
                }, archivo, mensaje);
                if (ok) tarjeta.querySelector('[data-ultimo]').textContent = `Último rondín: ${ok.hora}`;
            } catch {
                mostrar(mensaje, 'Sin conexión. Intenta otra vez cuando tengas señal.', 'error');
            } finally {
                boton.dataset.enviando = '0';
                boton.textContent = 'Registrar rondín';
                actualizarPuntos();
            }
        });
    });

    // ---------- Incidente ----------
    const formIncidente = document.getElementById('form-incidente');
    formIncidente?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const mensaje = document.getElementById('mensaje-incidente');
        const archivo = formIncidente.querySelector('input[type=file]').files[0];
        if (!archivo) {
            mostrar(mensaje, 'Falta la foto. Tómala en el momento.', 'error');
            return;
        }
        if (!esFotoReciente(archivo)) {
            mostrar(mensaje, 'Toma la foto en el momento con la cámara, no de la galería.', 'error');
            return;
        }
        const boton = formIncidente.querySelector('button[type=submit]');
        boton.disabled = true;
        boton.textContent = 'Enviando…';
        try {
            const campos = Object.fromEntries(new FormData(formIncidente));
            delete campos.foto;
            if (posicion) Object.assign(campos, { latitud: posicion.lat, longitud: posicion.lng, precision: posicion.precision });
            const ok = await enviar(formIncidente.action, campos, archivo, mensaje);
            if (ok) formIncidente.reset();
        } catch {
            mostrar(mensaje, 'Sin conexión. Si hay peligro, llama al 911.', 'error');
        } finally {
            boton.disabled = false;
            boton.textContent = 'Enviar incidente';
        }
    });
}
