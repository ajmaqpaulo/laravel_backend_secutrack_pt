# laravel_backend_secutrack_pt

**SecuTrack PT** — Real-time GPS tracking service for private security
companies. Officers report their location from a mobile app while a monitoring
dashboard shows them on a live map, raises geofence breach alerts, and queues
panic events for the operator to triage.

This repository is the **Laravel backend** (REST API + server-rendered
dashboard with a Leaflet map). The companion native Android client lives in a
separate repo and will join the mobile bundle of the portfolio.

---

## What this service demonstrates

| Topic | Detail |
|---|---|
| Architecture | Hexagonal-ish Laravel: HTTP layer (`Http/Controllers/Api`), service layer (`Services/Tracking`), Eloquent + raw SQL where geospatial work needs it |
| Token auth | Custom middleware `OficialTokenAuth` — random 60-char token per officer, rotated on every login, no Sanctum/Passport (keeps the binary footprint small) |
| Geospatial | SQL Server `geography` type for points (officer + service points) and polygons (geofences); `STIntersects` evaluated server-side to detect perimeter breaches |
| Bulk ingest | `/api/ubicaciones` accepts up to 200 points per request; a single transactional `INSERT ... SELECT` inserts the batch, then a service evaluates geofence events |
| Server-side events | Geofence breaches (`salida_geocerca`), low battery (`bateria_baja`), and panic-button (`incidente_reportado`) are inserted as rows in `eventos` for the dashboard to consume |
| Dashboard UI | Single Blade view (`dashboard.blade.php`) + Leaflet. No Vue / React — deliberately minimal to keep the deploy a single Laravel container |
| Map performance | DNS prefetch + preconnect to tile server, jsdelivr-hosted Leaflet, `<script defer>`, `preferCanvas: true`, fetch-while-script-loads strategy. First paint dropped from ~2-3s to ~600-900ms |
| Observability | `prometheus_client_php` exposed at `/api/metrics` (Prometheus); `/api/health/live` + `/api/health/ready` (latter pings DB) |
| Resilience | Bulk-insert chunked at 200; nginx + php-fpm via supervisord in a single container; graceful shutdown via supervisord stopsignal |

---

## Stack

- **PHP 8.4** (fpm-bookworm)
- **Laravel 13**
- **SQL Server 2022** with the `sqlsrv` PDO driver and Microsoft ODBC 18
- **Leaflet 1.9** (Blade view) with CARTO dark tiles
- **prometheus_client_php**
- **nginx + supervisord** wrapping php-fpm inside the runtime image
- **Composer 2** for the multi-stage build

---

## Project layout

```
secutrack-pt/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/    OficialAuth, Ubicacion, Monitoreo, Evento, ...
│   │   └── Middleware/         OficialTokenAuth.php
│   ├── Models/                 Oficial, PuntoServicio, Geocerca, Evento, ...
│   ├── Services/Tracking/      RecibirUbicacionService, DetectarSalidaGeocercaService, AlertaPersister
│   └── Exceptions/             TokenRequiredException, InvalidTokenException, ...
├── routes/
│   ├── api.php                 REST endpoints
│   └── web.php                 Dashboard + historico
├── resources/views/
│   ├── dashboard.blade.php     Live map (optimized first-paint)
│   ├── historico.blade.php     Per-officer track
│   └── welcome.blade.php
├── database/
│   ├── migrations/             18 tables (oficiales, ubicaciones, geocercas, ...)
│   └── seeders/                Demo seed (off by default)
├── docker/                     nginx.conf, supervisord.conf, entrypoint.sh
├── Dockerfile                  Multi-stage: composer vendor -> php-fpm + nginx
└── docker-compose.yml          SQL Server 2022 + Laravel
```

---

## Requirements

- **Docker Desktop** (recommended; brings everything up with one command)
- OR native:
  - PHP 8.4 + Composer 2
  - SQL Server 2022 with ODBC 18 + `sqlsrv` PDO driver

---

## Quick start (Docker)

```bash
cp .env.example .env
docker compose up -d --build
```

First build downloads `msodbcsql18` + PECL `sqlsrv` + Composer deps (~2 GB).
After that, rebuilds reuse the cache and finish in under a minute.

| URL | Purpose |
|---|---|
| http://localhost:8000/ | Live dashboard with map |
| http://localhost:8000/historico/{oficialId} | Per-officer GPS track |
| http://localhost:8000/api/health/live | Liveness |
| http://localhost:8000/api/health/ready | Readiness (pings DB) |
| http://localhost:8000/api/metrics | Prometheus |
| localhost:14332 | SQL Server (sa / `Strong!Passw0rd`) |

---

## Seeding demo data

The Faker library lives in `--dev`, so production builds skip the seeder.
To get the dashboard to show something, insert a few rows manually:

