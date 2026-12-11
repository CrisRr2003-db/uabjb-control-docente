<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Panel Docente | UABJB Control Docente</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; margin: 0; color: #1e293b; }
        .topbar { background: #0f172a; color: white; padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 900px; margin: 25px auto; padding: 0 15px; }
        .card { background: white; border-radius: 12px; padding: 22px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .badge-blue { background: #dbeafe; color: #1d4ed8; }
        .alert-danger { background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; border-left: 4px solid #dc2626; }
        .alert-success { background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; border-left: 4px solid #16a34a; }
        .alert-warning { background: #fef3c7; color: #92400e; padding: 15px; border-radius: 8px; border-left: 4px solid #d97706; }
        .btn { padding: 12px 20px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 15px; }
        .btn-primary { background: #2563eb; color: white; }
        .btn-success { background: #16a34a; color: white; }
        .btn-danger { background: #dc2626; color: white; }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .timer { font-size: 36px; font-weight: 800; color: #1e3a8a; letter-spacing: 2px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-size: 12px; text-transform: uppercase; color: #64748b; }
        #qrcode { display: inline-block; padding: 15px; background: white; border: 2px solid #e2e8f0; border-radius: 10px; cursor: pointer; }
    </style>
</head>
<body>

<div class="topbar">
    <div>
        <strong>UABJB - Control Docente</strong><br>
        <small style="color: #94a3b8;">Bienvenido, {{ $docente->name }}</small>
    </div>
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-danger" style="padding: 8px 14px; font-size: 13px;">Cerrar Sesión</button>
    </form>
</div>

<div class="container">

    <!-- 1. MATERIAS DE HOY -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0;">Materias de Hoy ({{ $diaHoy }})</h2>
            <span class="badge badge-blue">{{ \Carbon\Carbon::now()->format('d/m/Y') }}</span>
        </div>

        @if($asignacionesHoy->count() > 0)
            <table>
                <thead>
                    <tr>
                        <th>Horario</th>
                        <th>Materia</th>
                        <th>Semestre</th>
                        <th>Aula</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($asignacionesHoy as $asig)
                        <tr>
                            <td><strong>{{ $asig->hora_inicio }} - {{ $asig->hora_fin }}</strong></td>
                            <td>{{ $asig->materia->nombre ?? 'Materia' }}</td>
                            <td>{{ $asig->curso }}</td>
                            <td>{{ $asig->aula->nombre ?? 'Aula' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="alert-warning" style="margin-top: 15px;">
                Hoy ({{ $diaHoy }}) no tienes materias asignadas en tu horario.
            </div>
        @endif
    </div>

    <!-- 2. CONTROL DE UBICACIÓN, QR Y CONFIRMACIÓN -->
    @if($asignacionesHoy->count() > 0)
        <div class="card" style="text-align: center;">
            <h3 style="margin-top: 0;">Control de Asistencia por Ubicación</h3>

            @if(!($asistenciaHoy && $asistenciaHoy->salida_at))
                <div id="gps-status" class="alert-warning" style="margin-bottom: 20px;">
                    📡 Verificando tu ubicación GPS en la carrera...
                </div>
            @endif

            @if($asistenciaHoy && $asistenciaHoy->salida_at)
                <div class="alert-success">
                    ✅ <strong>Asistencia Confirmada</strong><br>
                    Entrada: {{ $asistenciaHoy->entrada_at->format('H:i') }} |
                    Confirmación: {{ $asistenciaHoy->salida_at->format('H:i') }}
                </div>

            @elseif($asistenciaHoy && !$asistenciaHoy->salida_at)

                @php
                    $minsInit = str_pad(floor($segundosRestantes / 60), 2, '0', STR_PAD_LEFT);
                    $secsInit = str_pad($segundosRestantes % 60, 2, '0', STR_PAD_LEFT);
                @endphp

                <div id="panel-espera">
                    <div class="alert-warning">
                        ⏳ <strong>Asistencia marcada a las {{ $asistenciaHoy->entrada_at->format('H:i') }}.</strong><br>
                        Debes permanecer dentro de la carrera durante <strong>1 hora</strong> para confirmar. Si sales del campus, se anulará automáticamente.
                    </div>

                    <div class="timer" id="countdown">{{ $minsInit }}:{{ $secsInit }}</div>

                    <button id="btn-confirmar"
                            class="btn btn-success"
                            {{ $segundosRestantes > 0 ? 'disabled' : '' }}
                            onclick="confirmarAsistencia()">
                        {{ $segundosRestantes > 0 ? 'Confirmar Asistencia (Espera el tiempo)' : '✅ Confirmar Asistencia Ahora' }}
                    </button>
                </div>

            @else

                <div id="panel-fuera" class="alert-danger" style="display: none;">
                    🚫 <strong>Fuera de la ubicación de la carrera.</strong><br>
                    El código QR está oculto. Debes encontrarte dentro de las instalaciones de la carrera para marcar tu asistencia.
                </div>

                <div id="panel-qr" style="display: none;">
                    @if($enHorarioClase)
                        <p style="color: #166534; font-weight: bold;">
                            📍 Estás dentro de la carrera. Escanea o toca el código QR para iniciar tu asistencia:
                        </p>
                        <div id="qrcode" onclick="marcarEntrada()" title="Toca para registrar asistencia"></div>
                        <br><br>
                        <button type="button" class="btn btn-primary" onclick="marcarEntrada()">
                            📲 Registrar Entrada Ahora
                        </button>
                    @else
                        <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 16px; border-radius: 10px; text-align: center; margin-top: 12px;">
                            <strong>⏳ Fuera de horario de clase</strong><br>
                            @if($proximaClase)
                                <span style="font-size: 14px;">
                                    Tu clase de <strong>{{ $proximaClase->materia->nombre }}</strong> comienza a las
                                    <strong>{{ substr($proximaClase->hora_inicio, 0, 5) }}</strong>.
                                    El código QR se habilitará automáticamente al iniciar tu horario.
                                </span>
                            @else
                                <span style="font-size: 14px;">
                                    No tienes clases activas en este horario. El código QR solo se habilita durante tus horas asignadas.
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

            @endif
        </div>
    @endif

    <!-- 3. REPORTAR INASISTENCIA / JUSTIFICACIÓN -->
    <div class="card">
        <h3 style="margin-top: 0;">¿Tuviste un inconveniente y no puedes asistir?</h3>
        <p style="color: #64748b; font-size: 14px;">
            Reporta aquí cualquier emergencia (accidente, salud o asunto personal) para notificar a la Dirección de Carrera.
        </p>

        @if(session('success'))
            <div class="alert-success" style="margin-bottom: 15px;">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('asistencia.justificar') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">Motivo del reporte:</label>
                <select name="motivo" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <option value="Accidente de tránsito / moto">Accidente de tránsito / moto</option>
                    <option value="Emergencia médica / salud">Emergencia médica / salud</option>
                    <option value="Asunto personal / familiar urgente">Asunto personal / familiar urgente</option>
                    <option value="Comisión académica institucional">Comisión académica institucional</option>
                </select>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">Detalle o explicación:</label>
                <textarea name="descripcion" rows="3" required placeholder="Ej: Tuve un percance en moto camino a la facultad, adjuntaré respaldo..." style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;"></textarea>
            </div>

            <button type="submit" class="btn btn-primary">📩 Enviar Reporte de Justificación</button>
        </form>
    </div>

</div>

<script>
    function normalizarPoligono(raw) {
        if (!raw) return null;
        if (typeof raw === 'string') {
            try { return JSON.parse(raw); } catch (e) { return null; }
        }
        return Array.isArray(raw) ? raw : null;
    }

    const aulaId = {{ $asignacionesHoy->first()->aula_id ?? 'null' }};
    let zonaPoligono = normalizarPoligono(@json($zonaCarrera->poligono ?? null));
    const aulaPoligono = normalizarPoligono(@json($asignacionesHoy->first()->aula->poligono ?? null));
    const aulaLat = {{ $asignacionesHoy->first()->aula->latitud ?? -14.8348 }};
    const aulaLng = {{ $asignacionesHoy->first()->aula->longitud ?? -64.9042 }};
    const aulaRadio = {{ $asignacionesHoy->first()->aula->radio_metros ?? 300 }};

    let latActual = null;
    let lngActual = null;
    let dentroDeCarrera = false;

    let asistenciaEnCurso = {{ ($asistenciaHoy && !$asistenciaHoy->salida_at) ? 'true' : 'false' }};
    let segundosRestantes = {{ (int) $segundosRestantes }};

    let qrGenerado = false;
    let yaAnulada = false;
    let lecturasFueraConsecutivas = 0;

    function puntoEnPoligono(lat, lng, poligono) {
        let inside = false;
        for (let i = 0, j = poligono.length - 1; i < poligono.length; j = i++) {
            const xi = Number(poligono[i][0]), yi = Number(poligono[i][1]);
            const xj = Number(poligono[j][0]), yj = Number(poligono[j][1]);

            const intersect = ((yi > lng) !== (yj > lng)) &&
                (lat < (xj - xi) * (lng - yi) / (yj - yi) + xi);

            if (intersect) inside = !inside;
        }
        return inside;
    }

    function calcularDistancia(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;

        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * Math.PI / 180) *
            Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);

        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function verificarUbicacion(lat, lng) {
        if (zonaPoligono && zonaPoligono.length >= 3) {
            return puntoEnPoligono(lat, lng, zonaPoligono);
        }
        if (aulaPoligono && aulaPoligono.length >= 3) {
            return puntoEnPoligono(lat, lng, aulaPoligono);
        }
        return calcularDistancia(lat, lng, aulaLat, aulaLng) <= aulaRadio;
    }

    function actualizarInterfazUbicacion() {
        const gpsBox = document.getElementById('gps-status');
        const panelQr = document.getElementById('panel-qr');
        const panelFuera = document.getElementById('panel-fuera');
        const btnConfirmar = document.getElementById('btn-confirmar');

        if (dentroDeCarrera) {
            lecturasFueraConsecutivas = 0;

            if (gpsBox) {
                gpsBox.className = 'alert-success';
                gpsBox.innerHTML = '✅ Ubicación verificada: Dentro de la carrera.';
            }

            if (btnConfirmar && segundosRestantes <= 0) {
                btnConfirmar.disabled = false;
                btnConfirmar.textContent = '✅ Confirmar Asistencia Ahora';
            }

            if (panelQr && panelFuera) {
                panelFuera.style.display = 'none';
                panelQr.style.display = 'block';

                const qrContainer = document.getElementById('qrcode');
                if (!qrGenerado && qrContainer) {
                    new QRCode(qrContainer, {
                        text: "{{ url('/escanear-asistencia') }}?aula=" + aulaId,
                        width: 180,
                        height: 180
                    });
                    qrGenerado = true;
                }
            }
        } else {
            if (gpsBox) {
                gpsBox.className = 'alert-danger';
                gpsBox.innerHTML = '❌ Ubicación: Fuera de la carrera.';
            }

            if (panelQr && panelFuera) {
                panelQr.style.display = 'none';
                panelFuera.style.display = 'block';
            }

            if (btnConfirmar) {
                btnConfirmar.disabled = true;
            }

            if (asistenciaEnCurso && !yaAnulada) {
                lecturasFueraConsecutivas++;
                if (lecturasFueraConsecutivas >= 3) {
                    yaAnulada = true;
                    anularPorAbandono();
                }
            }
        }
    }

    function evaluarPosicion(lat, lng) {
        latActual = lat;
        lngActual = lng;
        dentroDeCarrera = verificarUbicacion(latActual, lngActual);
        actualizarInterfazUbicacion();
    }

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            (pos) => {
                evaluarPosicion(pos.coords.latitude, pos.coords.longitude);
            },
            () => {
                const gpsBox = document.getElementById('gps-status');
                if (gpsBox) {
                    gpsBox.className = 'alert-danger';
                    gpsBox.innerHTML = '⚠️ Activa el GPS de tu navegador para habilitar el código QR.';
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    }

    // Sincronización automática en vivo de cambios en la ubicación de la carrera (cada 4 segundos)
    setInterval(() => {
        fetch("{{ route('docente.geocerca') }}", {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.ok ? res.json() : null)
        .then(data => {
            if (data && data.poligono) {
                const nuevoPoligono = normalizarPoligono(data.poligono);
                if (nuevoPoligono && JSON.stringify(nuevoPoligono) !== JSON.stringify(zonaPoligono)) {
                    zonaPoligono = nuevoPoligono;
                    if (latActual !== null && lngActual !== null) {
                        dentroDeCarrera = verificarUbicacion(latActual, lngActual);
                        actualizarInterfazUbicacion();
                    }
                }
            }
        })
        .catch(() => {});
    }, 4000);

    function marcarEntrada() {
        if (!dentroDeCarrera || latActual === null || lngActual === null) {
            alert('Debes estar dentro de la ubicación de la carrera para marcar.');
            return;
        }

        fetch("{{ route('asistencia.registrar') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                aula_id: aulaId,
                latitud: latActual,
                longitud: lngActual,
                tipo: 'entrada'
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
            } else {
                alert(data.success);
                location.reload();
            }
        });
    }

    function confirmarAsistencia() {
        if (!dentroDeCarrera) {
            alert('No puedes confirmar porque estás fuera de la carrera.');
            return;
        }

        if (segundosRestantes > 0) {
            alert('Todavía debes esperar el tiempo establecido.');
            return;
        }

        fetch("{{ route('asistencia.registrar') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                aula_id: aulaId,
                latitud: latActual,
                longitud: lngActual,
                tipo: 'salida'
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
            } else {
                alert(data.success);
                location.reload();
            }
        });
    }

    function anularPorAbandono() {
        fetch("{{ route('asistencia.abandonar') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(res => res.json())
        .then(data => {
            const panelEspera = document.getElementById('panel-espera');
            if (panelEspera) {
                panelEspera.innerHTML = `<div class="alert-danger">🚫 <strong>${data.mensaje}</strong></div>`;
            }
        })
        .catch(error => {
            yaAnulada = false;
            console.error('Error al anular asistencia:', error);
        });
    }

    if (asistenciaEnCurso) {
        const countdownEl = document.getElementById('countdown');
        const btnConfirmar = document.getElementById('btn-confirmar');

        const intervalo = setInterval(() => {
            if (yaAnulada) {
                clearInterval(intervalo);
                return;
            }

            if (segundosRestantes <= 0) {
                clearInterval(intervalo);
                countdownEl.textContent = "00:00";

                if (dentroDeCarrera && btnConfirmar) {
                    btnConfirmar.disabled = false;
                    btnConfirmar.textContent = "✅ Confirmar Asistencia Ahora";
                }
            } else {
                segundosRestantes--;
                const mins = Math.floor(segundosRestantes / 60);
                const secs = segundosRestantes % 60;

                countdownEl.textContent =
                    String(mins).padStart(2, '0') + ':' +
                    String(secs).padStart(2, '0');
            }
        }, 1000);
    }
</script>

</body>
</html>