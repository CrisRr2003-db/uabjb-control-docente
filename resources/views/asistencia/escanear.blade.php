<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Asistencia - UABJB</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white p-8 rounded-xl shadow-lg text-center max-w-sm w-full">
        <h1 class="text-2xl font-bold mb-2 text-gray-800">
            {{ $tipo === 'entrada' ? 'Registrar Entrada' : 'Registrar Salida' }}
        </h1>
        <p class="text-sm text-gray-500 mb-6">UABJB - Control Docente</p>
        
        <div id="contenedor-estado" class="p-4 rounded-lg bg-blue-50 text-blue-700">
            <p id="mensaje">Obteniendo tu ubicación GPS...</p>
            <div id="loader" class="mt-3 flex justify-center">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-700"></div>
            </div>
        </div>

        <a href="{{ url('/docente/dashboard') }}" class="mt-6 inline-block text-sm text-gray-500 hover:text-gray-800 underline">Volver al inicio</a>
    </div>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        const aulaId = urlParams.get('aula');
        const tipo = urlParams.get('tipo') || 'entrada'; // 'entrada' por defecto
        const mensajeEl = document.getElementById('mensaje');
        const loader = document.getElementById('loader');
        const contenedor = document.getElementById('contenedor-estado');

        if (!aulaId) {
            mensajeEl.innerText = "Error: El código QR no es válido.";
            contenedor.className = "p-4 rounded-lg bg-red-50 text-red-700";
            loader.style.display = 'none';
        } else {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(enviarAsistencia, mostrarError, {
                    enableHighAccuracy: true, timeout: 10000, maximumAge: 0
                });
            } else {
                mensajeEl.innerText = "Tu navegador no soporta geolocalización.";
                contenedor.className = "p-4 rounded-lg bg-red-50 text-red-700";
                loader.style.display = 'none';
            }
        }

        function enviarAsistencia(position) {
            const latitud = position.coords.latitude;
            const longitud = position.coords.longitude;
            mensajeEl.innerText = "Ubicación obtenida. Validando en el servidor...";

            fetch('{{ route('asistencia.registrar') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ aula_id: aulaId, latitud: latitud, longitud: longitud, tipo: tipo })
            })
            .then(response => response.json())
            .then(data => {
                loader.style.display = 'none';
                if (data.error) {
                    mensajeEl.innerText = "❌ " + data.error;
                    contenedor.className = "p-4 rounded-lg bg-red-50 text-red-700";
                } else {
                    mensajeEl.innerText = "✅ " + data.success;
                    contenedor.className = "p-4 rounded-lg bg-green-50 text-green-700";
                }
            })
            .catch(error => {
                loader.style.display = 'none';
                mensajeEl.innerText = "Error de conexión. Intenta de nuevo.";
                contenedor.className = "p-4 rounded-lg bg-red-50 text-red-700";
            });
        }

        function mostrarError(error) {
            loader.style.display = 'none';
            contenedor.className = "p-4 rounded-lg bg-red-50 text-red-700";
            mensajeEl.innerText = "Debes permitir el acceso a tu ubicación para registrar asistencia.";
        }
    </script>
</body>
</html>