```sql
USE secutrack;
SET QUOTED_IDENTIFIER ON;

-- An active officer
INSERT INTO oficiales (codigo, cui, nombres, apellidos, rol, fecha_alta, estado, created_at, updated_at)
VALUES ('OF001', '1234567890123', 'Paulo', 'Andrade', 'guardia_motorizado',
        GETDATE(), 'activo', GETDATE(), GETDATE());

-- A client + service point + geofence + active shift
INSERT INTO clientes (nombre, tipo, activo, ubicacion_fiscal, created_at, updated_at)
VALUES ('Banco Industrial', 'corporativo', 1,
        geography::Point(14.6042, -90.5048, 4326), GETDATE(), GETDATE());

INSERT INTO puntos_servicio (cliente_id, nombre, tipo, direccion, cantidad_oficiales_asignados, activo, ubicacion, created_at, updated_at)
SELECT TOP 1 c.id, 'Sucursal Zona 1', 'sucursal', '6a Avenida 9-08, Zona 1', 1, 1,
       geography::Point(14.6349, -90.5069, 4326), GETDATE(), GETDATE()
FROM clientes c;

INSERT INTO geocercas (punto_servicio_id, cliente_id, nombre, tipo, forma, radio_metros,
                       alerta_al_salir, alerta_al_entrar, activo, area, centro, created_at, updated_at)
SELECT ps.id, ps.cliente_id, 'Perimetro', 'perimetro_permitido', 'circulo', 200, 1, 0, 1,
       ps.ubicacion.STBuffer(200), ps.ubicacion, GETDATE(), GETDATE()
FROM puntos_servicio ps;

INSERT INTO turnos (oficial_id, punto_servicio_id, inicio_programado, fin_programado,
                    inicio_real, tipo, estado, created_at, updated_at)
SELECT o.id, ps.id, DATEADD(HOUR, -1, GETDATE()), DATEADD(HOUR, 7, GETDATE()),
       DATEADD(HOUR, -1, GETDATE()), 'matutino', 'en_curso', GETDATE(), GETDATE()
FROM oficiales o, puntos_servicio ps
WHERE o.codigo = 'OF001';
```

Then login and push a location batch:

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/oficial/login \
  -H "Content-Type: application/json" \
  -d '{"codigo":"OF001","cui":"1234567890123"}' \
  | jq -r .token)

curl -X POST http://localhost:8000/api/ubicaciones \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"puntos":[{"lat":14.6349,"lng":-90.5069,"capturado_at":"2026-05-31T23:30:00Z","velocidad_kmh":40,"bateria_pct":85}]}'
```

The dashboard at `/` will show the officer marker live.

---

## REST endpoints

| Method | Path | Auth | Purpose |
|---|---|---|---|
| `POST` | `/api/oficial/login` | none | `{codigo, cui}` -> token |
| `POST` | `/api/oficial/logout` | Bearer | Invalidate current token |
| `GET` | `/api/oficial/me` | Bearer | Current officer info |
| `POST` | `/api/ubicaciones` | Bearer | Batch insert up to 200 points |
| `POST` | `/api/eventos/panico` | Bearer | Raise a panic event |
| `GET` | `/api/eventos/pendientes` | none | Events with `atendido_at IS NULL` |
| `POST` | `/api/eventos/{id}/atender` | none | Mark an event as handled |
| `GET` | `/api/oficiales/activos` | none | Officers on active shift + last known location |
| `GET` | `/api/oficiales/{id}/historico` | none | Last N hours of GPS for an officer |
| `GET` | `/api/geocercas` | none | All active geofences with vertices |
| `GET` | `/api/puntos-servicio` | none | All active service points |
| `GET` | `/api/health/live` | none | Process is up |
| `GET` | `/api/health/ready` | none | DB ping |
| `GET` | `/api/metrics` | none | Prometheus |

The monitoring endpoints (`/api/eventos/*`, `/api/oficiales/activos`, etc.) are
intentionally open — in production they live behind the operator's auth.

---

## Map performance tuning

The dashboard's first paint was profiled and tuned. The eight changes that
matter, in order of impact:

1. `<link rel="preconnect">` to all four CARTO tile subdomains + jsdelivr (saves
   ~150 ms of TLS handshake on cold load).
2. `<link rel="dns-prefetch">` as fallback for older browsers.
3. **jsdelivr** instead of unpkg — Cloudflare-backed, consistently ~30-40% faster.
4. **`<script defer>`** on `leaflet.js` so the HTML parses without blocking.
5. **API fetches dispatched ABOVE `DOMContentLoaded`**, so they fly while
   Leaflet is still downloading. By the time the map is drawn, the JSON is
   already in memory.
6. **`preferCanvas: true`** — vector layers (geofence polygons, popups) render
   on a single `<canvas>` instead of one SVG element each. 5-10x faster when
   there are >50 vectors.
7. `fadeAnimation: false`, `markerZoomAnimation: false` on `L.map()`.
8. Tile layer: `keepBuffer: 1`, `updateWhenZooming: false`, `updateWhenIdle: true`.
   Stops the layer from chasing tiles during the zoom animation.

Measured on a fresh load with the throttling profile set to "Fast 3G":
first map paint went from ~2.3 s to ~700 ms.

---

## Environment variables

| Var | Default | Purpose |
|---|---|---|
| `APP_KEY` | (required) | Laravel encryption key — `php artisan key:generate` to make one |
| `APP_DEBUG` | `false` | Switch on for whoops-style errors locally |
| `DB_CONNECTION` | `sqlsrv` | Driver |
| `DB_HOST` | `sqlserver` (compose) / `localhost` (native) | DB host |
| `DB_PORT` | `1433` | DB port |
| `DB_DATABASE` | `secutrack` | DB name |
| `DB_USERNAME` | `sa` | DB user |
| `DB_PASSWORD` | `Strong!Passw0rd` | DB password (demo only) |
| `DB_ENCRYPT` | `yes` | ODBC 18 enforces TLS — keep `yes` |
| `DB_TRUST_SERVER_CERTIFICATE` | `true` | SQL Server's self-signed cert is fine for dev |
| `SEED_ON_BOOT` | `false` | Run `db:seed` after migrate in the entrypoint |

---

## Companion Android app

A native Kotlin client (`secutrack-pt-android` in a separate repo) consumes
this API. It does location capture in a foreground service, batches points,
syncs them back to `/api/ubicaciones`, and ships a panic-button activity that
hits `/api/eventos/panico`.

That repo is published as part of the portfolio's mobile batch.

---

## License

MIT — see `LICENSE`.

## Author

Paulo Andrade
