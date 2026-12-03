<?php
/**
 * Formulario de parada (crear/editar) y selector de coordenadas en mapa.
 * Compartido por la ficha del recorrido (catálogo) y el detalle de una salida:
 * las paradas son del RECORRIDO, así que se cargan desde cualquiera de los dos.
 * Espera $puntoIdRuta (obligatorio) y $puntoIdEjec (si se edita desde una salida),
 * y $data['puntos'] para proponer el siguiente orden. Requiere leaflet.min.css en la página.
 */
?>
<!-- ── Modal: Punto ── -->
<div class="modal fade" id="modalPunto" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/storePunto" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPuntoLabel">Agregar Parada</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="punto_id" id="pt_id">
                <input type="hidden" name="id_ejecucion" value="<?php echo (int)($puntoIdEjec ?? 0) ?: ''; ?>">
                <input type="hidden" name="id_ruta" value="<?php echo (int)($puntoIdRuta ?? 0); ?>">
                <div class="sig-field mb-4">
                    <label class="sig-field__label" for="pt_nombre">Nombre del Punto <span class="req">*</span></label>
                    <input type="text" name="punto_nombre" id="pt_nombre" class="sig-input" required placeholder="Ej: Mirador de la Cruz">
                </div>
                <div class="sig-field mb-4">
                    <label class="sig-field__label" for="pt_descripcion">Descripción</label>
                    <textarea name="punto_descripcion" id="pt_descripcion" class="sig-textarea" rows="2"></textarea>
                </div>
                <div class="sig-field mb-4">
                    <label class="sig-field__label" for="pt_custodio">
                        Institución custodia
                        <span style="font-size:10px;font-weight:400;color:var(--text-tertiary);">(a quién se le pide permiso)</span>
                    </label>
                    <input type="text" name="ente_custodio" id="pt_custodio" class="sig-input" data-nombre-libre
                           placeholder="Ej: Fundación Castillo San Antonio de la Eminencia">
                    <small style="color:var(--text-tertiary);font-size:11px;">
                        Déjalo vacío si es un espacio público sin custodio. De aquí sale a qué
                        instituciones hay que pedirles el <strong>oficio de permiso</strong> cada semana (R-20).
                    </small>
                </div>
                <div style="padding:var(--sp-3);background:var(--bg-muted-subtle);border-radius:8px;margin-bottom:var(--sp-4);">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="pt_guia_ext" name="tiene_guia_externo" value="1">
                        <label class="form-check-label" for="pt_guia_ext" style="font-size:13px;cursor:pointer;user-select:none;">
                            <i class="bi bi-person-badge"></i> El punto pone su propio guía
                        </label>
                    </div>
                    <small style="color:var(--text-tertiary);font-size:11px;">
                        Museos y casas natales suelen tener el suyo, que se suma al de IMATUR (R-31).
                        La salida <strong>siempre</strong> va encabezada por un trabajador del instituto.
                    </small>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="sig-field">
                            <label class="sig-field__label" for="pt_orden">Orden <span class="req">*</span></label>
                            <input type="number" name="orden" id="pt_orden" class="sig-input" value="1" min="1" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field">
                            <label class="sig-field__label" for="pt_lat">Latitud <span style="font-size:10px;font-weight:400;color:var(--text-tertiary);">(-90 a 90)</span></label>
                            <input type="text" name="latitud" id="pt_lat" class="sig-input" placeholder="Ej: 10.4594" autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field">
                            <label class="sig-field__label" for="pt_lng">Longitud <span style="font-size:10px;font-weight:400;color:var(--text-tertiary);">(-180 a 180)</span></label>
                            <input type="text" name="longitud" id="pt_lng" class="sig-input" placeholder="Ej: -64.1741" autocomplete="off">
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" onclick="abrirMapa()" style="color:var(--teal-600); border-color:var(--teal-200);">
                            <i class="bi bi-map"></i> Seleccionar en mapa
                        </button>
                        <span style="font-size:11px; color:var(--text-tertiary); margin-left:var(--sp-2);">
                            Tiles cacheados para uso offline.
                        </span>
                        <!-- Feedback de coordenadas seleccionadas -->
                        <div id="coord_feedback" style="display:none; margin-top:var(--sp-2); font-size:12px; font-weight:600; color:#0d9488; padding:var(--sp-2) var(--sp-3); background:rgba(13,148,136,.08); border:1px solid rgba(13,148,136,.2); border-radius:6px;">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cerrar</button>
                <button type="submit" id="btn_guardar_punto" class="btn-sig btn-sig--primary" style="background:var(--teal-600);" disabled>
                    <i class="bi bi-check-lg"></i> Guardar Punto
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── Modal: Mapa de coordenadas ── -->
<div class="modal fade" id="modalMapa" tabindex="-1" data-bs-backdrop="static" style="z-index:1060;">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="border-bottom:1px solid var(--border-subtle);">
                <h5 class="modal-title">
                    <i class="bi bi-map" style="color:var(--teal-500);"></i>
                    Seleccionar coordenadas — haz clic en el mapa
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:0; position:relative;">
                <div id="mapa_leaflet" style="height:460px; width:100%; z-index:1;"></div>
                <div id="mapa_instruccion" style="position:absolute; top:12px; left:50%; transform:translateX(-50%); z-index:2; background:rgba(0,0,0,.68); color:white; padding:6px 18px; border-radius:20px; font-size:13px; font-weight:600; pointer-events:none; white-space:nowrap;">
                    <i class="bi bi-cursor-fill"></i> Haz clic para fijar la coordenada
                </div>
            </div>
            <div class="modal-footer" style="justify-content:space-between; align-items:center; border-top:1px solid var(--border-subtle); padding:var(--sp-3) var(--sp-5);">
                <div style="font-size:13px; color:var(--text-secondary); display:flex; align-items:center; gap:var(--sp-3);">
                    <i class="bi bi-geo-alt-fill" style="color:var(--teal-500);"></i>
                    Lat: <strong id="mapa_lat_preview" style="color:var(--teal-700); font-family:var(--font-mono);">—</strong>
                    &ensp; Lng: <strong id="mapa_lng_preview" style="color:var(--teal-700); font-family:var(--font-mono);">—</strong>
                    <input type="hidden" id="mapa_lat_val">
                    <input type="hidden" id="mapa_lng_val">
                </div>
                <div style="display:flex; gap:var(--sp-2);">
                    <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" id="btn_aplicar_coords" class="btn-sig btn-sig--primary"
                            style="background:var(--teal-600);" onclick="aplicarCoordenadas()" disabled
                            title="Selecciona un punto en el mapa primero">
                        <i class="bi bi-check-lg"></i> Aplicar coordenadas
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo URL_ROOT; ?>/assets/js/leaflet.min.js"></script>
<script>
// ── Validación del formulario de punto ─────────────────────────────────────

