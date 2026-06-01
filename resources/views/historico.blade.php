<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico — SecuTrack PT</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #0f1419; color: #e6e6e6; height: 100vh; overflow: hidden; }
        header { background: linear-gradient(90deg, #1a2332, #0f1419); padding: 12px 20px; border-bottom: 1px solid #2a3548; display: flex; align-items: center; gap: 16px; }
        header h1 { font-size: 16px; font-weight: 600; }
        header a { color: #8aa; text-decoration: none; font-size: 13px; }
        header a:hover { color: #fff; }
        header .meta { margin-left: auto; font-size: 12px; color: #8aa; }
        header .meta strong { color: #fff; }
        main { display: grid; grid-template-columns: 1fr 320px; height: calc(100vh - 50px); }
        #map { height: 100%; }
        aside { background: #131a26; border-left: 1px solid #2a3548; overflow-y: auto; padding: 16px; }
        aside h2 { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #8aa; margin: 14px 0 8px; }
        .stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 14px; }
        .stat { background: #1a2332; padding: 10px; border-radius: 4px; }
        .stat .label { font-size: 10px; text-transform: uppercase; color: #678; letter-spacing: 0.5px; }
        .stat .value { font-size: 18px; font-weight: 700; color: #fff; margin-top: 4px; }
        .controles { background: #1a2332; padding: 12px; border-radius: 4px; margin-bottom: 14px; }
        .controles button { background: #3498db; color: white; border: none; padding: 8px 14px; border-radius: 3px; cursor: pointer; font-size: 12px; margin-right: 6px; }
        .controles button:hover { background: #2980b9; }
        .controles button.pause { background: #e67e22; }
        .controles label { font-size: 11px; color: #8aa; display: block; margin-top: 8px; }
        .controles input[type=range] { width: 100%; margin-top: 4px; }
        .evento-h { background: #1a2332; border-left: 3px solid #555; padding: 8px 10px; margin-bottom: 6px; border-radius: 3px; font-size: 11px; }
        .evento-h.critico { border-left-color: #e74c3c; }
        .evento-h.warning { border-left-color: #f39c12; }
        .evento-h .tipo { font-weight: 700; text-transform: uppercase; }
        .evento-h .ts { color: #678; font-family: monospace; }
        .empty-state { text-align: center; padding: 20px; color: #678; font-size: 12px; }
        .leaflet-container { background: #1a2332; }
    </style>
</head>
<body>
<header>
    <a href="/">← Dashboard</a>
    <h1 id="title">Histórico de recorrido</h1>
    <div class="meta" id="meta">Cargando…</div>
</header>
<main>
    <div id="map"></div>
    <aside>
        <div class="controles">
            <button id="btn-play">▶ Reproducir</button>
            <button id="btn-reset">⟲ Reiniciar</button>
            <label>Velocidad reproducción
                <input id="vel" type="range" min="1" max="50" value="10">
            </label>
        </div>
        <div class="stat-grid">
            <div class="stat"><div class="label">Puntos</div><div class="value" id="s-puntos">—</div></div>
            <div class="stat"><div class="label">Distancia</div><div class="value" id="s-distancia">—</div></div>
            <div class="stat"><div class="label">Eventos</div><div class="value" id="s-eventos">—</div></div>
            <div class="stat"><div class="label">Duración</div><div class="value" id="s-duracion">—</div></div>
        </div>
        <h2>Eventos del periodo</h2>
        <div id="eventos-lista"><div class="empty-state">—</div></div>
    </aside>
</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const oficialId = {{ $oficialId }};
const map = L.map('map').setView([14.6020, -90.5180], 13);
L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
    attribution: '© OSM © CARTO', maxZoom: 19,
}).addTo(map);

let datos = null;
let playerLayer = L.layerGroup().addTo(map);
let rutaLayer = L.layerGroup().addTo(map);
let playing = false;
let playerIdx = 0;
let playerTimer = null;

async function cargar() {
    const r = await fetch(`/api/oficiales/${oficialId}/historico`).then(r => r.json());
    datos = r;
    document.getElementById('title').textContent = `Histórico — ${r.oficial.codigo} ${r.oficial.nombre}`;
    document.getElementById('meta').innerHTML = `<strong>${r.oficial.rol}</strong> · ${new Date(r.desde).toLocaleString('es-GT')} → ${new Date(r.hasta).toLocaleString('es-GT')}`;
    document.getElementById('s-puntos').textContent = r.puntos.length;
    document.getElementById('s-distancia').textContent = r.distancia_km + ' km';
    document.getElementById('s-eventos').textContent = r.eventos.length;
    const ms = new Date(r.hasta) - new Date(r.desde);
    document.getElementById('s-duracion').textContent = Math.round(ms / 3600000 * 10) / 10 + ' h';

    if (r.puntos.length > 0) {
        const coords = r.puntos.map(p => [p.lat, p.lng]);
        L.polyline(coords, { color: '#3498db', weight: 3, opacity: 0.7 }).addTo(rutaLayer);
        L.circleMarker(coords[0], { color: '#2ecc71', radius: 6 }).bindPopup('Inicio').addTo(rutaLayer);
        L.circleMarker(coords[coords.length - 1], { color: '#e74c3c', radius: 6 }).bindPopup('Fin').addTo(rutaLayer);
        map.fitBounds(coords, { padding: [30, 30] });
    }

    const cont = document.getElementById('eventos-lista');
    if (r.eventos.length === 0) {
        cont.innerHTML = '<div class="empty-state">Sin eventos</div>';
    } else {
        cont.innerHTML = r.eventos.map(e => `
            <div class="evento-h ${e.severidad}">
                <div class="tipo">${e.tipo.replace(/_/g, ' ')}</div>
                <div class="ts">${e.created_at}</div>
                ${e.mensaje ? `<div style="margin-top:3px;color:#b0b8c4;">${e.mensaje}</div>` : ''}
            </div>
        `).join('');
    }
}

function tickPlayer() {
    if (!datos || !playing) return;
    if (playerIdx >= datos.puntos.length) {
        pausar();
        return;
    }
    playerLayer.clearLayers();
    const p = datos.puntos[playerIdx];
    L.circleMarker([p.lat, p.lng], { color: '#ffd166', fillColor: '#ffd166', fillOpacity: 1, radius: 9 })
        .bindPopup(`${p.capturado_at}<br>Velocidad: ${p.velocidad_kmh ?? '0'} km/h<br>Batería: ${p.bateria_pct ?? '—'}%`)
        .addTo(playerLayer);
    playerIdx++;
    const vel = parseInt(document.getElementById('vel').value);
    playerTimer = setTimeout(tickPlayer, Math.max(30, 1000 / vel));
}

function reproducir() {
    if (!datos || datos.puntos.length === 0) return;
    if (playerIdx >= datos.puntos.length) playerIdx = 0;
    playing = true;
    document.getElementById('btn-play').textContent = '⏸ Pausar';
    document.getElementById('btn-play').classList.add('pause');
    tickPlayer();
}

function pausar() {
    playing = false;
    if (playerTimer) clearTimeout(playerTimer);
    document.getElementById('btn-play').textContent = '▶ Reproducir';
    document.getElementById('btn-play').classList.remove('pause');
}

document.getElementById('btn-play').addEventListener('click', () => playing ? pausar() : reproducir());
document.getElementById('btn-reset').addEventListener('click', () => { pausar(); playerIdx = 0; playerLayer.clearLayers(); });

cargar();
</script>
</body>
</html>
