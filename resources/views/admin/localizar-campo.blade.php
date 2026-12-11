<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>UABJB | Dibujar Geocerca</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@latest/dist/leaflet-geoman.css" />
    <style>
        #map { height: 600px; width: 100%; border-radius: 8px; z-index: 1; }
        .map-container { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-top: 20px; }
        .btn-save { background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .btn-save:disabled { background: #94d3a2; cursor: not-allowed; }
    </style>
</head>
<body>
<div class="app-container">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-logo"><img src="{{ asset('images/uabjb.png') }}" alt="UABJB" onerror="this.style.display='none'"></div>
            <div class="brand-text"><h2>UABJB</h2><span>CONTROL DOCENTE</span></div>
        </div>
        <div class="sidebar-label">MENÚ PRINCIPAL</div>
        <nav class="navigation">
            <a href="{{ route('admin.dashboard') }}" class="nav-item" style="text-decoration:none;"><span class="nav-icon">▦</span><span>Panel principal</span></a>
            <a href="{{ route('admin.mapa') }}" class="nav-item active" style="text-decoration:none;"><span class="nav-icon">▤</span><span>Zonas / Carreras</span></a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">☰</button>
                <div>
                    <span class="breadcrumb">UABJB / Zonas / Mapa</span>
                    <h1>Dibujando Zona</h1>
                </div>
            </div>
        </header>

        <section class="content-area">
            <div class="map-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h3 style="margin:0;">Zona: <strong>{{ $zona->nombre ?? 'Campus UABJB' }}</strong></h3>
                        <p style="margin: 5px 0 0 0; color: #666; font-size: 0.9rem;">
                            Dibuja el polígono del campus para el Aula: {{ $aula->nombre ?? 'N/A' }}.
                        </p>
                    </div>
                    <button id="btnGuardar" class="btn-save">Guardar Área</button>
                </div>
                <div id="map"></div>
            </div>
        </section>
    </main>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@latest/dist/leaflet-geoman.js"></script>
<script>
    var map = L.map('map').setView([-14.8345, -64.9043], 16); // Centro UABJB
    L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
    }).addTo(map);

    map.pm.addControls({
        position: 'topleft',
        drawPolygon: true,
        editMode: true,
        removalMode: true,
        drawMarker: false,
        drawCircle: false,
        drawPolyline: false,
        drawRectangle: false,
        drawCircleMarker: false,
        cutPolygon: false,
        dragMode: false
    });

    var poligonoDibujado = null;
    // El polígono se guarda en el Aula (según el controlador)
    var poligonoGuardado = @json($aula->poligono ?? []);

    if (poligonoGuardado && poligonoGuardado.length > 0) {
        poligonoDibujado = L.polygon(poligonoGuardado, { color: '#3b82f6', fillOpacity: 0.3 }).addTo(map);
        map.fitBounds(poligonoDibujado.getBounds());
    }

    map.on('pm:create', function (e) {
        if (poligonoDibujado) map.removeLayer(poligonoDibujado);
        poligonoDibujado = e.layer;
    });

    document.getElementById('btnGuardar').addEventListener('click', function () {
        if (!poligonoDibujado) {
            return alert('Dibuja un polígono primero.');
        }

        // getLatLngs() puede devolver un array anidado según cómo se dibuje
        var latlngs = poligonoDibujado.getLatLngs();
        // Si es un array de arrays (polígono normal), tomamos el anillo exterior
        while (Array.isArray(latlngs[0])) {
            latlngs = latlngs[0];
        }
        var puntos = latlngs.map(function (latlng) {
            return [latlng.lat, latlng.lng];
        });

        var btn = this;
        btn.disabled = true;
        btn.innerText = 'Guardando...';

        fetch("{{ route('admin.mapa.guardar') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ poligono: puntos })
        })
        .then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, data: data };
            });
        })
        .then(function (result) {
            if (result.ok && result.data.success) {
                alert('¡Área guardada!');
                window.location.href = "{{ route('admin.mapa') }}";
            } else {
                alert('Error: ' + (result.data.message || 'No se pudo guardar'));
            }
        })
        .catch(function (error) {
            console.error(error);
            alert('Error al guardar la ubicación.');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerText = 'Guardar Área';
        });
    });
</script>
<script src="{{ asset('js/dashboard.js') }}" defer></script>
</body>
</html>