function _parseCoord(val) { return val.trim() === '' ? null : parseFloat(val); }

function checkPuntoValid() {
    var nombre  = (document.getElementById('pt_nombre').value || '').trim();
    var orden   = parseInt(document.getElementById('pt_orden').value || '0', 10);
    var latRaw  = document.getElementById('pt_lat').value;
    var lngRaw  = document.getElementById('pt_lng').value;
    var lat     = _parseCoord(latRaw);
    var lng     = _parseCoord(lngRaw);

    var nombreOk = nombre.length >= 1;
    var ordenOk  = orden >= 1;
    // Lat y Lng son opcionales, pero si se ingresan deben estar en rango
    var latOk    = lat === null || (lat >= -90  && lat <= 90);
    var lngOk    = lng === null || (lng >= -180 && lng <= 180);

    // Marcar is-invalid en coords si están fuera de rango
    document.getElementById('pt_lat').classList.toggle('is-invalid', lat !== null && !latOk);
    document.getElementById('pt_lng').classList.toggle('is-invalid', lng !== null && !lngOk);

    var todo = nombreOk && ordenOk && latOk && lngOk;
    var btn  = document.getElementById('btn_guardar_punto');
    if (btn) btn.disabled = !todo;

    // Actualizar feedback de coordenadas
    var fb = document.getElementById('coord_feedback');
    if (!fb) return;
    if (!latOk || !lngOk) {
        fb.innerHTML = '<i class="bi bi-exclamation-triangle-fill" style="color:#dc2626;"></i> '
            + (!latOk ? 'Latitud fuera de rango (-90 a 90). ' : '')
            + (!lngOk ? 'Longitud fuera de rango (-180 a 180).' : '');
        fb.style.cssText = 'display:block;color:#dc2626;background:rgba(220,38,38,.08);border-color:rgba(220,38,38,.25);';
    } else if (lat !== null && lng !== null) {
        fb.innerHTML = '<i class="bi bi-geo-alt-fill"></i> Coordenadas: <strong>' + lat.toFixed(6) + '</strong>, <strong>' + lng.toFixed(6) + '</strong>';
        fb.style.cssText = 'display:block;color:#0d9488;background:rgba(13,148,136,.08);border-color:rgba(13,148,136,.2);';
    } else {
        fb.style.display = 'none';
    }
}

