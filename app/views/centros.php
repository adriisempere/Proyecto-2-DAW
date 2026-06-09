<?php
/**
 * Vista de Centros de Reciclaje — GreenPoints
 * ---------------------------------------------------------------
 * Listado, búsqueda y MAPA INTERACTIVO de centros de reciclaje.
 *
 * Módulo de geolocalización (ampliación):
 *   - Mapa Leaflet (OpenStreetMap) con un marcador por centro.
 *   - Botón "Centros cercanos": usa la geolocalización del navegador
 *     y calcula la distancia (fórmula de Haversine) a cada centro.
 *   - Los administradores pueden crear/editar centros y obtener las
 *     coordenadas automáticamente (Nominatim) desde el formulario.
 * ---------------------------------------------------------------
 */
$pageTitle = "Centros de Reciclaje | GreenPoints";
include __DIR__ . "/partials/header.php";

$esAdmin = (($_SESSION["usuario_rol"] ?? "") === "admin");
?>

<!-- Leaflet (OpenStreetMap) — librería de mapas open source, sin clave de API -->
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
      crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""></script>

<style>
/* ── Hero de la página ──────────────────────────────────────── */
.page-hero {
    background: linear-gradient(135deg, #064e3b 0%, #065f46 40%, #0d9488 100%);
    padding: 3.5rem 0 5rem;
    position: relative;
    overflow: hidden;
}
.page-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
        radial-gradient(ellipse at 20% 50%, rgba(52,211,153,.18) 0%, transparent 55%),
        radial-gradient(ellipse at 80% 20%, rgba(13,148,136,.18) 0%, transparent 55%);
    pointer-events: none;
}
.page-hero-content { position: relative; z-index: 2; }
.page-hero-wave { position: absolute; bottom: -1px; left: 0; right: 0; line-height: 0; }
.page-hero-wave svg { display: block; width: 100%; }

/* ── Mapa interactivo ──────────────────────────────────────── */
.map-shell {
    background: rgba(255,255,255,.92);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,.7);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(6,78,59,.1);
}
#centrosMap {
    width: 100%;
    height: 440px;
    z-index: 1; /* por debajo del navbar y modales de Bootstrap */
}
.map-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .6rem;
    padding: .85rem 1.1rem;
    border-bottom: 1px solid rgba(6,78,59,.08);
    background: rgba(240,253,244,.7);
}
.map-toolbar .map-title {
    font-weight: 700; color: #065f46; font-size: .95rem;
    display: flex; align-items: center; gap: .45rem; margin: 0;
}
.btn-geo {
    background: linear-gradient(135deg, #22c55e, #0d9488);
    border: none; color: #fff; border-radius: 50px;
    padding: .5rem 1.1rem; font-weight: 600; font-size: .85rem;
    cursor: pointer; transition: all .25s ease;
    display: inline-flex; align-items: center; gap: .4rem;
}
.btn-geo:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(34,197,94,.4); }
.btn-geo:disabled { opacity: .6; cursor: not-allowed; transform: none; }
.btn-geo-outline {
    background: #fff; color: #059669; border: 1px solid rgba(34,197,94,.4);
    border-radius: 50px; padding: .5rem 1.1rem; font-weight: 600; font-size: .85rem;
    cursor: pointer; transition: all .25s ease;
    display: inline-flex; align-items: center; gap: .4rem;
}
.btn-geo-outline:hover { background: rgba(34,197,94,.08); }

