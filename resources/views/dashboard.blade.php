<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecuTrack PT — Centro de Monitoreo</title>

    {{-- ── Optimization: pre-warm DNS + TLS for tile server and CDN ─────── --}}
    <link rel="dns-prefetch" href="https://basemaps.cartocdn.com">
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://a.basemaps.cartocdn.com" crossorigin>
    <link rel="preconnect" href="https://b.basemaps.cartocdn.com" crossorigin>
    <link rel="preconnect" href="https://c.basemaps.cartocdn.com" crossorigin>
    <link rel="preconnect" href="https://d.basemaps.cartocdn.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>

    {{-- ── Leaflet 1.9.4 via jsdelivr (Cloudflare-backed, faster than unpkg) ── --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous" />

    {{-- Defer the JS so HTML parses first, map gets painted as soon as DOM is ready --}}
    <script defer src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #0f1419; color: #e6e6e6; height: 100vh; overflow: hidden; }
        header { background: linear-gradient(90deg, #1a2332, #0f1419); padding: 12px 20px; border-bottom: 1px solid #2a3548; display: flex; align-items: center; justify-content: space-between; }
        header h1 { font-size: 18px; font-weight: 600; letter-spacing: 0.5px; }
        header .badge { background: #c9302c; color: white; font-size: 11px; padding: 3px 8px; border-radius: 3px; margin-left: 10px; }
        header .stats { font-size: 13px; color: #8aa; }
        header .stats span { margin-left: 18px; }
        header .stats strong { color: #fff; }
        main { display: grid; grid-template-columns: 1fr 380px; height: calc(100vh - 50px); }
        #map { height: 100%; background: #1a2332; }
        aside { background: #131a26; border-left: 1px solid #2a3548; overflow-y: auto; padding: 16px; }
        aside h2 { font-size: 13px; text-transform: uppercase; letter-spacing: 1px; color: #8aa; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #2a3548; display: flex; justify-content: space-between; }
        aside h2 .count { background: #c9302c; color: white; font-size: 11px; padding: 2px 8px; border-radius: 10px; }
        .evento { background: #1a2332; border-left: 4px solid #444; padding: 12px; margin-bottom: 10px; border-radius: 4px; transition: transform 0.15s; cursor: pointer; }
        .evento:hover { transform: translateX(-4px); }
        .evento.critico { border-left-color: #e74c3c; background: #2a1518; animation: pulseCrit 2s infinite; }
        .evento.warning { border-left-color: #f39c12; }
        @keyframes pulseCrit { 0%,100% { box-shadow: 0 0 0 0 rgba(231,76,60,0.4); } 50% { box-shadow: 0 0 0 6px rgba(231,76,60,0); } }
        .evento .head { display: flex; justify-content: space-between; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
        .evento .head .tipo { font-weight: 700; }
        .evento.critico .head .tipo { color: #e74c3c; }
        .evento.warning .head .tipo { color: #f39c12; }
        .evento .head .ts { color: #678; }
        .evento .oficial { font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        .evento .mensaje { font-size: 12px; color: #b0b8c4; }
        .evento .acciones { display: flex; gap: 6px; margin-top: 8px; }
        .evento .acciones button { flex: 1; background: #3498db; color: white; border: none; padding: 6px; border-radius: 3px; font-size: 11px; cursor: pointer; }
        .evento .acciones button.atender { background: #27ae60; }
        .evento .acciones button:hover { filter: brightness(1.15); }
        .oficial-popup { font-size: 12px; }
        .oficial-popup b { font-size: 14px; color: #1a2332; }
        .oficial-popup a { display: inline-block; margin-top: 6px; background: #3498db; color: white; padding: 4px 10px; border-radius: 3px; text-decoration: none; font-size: 11px; }
        .leaflet-popup-content-wrapper { border-radius: 6px; }
        .ts-pill { background: rgba(0,0,0,0.05); padding: 2px 6px; border-radius: 3px; font-family: monospace; font-size: 11px; color: #1a2332; }
        .empty-state { text-align: center; padding: 40px 20px; color: #678; font-size: 13px; }
        .leyenda { position: absolute; bottom: 20px; left: 20px; background: rgba(19,26,38,0.95); padding: 12px 16px; border-radius: 6px; font-size: 11px; z-index: 500; border: 1px solid #2a3548; }
        .leyenda .row { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; }
        .leyenda .row:last-child { margin-bottom: 0; }
        .leyenda .dot { width: 10px; height: 10px; border-radius: 50%; }

        /* Spinner overlay while tiles paint first frame */
        #map-loading { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; z-index: 400; }
        #map-loading .spin { width: 32px; height: 32px; border: 3px solid rgba(255,255,255,0.15); border-top-color: #3498db; border-radius: 50%; animation: spin .9s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .ready #map-loading { display: none; }
    </style>
</head>
<body>
<header>
    <h1>🛡 SecuTrack PT <span class="badge">DEMO</span></h1>
    <div class="stats">
        <span>Oficiales activos: <strong id="stat-oficiales">—</strong></span>
        <span>En perímetro: <strong id="stat-dentro">—</strong></span>
        <span>Alertas críticas: <strong id="stat-criticas">—</strong></span>
        <span>Actualizado: <strong id="stat-update">—</strong></span>
    </div>
</header>
<main>
    <div id="map" style="position:relative;">
        <div id="map-loading"><div class="spin"></div></div>
        <div class="leyenda">
            <div class="row"><span class="dot" style="background:#2ecc71"></span> Oficial dentro de perímetro</div>
            <div class="row"><span class="dot" style="background:#e74c3c"></span> Oficial fuera de perímetro</div>
            <div class="row"><span class="dot" style="background:#3498db;border-radius:2px"></span> Punto de servicio</div>
        </div>
    </div>
    <aside>
        <h2>Eventos pendientes <span class="count" id="eventos-count">0</span></h2>
        <div id="eventos-lista"><div class="empty-state">Cargando…</div></div>
    </aside>
</main>

<script>
    // ── Kick off API fetches IMMEDIATELY (while Leaflet still loads in parallel) ──
    // The browser parses these promises while leaflet.js downloads -- saves ~500ms.
    const pPuntos    = fetch('/api/puntos-servicio').then(r => r.json()).catch(() => ({ puntos: [] }));
    const pGeocercas = fetch('/api/geocercas').then(r => r.json()).catch(() => ({ geocercas: [] }));
    const pOficiales = fetch('/api/oficiales/activos').then(r => r.json()).catch(() => ({ count: 0, oficiales: [] }));
    const pEventos   = fetch('/api/eventos/pendientes').then(r => r.json()).catch(() => ({ eventos: [] }));

    let map, capaOficiales, capaPuntos, capaGeocercas;
    const oficialesIdx = {};

    function initMap() {
        map = L.map('map', {
            // preferCanvas hace que vectores (geocercas, popups) rendericen MUCHO mas rapido
            preferCanvas: true,
            zoomControl: true,
            // No esperar zoom para empezar a pintar tiles
            zoomAnimation: true,
            fadeAnimation: false,
            markerZoomAnimation: false,
        }).setView([14.6020, -90.5180], 11);

        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            attribution: '© OSM © CARTO',
            maxZoom: 19,
            // Permite que el browser cachee los tiles entre sesiones
            crossOrigin: 'anonymous',
            // Subdominios para paralelizar descarga (HTTP/2 ya lo hace pero por compat)
            subdomains: 'abcd',
            // Mantener 1 buffer extra reduce flicker al panorear
            keepBuffer: 1,
            // No actualizar tiles durante zoom — los pinta al final
            updateWhenZooming: false,
            updateWhenIdle: true,
        }).addTo(map);

        capaOficiales = L.layerGroup().addTo(map);
        capaPuntos = L.layerGroup().addTo(map);
        capaGeocercas = L.layerGroup().addTo(map);

        // Cuando el primer tile pinta, sacamos el spinner
        map.once('load', () => document.body.classList.add('ready'));
        // Fallback por si load no dispara en algun browser
        setTimeout(() => document.body.classList.add('ready'), 1500);
    }

    async function renderPuntosYGeocercas() {
        const [pRes, gRes] = await Promise.all([pPuntos, pGeocercas]);
        capaPuntos.clearLayers();
        capaGeocercas.clearLayers();
        pRes.puntos.forEach(p => {
            L.marker([p.lat, p.lng], {
                icon: L.divIcon({ className: '', html: `<div style="background:#3498db;width:12px;height:12px;border:2px solid #fff;border-radius:2px;box-shadow:0 0 8px rgba(52,152,219,0.6);"></div>`, iconSize: [16, 16] }),
            }).bindPopup(`<b>${p.nombre}</b><br>${p.cliente_nombre}<br><small>${p.direccion}</small>`).addTo(capaPuntos);
        });
        gRes.geocercas.forEach(g => {
            if (g.vertices && g.vertices.length > 2) {
                L.polygon(g.vertices, { color: '#3498db', weight: 1, fillOpacity: 0.08 })
                    .bindPopup(`<b>${g.nombre}</b><br>Radio: ${g.radio_metros}m`)
                    .addTo(capaGeocercas);
            }
        });
    }

    async function renderOficiales(promesa) {
        const r = await promesa;
        capaOficiales.clearLayers();
        Object.keys(oficialesIdx).forEach(k => delete oficialesIdx[k]);
        let dentro = 0;
        r.oficiales.forEach(o => {
            if (!o.lat) return;
            const color = o.dentro_perimetro ? '#2ecc71' : '#e74c3c';
            if (o.dentro_perimetro) dentro++;
            const html = `<div style="background:${color};width:14px;height:14px;border:2px solid #fff;border-radius:50%;box-shadow:0 0 10px ${color};"></div>`;
            const m = L.marker([o.lat, o.lng], { icon: L.divIcon({ className: '', html, iconSize: [18,18] }) })
                .bindPopup(`
                    <div class="oficial-popup">
                        <b>${o.codigo} — ${o.nombres} ${o.apellidos}</b><br>
                        Rol: ${o.rol}<br>
                        Punto: ${o.punto_servicio_nombre}<br>
                        Batería: ${o.bateria_pct ?? '—'}% · Vel: ${o.velocidad_kmh ?? '0'} km/h<br>
                        <span class="ts-pill">${o.capturado_at}</span><br>
                        <a href="/historico/${o.id}" target="_blank">Ver histórico →</a>
                    </div>
                `).addTo(capaOficiales);
            oficialesIdx[o.id] = { marker: m, lat: o.lat, lng: o.lng, codigo: o.codigo };
        });
        document.getElementById('stat-oficiales').textContent = r.count ?? r.oficiales.length;
        document.getElementById('stat-dentro').textContent = dentro;
        document.getElementById('stat-update').textContent = new Date().toLocaleTimeString('es-GT');
    }

    async function renderEventos(promesa) {
        const r = await promesa;
        const cont = document.getElementById('eventos-lista');
        const criticos = r.eventos.filter(e => e.severidad === 'critico').length;
        document.getElementById('stat-criticas').textContent = criticos;
        document.getElementById('eventos-count').textContent = r.eventos.length;
        if (r.eventos.length === 0) {
            cont.innerHTML = '<div class="empty-state">Sin eventos pendientes ✓</div>';
            return;
        }
        cont.innerHTML = r.eventos.map(e => `
            <div class="evento ${e.severidad}" data-id="${e.id}" data-oficial="${e.oficial_id ?? ''}">
                <div class="head">
                    <span class="tipo">${e.tipo.replace(/_/g, ' ')}</span>
                    <span class="ts">${e.created_at}</span>
                </div>
                <div class="oficial">${e.oficial_codigo} — ${e.oficial_nombre}</div>
                <div class="mensaje">${e.mensaje ?? ''}</div>
                <div class="acciones">
                    <button class="ver" data-codigo="${e.oficial_codigo}">📍 Ver en mapa</button>
                    <button class="atender" data-id="${e.id}">✓ Atender</button>
                </div>
            </div>
        `).join('');

        cont.querySelectorAll('button.atender').forEach(b => {
            b.addEventListener('click', async (ev) => {
                ev.stopPropagation();
                const id = b.dataset.id;
                b.disabled = true; b.textContent = 'Atendiendo…';
                try {
                    const resp = await fetch(`/api/eventos/${id}/atender`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ resolucion: 'Atendido desde dashboard' }),
                    });
                    if (resp.ok) {
                        b.closest('.evento').style.opacity = 0.4;
                        setTimeout(() => renderEventos(fetch('/api/eventos/pendientes').then(r => r.json())), 600);
                    } else {
                        b.disabled = false; b.textContent = '✓ Atender';
                    }
                } catch { b.disabled = false; b.textContent = '✓ Atender'; }
            });
        });

        cont.querySelectorAll('button.ver').forEach(b => {
            b.addEventListener('click', (ev) => {
                ev.stopPropagation();
                const codigo = b.dataset.codigo;
                const oficial = Object.values(oficialesIdx).find(o => o.codigo === codigo);
                if (oficial) {
                    map.flyTo([oficial.lat, oficial.lng], 16, { duration: 0.6 });
                    oficial.marker.openPopup();
                }
            });
        });
    }

    // Espera a que (1) leaflet.js termine de descargar y (2) DOM listo
    document.addEventListener('DOMContentLoaded', () => {
        // Si leaflet.js aun no cargo (defer puede tardar un tick), reintentamos
        const tryInit = () => {
            if (typeof L === 'undefined') { return requestAnimationFrame(tryInit); }
            initMap();

            // El mapa ya pinto en pantalla. Ahora aplicamos los datos.
            // Las promesas YA estan resueltas (se dispararon arriba del script).
            renderPuntosYGeocercas();
            renderOficiales(pOficiales);
            renderEventos(pEventos);

            // Polling cada 5s para refrescar oficiales + eventos
            setInterval(() => {
                renderOficiales(fetch('/api/oficiales/activos').then(r => r.json()).catch(() => ({ count: 0, oficiales: [] })));
                renderEventos(fetch('/api/eventos/pendientes').then(r => r.json()).catch(() => ({ eventos: [] })));
            }, 5000);
        };
        tryInit();
    });
</script>
</body>
</html>