function resetFeedbackCoord() {
    var fb = document.getElementById('coord_feedback');
    if (fb) fb.style.display = 'none';
    document.getElementById('pt_lat').classList.remove('is-invalid');
    document.getElementById('pt_lng').classList.remove('is-invalid');
}

['pt_nombre','pt_orden','pt_lat','pt_lng'].forEach(function(id) {
    document.getElementById(id).addEventListener('input', checkPuntoValid);
});

function nuevoPunto() {
    document.getElementById('modalPuntoLabel').innerText = 'Agregar Parada';
    document.getElementById('pt_id').value          = '';
    document.getElementById('pt_nombre').value      = '';
    document.getElementById('pt_descripcion').value = '';
    document.getElementById('pt_custodio').value    = '';
    document.getElementById('pt_guia_ext').checked  = false;
    document.getElementById('pt_orden').value       = <?php echo count($data['puntos'] ?? []) + 1; ?>;
    document.getElementById('pt_lat').value         = '';
    document.getElementById('pt_lng').value         = '';
    resetFeedbackCoord();
    checkPuntoValid();
}

function editarPunto(p) {
    document.getElementById('modalPuntoLabel').innerText    = 'Editar: ' + p.nombre;
    document.getElementById('pt_id').value                  = p.id;
    document.getElementById('pt_nombre').value              = p.nombre;
    document.getElementById('pt_descripcion').value         = p.descripcion;
    document.getElementById('pt_custodio').value            = p.ente_custodio || '';
    document.getElementById('pt_guia_ext').checked           = p.tiene_guia_externo == true || p.tiene_guia_externo === 't' || p.tiene_guia_externo === '1';
    document.getElementById('pt_orden').value               = p.orden;
    document.getElementById('pt_lat').value                 = p.latitud || '';
    document.getElementById('pt_lng').value                 = p.longitud || '';
    // Mostrar feedback de coords si el punto ya las tiene
    var fb = document.getElementById('coord_feedback');
    if (fb && p.latitud && p.longitud) {
        fb.innerHTML = '<i class="bi bi-geo-alt-fill"></i> Coordenadas actuales: ' + p.latitud + ', ' + p.longitud;
        fb.style.display = 'block';
    } else if (fb) {
        fb.style.display = 'none';
    }
    checkPuntoValid();
    new bootstrap.Modal(document.getElementById('modalPunto')).show();
}

// ── Leaflet — Selección de coordenadas ───────────────────────────────────────
var _mapaLeaflet = null;
var _mapaMarker  = null;

// Ícono SVG personalizado — pin teal con centro blanco, sin texto ni sombra
var _pinIcon = null;
if (typeof L !== 'undefined') {
    _pinIcon = L.divIcon({
        className : '',          // sin clase extra (evita estilos por defecto)
        html      : '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="40" viewBox="0 0 30 40">' +
                        '<filter id="dropshadow" x="-30%" y="-10%" width="160%" height="160%">' +
                            '<feDropShadow dx="0" dy="2" stdDeviation="2.5" flood-color="rgba(0,0,0,.35)"/>' +
                        '</filter>' +
                        '<path d="M15 0C6.72 0 0 6.72 0 15c0 10.5 15 25 15 25s15-14.5 15-25C30 6.72 23.28 0 15 0z"' +
                              ' fill="#0d9488" filter="url(#dropshadow)"/>' +
                        '<path d="M15 2C7.82 2 2 7.82 2 15c0 9.5 13 22.5 13 22.5S28 24.5 28 15C28 7.82 22.18 2 15 2z"' +
                              ' fill="none" stroke="white" stroke-width="1.5"/>' +
                        '<circle cx="15" cy="14.5" r="5.5" fill="white"/>' +
                        '<circle cx="15" cy="14.5" r="3" fill="#0d9488"/>' +
                    '</svg>',
        iconSize    : [30, 40],
        iconAnchor  : [15, 40],   // punta del pin en el centro-inferior
        popupAnchor : [0, -40],
    });
}