/* Marcador personalizado (pin verde con icono de reciclaje) */
.gp-pin {
    width: 34px; height: 34px;
    background: linear-gradient(135deg, #22c55e, #0d9488);
    border: 3px solid #fff;
    border-radius: 50% 50% 50% 0;
    transform: rotate(-45deg);
    box-shadow: 0 4px 10px rgba(0,0,0,.3);
    display: flex; align-items: center; justify-content: center;
}
.gp-pin i { transform: rotate(45deg); color: #fff; font-size: 1rem; }
.gp-pin-user {
    width: 22px; height: 22px; background: #2563eb;
    border: 3px solid #fff; border-radius: 50%;
    box-shadow: 0 0 0 4px rgba(37,99,235,.25);
}
.leaflet-popup-content { font-family: 'Poppins', sans-serif; }
.popup-title { font-weight: 700; color: #065f46; font-size: .95rem; margin-bottom: .15rem; }
.popup-addr  { color: #6b7280; font-size: .8rem; margin-bottom: .4rem; }
.popup-link  { font-size: .8rem; font-weight: 600; color: #059669; text-decoration: none; }
.popup-link:hover { text-decoration: underline; }

/* ── Barra de búsqueda con efecto vidrio ──────────────────── */
.search-glass-wrap {
    background: rgba(255,255,255,.92);
    backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(255,255,255,.8); border-radius: 16px;
    padding: .5rem .6rem .5rem 1.2rem;
    display: flex; align-items: center; gap: .6rem;
    box-shadow: 0 8px 32px rgba(6,78,59,.1); transition: box-shadow .25s ease;
}
.search-glass-wrap:focus-within { box-shadow: 0 8px 32px rgba(6,78,59,.18), 0 0 0 3px rgba(5,150,105,.12); }
.search-glass-icon { color: #059669; font-size: 1.1rem; flex-shrink: 0; }
.search-glass-input {
    flex: 1; background: transparent; border: none; outline: none;
    font-size: .92rem; font-family: 'Poppins', sans-serif; color: #1f2937; min-width: 0;
}
.search-glass-input::placeholder { color: #9ca3af; }

/* ── Tarjetas de centro ──────────────────────────────────────── */
.centro-card {
    background: rgba(255,255,255,.92);
    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,.7); border-radius: 20px;
    overflow: hidden; box-shadow: 0 4px 20px rgba(6,78,59,.07);
    transition: all .35s cubic-bezier(.175,.885,.32,1.275); position: relative;
}
.centro-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, #22c55e, #0d9488); border-radius: 20px 20px 0 0;
}
.centro-card:hover {
    transform: translateY(-8px); box-shadow: 0 20px 50px rgba(6,78,59,.16);
    border-color: rgba(34,197,94,.25);
}
.centro-icon-box {
    width: 50px; height: 50px;
    background: linear-gradient(135deg, rgba(34,197,94,.15), rgba(13,148,136,.15));
    border: 1px solid rgba(34,197,94,.2); border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem; color: #059669; flex-shrink: 0; transition: all .3s ease;
}
.centro-card:hover .centro-icon-box {
    background: linear-gradient(135deg, #22c55e, #0d9488); color: #fff;
    border-color: transparent; box-shadow: 0 6px 18px rgba(34,197,94,.35);
}
.material-badge {
    display: inline-flex; align-items: center; gap: .25rem;
    padding: .25rem .65rem; border-radius: 50px; font-size: .72rem; font-weight: 600;
    background: rgba(34,197,94,.1); color: #059669; border: 1px solid rgba(34,197,94,.22);
}
.centro-schedule {
    display: flex; align-items: center; gap: .4rem; font-size: .8rem; color: #6b7280;
    padding: .5rem .75rem; background: rgba(240,253,244,.8);
    border-radius: 8px; border: 1px solid rgba(209,250,229,.8);
}
.distance-badge {
    display: inline-flex; align-items: center; gap: .3rem;
    background: rgba(37,99,235,.1); color: #2563eb; border: 1px solid rgba(37,99,235,.2);
    border-radius: 50px; padding: .2rem .6rem; font-size: .72rem; font-weight: 700;
}
.centro-actions { display: flex; gap: .4rem; }
.btn-icon {
    width: 32px; height: 32px; border-radius: 9px; border: 1px solid #e5e7eb;
    background: #fff; display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .2s ease; font-size: .85rem; color: #6b7280;
}
.btn-icon:hover { background: #f0fdf4; color: #059669; border-color: rgba(34,197,94,.3); }
.btn-icon.danger:hover { background: #fef2f2; color: #dc2626; border-color: rgba(220,38,38,.3); }
.btn-map-locate {
    background: transparent; border: none; color: #059669; cursor: pointer;
    font-size: .78rem; font-weight: 600; padding: 0; display: inline-flex;
    align-items: center; gap: .3rem;
}
.btn-map-locate:hover { text-decoration: underline; }

/* ── Estados vacío / carga (esqueleto) ────────────────────── */
.skeleton-card {
    background: rgba(255,255,255,.85); border-radius: 20px; overflow: hidden;
    padding: 1.5rem; border: 1px solid rgba(255,255,255,.6);
}
.skeleton-line {
    background: linear-gradient(90deg, #f0fdf4 25%, #dcfce7 50%, #f0fdf4 75%);
    background-size: 200% 100%; animation: shimmer 1.6s infinite; border-radius: 6px;
}
@keyframes shimmer { to { background-position: -200% 0; } }

/* ── Botones de administración ─────────────────────────────── */
.btn-add-centro {
    background: linear-gradient(135deg, #22c55e, #0d9488); border: none; color: #fff;
    border-radius: 50px; padding: .6rem 1.4rem; font-weight: 700; font-size: .9rem;
    box-shadow: 0 4px 16px rgba(34,197,94,.35); transition: all .3s ease; cursor: pointer;
    display: inline-flex; align-items: center; gap: .4rem;
}
.btn-add-centro:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(34,197,94,.5); }

.coord-pill {
    display: inline-flex; align-items: center; gap: .4rem;
    background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;
    border-radius: 10px; padding: .5rem .75rem; font-size: .82rem; font-weight: 600;
    font-family: 'Courier New', monospace;
}
.coord-pill.empty { background: #fff7ed; border-color: #fed7aa; color: #9a3412; font-family: 'Poppins', sans-serif; }

/* ── Diseño adaptable (responsive) ─────────────────────────── */
@media (max-width: 575.98px) {
    .page-hero { padding: 2.5rem 0 4rem; }
    .search-glass-wrap { border-radius: 12px; }
    #centrosMap { height: 320px; }
    .map-toolbar { flex-direction: column; align-items: stretch; }
}
</style>

<!-- ── Hero de la página ─────────────────────────────────────────────── -->
<section class="page-hero">
    <div class="container page-hero-content">
        <div class="row align-items-center gy-4">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span style="background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:50px;padding:.25rem .85rem;font-size:.78rem;font-weight:600;color:rgba(255,255,255,.9);letter-spacing:.06em;">
                        <i class="bi bi-geo-alt me-1"></i>PUNTOS DE RECICLAJE
                    </span>
                </div>
                <h1 class="fw-800 text-white mb-2" style="font-size:clamp(1.8rem,4vw,3rem);font-weight:800;">
                    Centros de Reciclaje
                </h1>
                <p class="mb-0" style="color:rgba(255,255,255,.72);font-size:.95rem;max-width:500px;">
                    Localiza en el mapa el punto de reciclaje más cercano. Deposita
                    tus residuos y acumula puntos por cada visita.
                </p>
            </div>
            <?php if ($esAdmin): ?>
            <div class="col-lg-5 text-lg-end">
                <button class="btn-add-centro" id="btnNuevoCentro">
                    <i class="bi bi-plus-circle-fill"></i>Nuevo Centro
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="page-hero-wave">
        <svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
            <path d="M0,30 C240,60 480,0 720,30 C960,60 1200,0 1440,30 L1440,60 L0,60 Z" fill="#f0fdf4"/>
        </svg>
    </div>
</section>

<!-- ── Contenido principal ──────────────────────────────────────────── -->
<div class="container py-5" style="margin-top:-1px;">

    <!-- Mapa interactivo -->
    <div class="map-shell mb-4">
        <div class="map-toolbar">
            <h2 class="map-title"><i class="bi bi-map-fill text-success"></i>Mapa de centros</h2>
            <div class="ms-auto d-flex gap-2 flex-wrap">
                <button class="btn-geo" id="btnNearby">
                    <i class="bi bi-crosshair"></i>Centros cercanos
                </button>
                <button class="btn-geo-outline d-none" id="btnShowAll">
                    <i class="bi bi-globe-europe-africa"></i>Ver todos
                </button>
            </div>
        </div>
        <div id="centrosMap"></div>
    </div>

    <!-- Barra de búsqueda en vivo -->
    <div class="mb-4">
        <div class="search-glass-wrap">
            <i class="bi bi-search search-glass-icon"></i>
            <input type="text" class="search-glass-input" id="searchInput"
                   placeholder="Buscar por nombre, dirección, localidad o tipo de residuo…"
                   autocomplete="off">
        </div>
    </div>

    <!-- Alerta de retroalimentación -->
    <div id="feedbackAlert" class="alert d-none mb-3" role="alert"></div>

    <!-- Cuadrícula de tarjetas de centros -->
    <div id="centrosList" class="row g-4"></div>

</div>

<?php if ($esAdmin): ?>
<!-- ── Admin: Modal para crear / editar centro ────────────────── -->
<div class="modal fade" id="centroModal" tabindex="-1" aria-labelledby="centroModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0" style="border-radius:20px;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,.2);">
            <div class="modal-header border-0 text-white" style="background:linear-gradient(135deg,#065f46,#0d9488);padding:1.5rem 1.75rem;">
                <h5 class="modal-title fw-bold" id="centroModalLabel">
                    <i class="bi bi-geo-alt me-2"></i>Nuevo Centro de Reciclaje
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" style="background:#f0fdf4;">
                <div id="modalAlert" class="alert d-none mb-3" role="alert"></div>
                <form id="centroForm" novalidate>
                    <?php
                    require_once __DIR__ . "/../helpers/CsrfHelper.php";
                    echo CsrfHelper::getTokenField();
                    ?>
                    <input type="hidden" name="id" value="">
                    <input type="hidden" name="latitud" value="">
                    <input type="hidden" name="longitud" value="">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" style="color:#374151;">Nombre del centro</label>
                            <input type="text" class="form-control" name="nombre" placeholder="Ej: Punto Limpio Chamberí" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" style="color:#374151;">Dirección (calle y número)</label>
                            <input type="text" class="form-control" name="direccion" placeholder="Ej: Calle de Vallehermoso 91" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small" style="color:#374151;">Localidad</label>
                            <input type="text" class="form-control" name="localidad" placeholder="Ej: Madrid" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" style="color:#374151;">Provincia</label>
                            <input type="text" class="form-control" name="provincia" placeholder="Ej: Madrid" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small" style="color:#374151;">Código postal</label>
                            <input type="text" class="form-control" name="codigo_postal" placeholder="Ej: 28015" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" style="color:#374151;">País</label>
                            <input type="text" class="form-control" name="pais" value="España" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" style="color:#374151;">Tipos de residuos</label>
                            <input type="text" class="form-control" name="tipos_residuos" placeholder="Ej: Plástico, Papel, Vidrio" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" style="color:#374151;">Horario de atención</label>
                            <input type="text" class="form-control" name="horario" placeholder="Ej: L-V 09:00-18:00" required
                                   style="border-radius:10px;border-color:#d1fae5;background:#fff;">
                            <div class="invalid-feedback">Campo obligatorio.</div>
                        </div>

                        <!-- Geocodificación -->
                        <div class="col-12">
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                <button type="button" class="btn-geo" id="btnGeocode">
                                    <i class="bi bi-pin-map-fill"></i>Obtener coordenadas
                                </button>
                                <span id="coordDisplay" class="coord-pill empty">
                                    <i class="bi bi-exclamation-circle"></i>Sin coordenadas
                                </span>
                            </div>
                            <small class="text-muted d-block mt-2">
                                Pulsa "Obtener coordenadas" para localizar la dirección en el mapa
                                mediante OpenStreetMap (Nominatim).
                            </small>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0" style="background:#f0fdf4;padding:1rem 1.75rem 1.5rem;">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal" style="font-weight:600;">Cancelar</button>
                <button type="button" class="btn-add-centro" id="saveCentroBtn">
                    <i class="bi bi-check-lg"></i>Guardar Centro
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Referencias y estado ──────────────────────────────────────
    const list          = document.getElementById('centrosList');
    const searchInput    = document.getElementById('searchInput');
    const feedbackAlert  = document.getElementById('feedbackAlert');
    const isAdmin        = <?= $esAdmin ? 'true' : 'false' ?>;

    const MADRID = [40.4168, -3.7038]; // centro por defecto del mapa
    let allCentros = [];   // todos los centros recibidos de la API
    let viewCentros = [];  // los que se están mostrando (filtrados/ordenados)
    let userPos = null;    // posición del usuario {lat, lng} si la concede

    // ── Utilidades ────────────────────────────────────────────────
    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    function showFeedback(msg, type = 'success') {
        feedbackAlert.className = `alert alert-${type} animate__animated animate__fadeIn`;
        feedbackAlert.innerHTML =
            `<i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}-fill me-2"></i>${msg}`;
        setTimeout(() => feedbackAlert.classList.add('d-none'), 4500);
    }

    // Dirección legible a partir de los campos estructurados
    function direccionCompleta(c) {
        return [c.direccion, [c.codigo_postal, c.localidad].filter(Boolean).join(' '), c.provincia]
            .filter(p => p && String(p).trim() !== '').join(', ');
    }

    // Fórmula de Haversine: distancia en km entre dos puntos (lat/lng)
    function haversineKm(lat1, lng1, lat2, lng2) {
        const R = 6371; // radio de la Tierra en km
        const toRad = d => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 +
                  Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function tieneCoords(c) {
        return c.latitud !== null && c.longitud !== null &&
               !isNaN(c.latitud) && !isNaN(c.longitud);
    }

    // ── Mapa Leaflet ──────────────────────────────────────────────
    const map = L.map('centrosMap', { scrollWheelZoom: false }).setView(MADRID, 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    const pinIcon = L.divIcon({
        className: '', html: '<div class="gp-pin"><i class="bi bi-recycle"></i></div>',
        iconSize: [34, 34], iconAnchor: [17, 34], popupAnchor: [0, -34]
    });
    const userIcon = L.divIcon({
        className: '', html: '<div class="gp-pin-user"></div>',
        iconSize: [22, 22], iconAnchor: [11, 11]
    });

    let markers = {};   // id de centro → marcador Leaflet
    let userMarker = null;

    function pintarMarcadores(centros) {
        Object.values(markers).forEach(m => map.removeLayer(m));
        markers = {};
        const conCoords = centros.filter(tieneCoords);

        conCoords.forEach(c => {
            const destino = `${c.latitud},${c.longitud}`;
            const html = `
                <div class="popup-title">${esc(c.nombre)}</div>
                <div class="popup-addr"><i class="bi bi-geo-alt"></i> ${esc(direccionCompleta(c))}</div>
                <div class="popup-addr"><i class="bi bi-clock"></i> ${esc(c.horario)}</div>
                <a class="popup-link" target="_blank" rel="noopener"
                   href="https://www.google.com/maps/dir/?api=1&destination=${destino}">
                   <i class="bi bi-signpost-2"></i> Cómo llegar</a>`;
            markers[c.id] = L.marker([c.latitud, c.longitud], { icon: pinIcon })
                .addTo(map).bindPopup(html);
        });

        // Ajustar la vista a todos los marcadores disponibles
        if (conCoords.length > 0) {
            const grupo = L.featureGroup(Object.values(markers));
            map.fitBounds(grupo.getBounds().pad(0.2), { maxZoom: 14 });
        } else {
            map.setView(MADRID, 12);
        }
    }

    // Centra el mapa en un centro y abre su popup (desde la tarjeta)
    function localizarEnMapa(id) {
        const m = markers[id];
        if (!m) {
            showFeedback('Este centro todavía no tiene coordenadas asignadas.', 'warning');
            return;
        }
        document.getElementById('centrosMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
        map.setView(m.getLatLng(), 16, { animate: true });
        m.openPopup();
    }
    // Manejadores de acciones de admin, asignados dentro del bloque if(isAdmin).
    let onEditCentro = null;
    let onDeleteCentro = null;

    // Delegación de eventos en las tarjetas: ningún dato se serializa dentro del
    // HTML (solo el id numérico en data-id), evitando cualquier inyección/XSS.
    list.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const centro = allCentros.find(c => String(c.id) === btn.dataset.id);
        if (!centro) return;
        const action = btn.dataset.action;
        if (action === 'locate') localizarEnMapa(centro.id);
        else if (action === 'edit'   && onEditCentro)   onEditCentro(centro);
        else if (action === 'delete' && onDeleteCentro) onDeleteCentro(centro);
    });

    // ── Render de tarjetas ────────────────────────────────────────
    function renderCentros(data) {
        viewCentros = data;
        if (data.length === 0) {
            list.innerHTML = `
                <div class="col-12 text-center py-5">
                    <div style="font-size:3rem;margin-bottom:1rem;">🗺️</div>
                    <p class="text-muted">No se encontraron centros.</p>
                </div>`;
            return;
        }

        list.innerHTML = data.map((c, idx) => {
            const badges = esc(c.tipos_residuos).split(',').map(t =>
                `<span class="material-badge"><i class="bi bi-recycle"></i>${t.trim()}</span>`
            ).join('');

            const dist = (c._dist != null)
                ? `<span class="distance-badge"><i class="bi bi-geo"></i>${c._dist.toFixed(1)} km</span>` : '';

            const verMapa = tieneCoords(c)
                ? `<button class="btn-map-locate" data-action="locate" data-id="${c.id}">
                       <i class="bi bi-pin-map"></i>Ver en mapa</button>` : '';

            const adminBtns = isAdmin ? `
                <div class="centro-actions">
                    <button class="btn-icon" title="Editar" data-action="edit" data-id="${c.id}">
                        <i class="bi bi-pencil"></i></button>
                    <button class="btn-icon danger" title="Eliminar" data-action="delete" data-id="${c.id}">
                        <i class="bi bi-trash"></i></button>
                </div>` : '';

            return `
                <div class="col-md-6 col-lg-4">
                    <div class="centro-card h-100 animate-fade-in-up" style="animation-delay:${idx * 0.06}s">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div class="centro-icon-box"><i class="bi bi-recycle"></i></div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <h6 class="fw-bold mb-1 text-truncate" title="${esc(c.nombre)}">${esc(c.nombre)}</h6>
                                        ${adminBtns}
                                    </div>
                                    <small class="text-muted d-flex align-items-start gap-1">
                                        <i class="bi bi-geo-alt text-success mt-1"></i>
                                        <span>${esc(direccionCompleta(c))}</span>
                                    </small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mb-3">${badges}</div>
                            <div class="centro-schedule mb-2">
                                <i class="bi bi-clock-fill text-success"></i>
                                <span>${esc(c.horario)}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                ${verMapa || '<span></span>'}
                                ${dist}
                            </div>
                        </div>
                    </div>
                </div>`;
        }).join('');
    }

    // ── Búsqueda en vivo ──────────────────────────────────────────
    function filtrarActual() {
        const q = searchInput.value.toLowerCase().trim();
        let base = allCentros.slice();
        if (userPos) {
            base.forEach(c => {
                c._dist = tieneCoords(c)
                    ? haversineKm(userPos.lat, userPos.lng, c.latitud, c.longitud) : null;
            });
            base.sort((a, b) => (a._dist ?? 1e9) - (b._dist ?? 1e9));
        }
        if (q !== '') {
            base = base.filter(c =>
                (c.nombre || '').toLowerCase().includes(q) ||
                (c.direccion || '').toLowerCase().includes(q) ||
                (c.localidad || '').toLowerCase().includes(q) ||
                (c.provincia || '').toLowerCase().includes(q) ||
                (c.tipos_residuos || '').toLowerCase().includes(q)
            );
        }
        renderCentros(base);
    }
    searchInput.addEventListener('input', filtrarActual);

    // ── Centros cercanos (geolocalización del navegador) ──────────
    const btnNearby  = document.getElementById('btnNearby');
    const btnShowAll = document.getElementById('btnShowAll');

    btnNearby.addEventListener('click', function () {
        if (!navigator.geolocation) {
            showFeedback('Tu navegador no soporta geolocalización.', 'warning');
            return;
        }
        btnNearby.disabled = true;
        btnNearby.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Localizando…';

        navigator.geolocation.getCurrentPosition(
            pos => {
                userPos = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                if (userMarker) map.removeLayer(userMarker);
                userMarker = L.marker([userPos.lat, userPos.lng], { icon: userIcon })
                    .addTo(map).bindPopup('<b>Tu ubicación</b>');
                map.setView([userPos.lat, userPos.lng], 13);

                filtrarActual();
                btnNearby.disabled = false;
                btnNearby.innerHTML = '<i class="bi bi-crosshair"></i>Centros cercanos';
                btnShowAll.classList.remove('d-none');

                const masCercano = viewCentros.find(c => c._dist != null);
                showFeedback(masCercano
                    ? `Centro más cercano: ${esc(masCercano.nombre)} (${masCercano._dist.toFixed(1)} km).`
                    : 'Ubicación obtenida. No hay centros con coordenadas todavía.');
            },
            err => {
                btnNearby.disabled = false;
                btnNearby.innerHTML = '<i class="bi bi-crosshair"></i>Centros cercanos';
                showFeedback('No se pudo obtener tu ubicación. Revisa los permisos del navegador.', 'warning');
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    btnShowAll.addEventListener('click', function () {
        userPos = null;
        allCentros.forEach(c => delete c._dist);
        if (userMarker) { map.removeLayer(userMarker); userMarker = null; }
        searchInput.value = '';
        renderCentros(allCentros);
        pintarMarcadores(allCentros);
        btnShowAll.classList.add('d-none');
    });

    // ── Esqueleto de carga ────────────────────────────────────────
    list.innerHTML = `
        <div class="col-12"><div class="row g-4">
            ${[1,2,3].map(() => `
                <div class="col-md-6 col-lg-4"><div class="skeleton-card">
                    <div class="d-flex gap-3 mb-3">
                        <div class="skeleton-line" style="width:50px;height:50px;border-radius:14px;flex-shrink:0;"></div>
                        <div class="flex-grow-1">
                            <div class="skeleton-line mb-2" style="height:14px;width:70%;"></div>
                            <div class="skeleton-line" style="height:11px;width:50%;"></div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mb-3">
                        <div class="skeleton-line" style="height:22px;width:70px;border-radius:50px;"></div>
                        <div class="skeleton-line" style="height:22px;width:60px;border-radius:50px;"></div>
                    </div>
                    <div class="skeleton-line" style="height:32px;border-radius:8px;"></div>
                </div></div>`).join('')}
        </div></div>`;

    // ── Carga inicial de centros ──────────────────────────────────
    function cargarCentros() {
        return fetch('api/centros.php?action=list')
            .then(r => r.json())
            .then(json => {
                if (!json.success) throw new Error(json.message);
                allCentros = json.data.map(c => ({
                    ...c,
                    latitud:  c.latitud  === null ? null : parseFloat(c.latitud),
                    longitud: c.longitud === null ? null : parseFloat(c.longitud),
                }));
                renderCentros(allCentros);
                pintarMarcadores(allCentros);
            })
            .catch(() => {
                list.innerHTML = `
                    <div class="col-12"><div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i>Error al cargar los centros.
                    </div></div>`;
            });
    }
    cargarCentros();

    // Leaflet a veces necesita recalcular el tamaño tras el render inicial
    setTimeout(() => map.invalidateSize(), 300);

    // ══════════════════════════════════════════════════════════════
    //  FUNCIONALIDAD DE ADMINISTRADOR (crear / editar / eliminar)
    // ══════════════════════════════════════════════════════════════
    if (isAdmin) {
        const modalEl    = document.getElementById('centroModal');
        const modal      = new bootstrap.Modal(modalEl);
        const form       = document.getElementById('centroForm');
        const modalAlert = document.getElementById('modalAlert');
        const saveBtn    = document.getElementById('saveCentroBtn');
        const geoBtn     = document.getElementById('btnGeocode');
        const coordDisp  = document.getElementById('coordDisplay');
        const titulo     = document.getElementById('centroModalLabel');
        const csrfToken  = form.querySelector('[name="csrf_token"]').value;

        function setCoords(lat, lng) {
            form.querySelector('[name="latitud"]').value  = (lat ?? '');
            form.querySelector('[name="longitud"]').value = (lng ?? '');
            if (lat != null && lng != null && lat !== '' && lng !== '') {
                coordDisp.className = 'coord-pill';
                coordDisp.innerHTML = `<i class="bi bi-check-circle-fill"></i>${parseFloat(lat).toFixed(5)}, ${parseFloat(lng).toFixed(5)}`;
            } else {
                coordDisp.className = 'coord-pill empty';
                coordDisp.innerHTML = '<i class="bi bi-exclamation-circle"></i>Sin coordenadas';
            }
        }

        function val(name) { return form.querySelector(`[name="${name}"]`).value.trim(); }
        function set(name, v) { form.querySelector(`[name="${name}"]`).value = v ?? ''; }

        function abrirModal(centro) {
            modalAlert.classList.add('d-none');
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            if (centro) {
                titulo.innerHTML = '<i class="bi bi-pencil-square me-2"></i>Editar Centro';
                set('id', centro.id);
                set('nombre', centro.nombre);
                set('direccion', centro.direccion);
                set('localidad', centro.localidad);
                set('provincia', centro.provincia);
                set('codigo_postal', centro.codigo_postal);
                set('pais', centro.pais || 'España');
                set('tipos_residuos', centro.tipos_residuos);
                set('horario', centro.horario);
                setCoords(centro.latitud, centro.longitud);
            } else {
                titulo.innerHTML = '<i class="bi bi-geo-alt me-2"></i>Nuevo Centro de Reciclaje';
                form.reset();
                set('id', '');
                set('pais', 'España');
                setCoords('', '');
            }
            modal.show();
        }

        document.getElementById('btnNuevoCentro').addEventListener('click', () => abrirModal(null));
        onEditCentro = abrirModal;

        // ── Geocodificación: servidor (Nominatim vía PHP) con respaldo en cliente ──
        geoBtn.addEventListener('click', async function () {
            const payload = {
                csrf_token:    csrfToken,
                direccion:     val('direccion'),
                localidad:     val('localidad'),
                provincia:     val('provincia'),
                codigo_postal: val('codigo_postal'),
                pais:          val('pais') || 'España',
            };
            if (payload.direccion === '' && payload.localidad === '') {
                modalAlert.className = 'alert alert-warning';
                modalAlert.textContent = 'Introduce al menos la dirección y la localidad antes de geocodificar.';
                return;
            }

            geoBtn.disabled = true;
            geoBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Buscando…';
            try {
                const res  = await fetch('api/centros.php?action=geocode', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();

                if (json.success) {
                    setCoords(json.latitud, json.longitud);
                    showFeedback('Coordenadas obtenidas correctamente.');
                } else if (json.fallback) {
                    // El servidor no pudo salir a Internet → geocodificar desde el navegador
                    const coords = await geocodeNavegador(json.query || construirConsulta(payload));
                    if (coords) {
                        setCoords(coords.lat, coords.lng);
                        showFeedback('Coordenadas obtenidas (desde el navegador).');
                    } else {
                        modalAlert.className = 'alert alert-warning';
                        modalAlert.textContent = 'No se encontraron coordenadas para esa dirección.';
                    }
                } else {
                    modalAlert.className = 'alert alert-danger';
                    modalAlert.textContent = json.message || 'No se pudieron obtener las coordenadas.';
                }
            } catch {
                // Error de red contra nuestra API → intentamos directamente con Nominatim
                const coords = await geocodeNavegador(construirConsulta(payload));
                if (coords) {
                    setCoords(coords.lat, coords.lng);
                    showFeedback('Coordenadas obtenidas (desde el navegador).');
                } else {
                    modalAlert.className = 'alert alert-danger';
                    modalAlert.textContent = 'No se pudieron obtener las coordenadas.';
                }
            } finally {
                geoBtn.disabled = false;
                geoBtn.innerHTML = '<i class="bi bi-pin-map-fill"></i>Obtener coordenadas';
            }
        });

        function construirConsulta(p) {
            return [p.direccion, `${p.codigo_postal} ${p.localidad}`, p.provincia, p.pais]
                .map(s => (s || '').trim()).filter(Boolean).join(', ');
        }

        // Respaldo: llamada directa a Nominatim desde el navegador (soporta CORS)
        async function geocodeNavegador(consulta) {
            const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' +
                        encodeURIComponent(consulta);
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const j = await r.json();
                if (Array.isArray(j) && j[0]) {
                    return { lat: parseFloat(j[0].lat), lng: parseFloat(j[0].lon) };
                }
            } catch {}
            return null;
        }

        // ── Guardar (crear o actualizar) ──────────────────────────
        saveBtn.addEventListener('click', async function () {
            let valid = true;
            form.querySelectorAll('input[required]').forEach(input => {
                const ok = input.value.trim() !== '';
                input.classList.toggle('is-invalid', !ok);
                if (!ok) valid = false;
            });
            if (!valid) return;

            const id       = val('id');
            const esEdicion = id !== '';
            const accion    = esEdicion ? 'update' : 'store';

            const body = {
                csrf_token:     csrfToken,
                id:             id,
                nombre:         val('nombre'),
                direccion:      val('direccion'),
                localidad:      val('localidad'),
                provincia:      val('provincia'),
                codigo_postal:  val('codigo_postal'),
                pais:           val('pais') || 'España',
                tipos_residuos: val('tipos_residuos'),
                horario:        val('horario'),
                latitud:        val('latitud'),
                longitud:       val('longitud'),
            };

            saveBtn.disabled = true;
            saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Guardando…';
            try {
                const res  = await fetch('api/centros.php?action=' + accion, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                const json = await res.json();
                if (json.success) {
                    modal.hide();
                    await cargarCentros();
                    showFeedback(esEdicion ? 'Centro actualizado correctamente.' : 'Centro creado correctamente.');
                } else {
                    modalAlert.className = 'alert alert-danger';
                    modalAlert.textContent = json.message || 'No se pudo guardar el centro.';
                }
            } catch {
                modalAlert.className = 'alert alert-danger';
                modalAlert.textContent = 'Error de red. Inténtalo más tarde.';
            } finally {
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="bi bi-check-lg"></i>Guardar Centro';
            }
        });

        // ── Eliminar ──────────────────────────────────────────────
        onDeleteCentro = async function (centro) {
            if (!confirm(`¿Eliminar el centro "${centro.nombre}"? Esta acción no se puede deshacer.`)) return;
            try {
                const res  = await fetch('api/centros.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ csrf_token: csrfToken, id: centro.id }),
                });
                const json = await res.json();
                if (json.success) {
                    await cargarCentros();
                    showFeedback('Centro eliminado correctamente.');
                } else {
                    showFeedback(json.message || 'No se pudo eliminar el centro.', 'danger');
                }
            } catch {
                showFeedback('Error de red al eliminar.', 'danger');
            }
        };
    }
});
</script>

<?php include __DIR__ . "/partials/footer.php"; ?>