function abrirMapa() {
    var latExist = parseFloat(document.getElementById('pt_lat').value) || null;
    var lngExist = parseFloat(document.getElementById('pt_lng').value) || null;
    var tieneCoords = latExist !== null && lngExist !== null;

    // Inicializar estado del modal
    document.getElementById('mapa_lat_preview').textContent = tieneCoords ? latExist.toFixed(6) : '—';
    document.getElementById('mapa_lng_preview').textContent = tieneCoords ? lngExist.toFixed(6) : '—';
    document.getElementById('mapa_lat_val').value           = tieneCoords ? latExist.toFixed(6) : '';
    document.getElementById('mapa_lng_val').value           = tieneCoords ? lngExist.toFixed(6) : '';
    document.getElementById('btn_aplicar_coords').disabled  = !tieneCoords;
    document.getElementById('mapa_instruccion').style.display = 'block';

    var modalMapaEl = document.getElementById('modalMapa');
    var modalMapa   = new bootstrap.Modal(modalMapaEl, { keyboard: false });
    modalMapa.show();

    modalMapaEl.addEventListener('shown.bs.modal', function _initMap() {
        modalMapaEl.removeEventListener('shown.bs.modal', _initMap);

        // Destruir instancia anterior si existe
        if (_mapaLeaflet) { _mapaLeaflet.remove(); _mapaLeaflet = null; _mapaMarker = null; }

        var cLat  = tieneCoords ? latExist  : 10.4594;   // Cumaná por defecto
        var cLng  = tieneCoords ? lngExist  : -64.1741;
        var zoom  = tieneCoords ? 16 : 13;

        _mapaLeaflet = L.map('mapa_leaflet').setView([cLat, cLng], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution : '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom     : 19
        }).addTo(_mapaLeaflet);

        if (tieneCoords) {
            _mapaMarker = L.marker([cLat, cLng], { icon: _pinIcon }).addTo(_mapaLeaflet);
        }

        _mapaLeaflet.on('click', function(e) {
            var lat = e.latlng.lat.toFixed(6);
            var lng = e.latlng.lng.toFixed(6);

            if (_mapaMarker) {
                _mapaMarker.setLatLng(e.latlng);
            } else {
                _mapaMarker = L.marker(e.latlng, { icon: _pinIcon }).addTo(_mapaLeaflet);
            }
            document.getElementById('mapa_lat_preview').textContent = lat;
            document.getElementById('mapa_lng_preview').textContent = lng;
            document.getElementById('mapa_lat_val').value           = lat;
            document.getElementById('mapa_lng_val').value           = lng;
            document.getElementById('btn_aplicar_coords').disabled  = false;
            document.getElementById('mapa_instruccion').style.display = 'none';
        });
    });
}

function aplicarCoordenadas() {
    var lat = document.getElementById('mapa_lat_val').value;
    var lng = document.getElementById('mapa_lng_val').value;

    // Cerrar el modal del mapa programáticamente (data-bs-dismiss no funciona
    // de forma fiable con backdrop=static en modales apilados)
    var mapaModal = bootstrap.Modal.getInstance(document.getElementById('modalMapa'));
    if (mapaModal) mapaModal.hide();

    if (lat && lng) {
        document.getElementById('pt_lat').value = lat;
        document.getElementById('pt_lng').value = lng;
        // Mostrar feedback de coordenadas aplicadas en el formulario del punto
        var fb = document.getElementById('coord_feedback');
        if (fb) {
            fb.innerHTML = '<i class="bi bi-geo-alt-fill"></i> Coordenadas seleccionadas: <strong>' + lat + '</strong>, <strong>' + lng + '</strong>';
            fb.style.display = 'block';
        }
        checkPuntoValid();
    }
}

// ── Ver una parada en el mapa (solo lectura) ──────────────────────────────
function verEnMapa(lat, lng, nombre) {
    document.getElementById('mapa_lat_preview').textContent = lat.toFixed(6);
    document.getElementById('mapa_lng_preview').textContent = lng.toFixed(6);
    document.getElementById('mapa_instruccion').style.display = 'none';
    document.getElementById('btn_aplicar_coords').style.display = 'none'; // modo solo lectura

    var modalMapaEl = document.getElementById('modalMapa');
    var modalMapa   = new bootstrap.Modal(modalMapaEl, { keyboard: true });
    modalMapa.show();

    modalMapaEl.addEventListener('shown.bs.modal', function _initView() {
        modalMapaEl.removeEventListener('shown.bs.modal', _initView);
        if (_mapaLeaflet) { _mapaLeaflet.remove(); _mapaLeaflet = null; _mapaMarker = null; }
        _mapaLeaflet = L.map('mapa_leaflet').setView([lat, lng], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap', maxZoom: 19
        }).addTo(_mapaLeaflet);
        _mapaMarker = L.marker([lat, lng], { icon: _pinIcon }).addTo(_mapaLeaflet);
        if (nombre) _mapaMarker.bindPopup(nombre).openPopup();
    });
    // Restaurar el botón Aplicar al cerrar (para el modo edición posterior)
    modalMapaEl.addEventListener('hidden.bs.modal', function _restore() {
        modalMapaEl.removeEventListener('hidden.bs.modal', _restore);
        document.getElementById('btn_aplicar_coords').style.display = '';
    });
}
</script>
