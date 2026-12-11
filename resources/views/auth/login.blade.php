
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | UABJB Control Docente</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>

<div class="login-container">

    <section class="login-brand">

        <div class="brand-content">

            <div class="brand-logo">
                <img src="{{ asset('images/uabjb.png') }}" alt="Logotipo UABJB">
            </div>

            <span class="brand-university">
                UNIVERSIDAD AUTÓNOMA DEL BENI
            </span>

            <h1>UABJB</h1>

            <h2>CONTROL DOCENTE</h2>

            <div class="brand-line"></div>

            <p>
                Plataforma institucional para la gestión,
                supervisión y control de asistencia del
                personal docente.
            </p>

        </div>

        <div class="brand-footer">
            Universidad Autónoma del Beni José Ballivián
            <br>
            Trinidad - Beni, Bolivia
        </div>

    </section>


    <main class="login-content">

        <div class="login-card">

            <div class="mobile-logo">
                <img src="{{ asset('images/uabjb.png') }}" alt="UABJB">
            </div>

            <div class="login-heading">

                <span class="heading-label">
                    SISTEMA INSTITUCIONAL
                </span>

                <h2>Bienvenido</h2>

                <p>
                    Ingresa tus credenciales para acceder
                    a la plataforma.
                </p>

            </div>


            @if ($errors->any())
                <div class="alert-error">
                    <strong>No se pudo iniciar sesión.</strong>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif


            <form action="{{ route('login.post') }}" method="POST">

                @csrf

                <div class="form-group">

                    <label for="email">Correo electrónico</label>

                    <div class="input-container">
                        <span class="input-icon">✉</span>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="usuario@uabjb.edu.bo"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                </div>


                <div class="form-group">

                    <label for="password">Contraseña</label>

                    <div class="input-container">
                        <span class="input-icon">●</span>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                </div>


                <div class="form-options">

                    <label class="remember-option">
                        <input type="checkbox" name="remember" value="1">
                        <span>Recordar mi sesión</span>
                    </label>

                </div>


                <button type="submit" class="login-button">
                    Iniciar sesión
                    <span>→</span>
                </button>

            </form>


            <div class="security-notice">
                <span>🔒</span>
                Acceso exclusivo para personal autorizado.
            </div>

            <div class="login-footer">
                © 2026 UABJB CONTROL DOCENTE
            </div>

        </div>

    </main>

</div>

</body>
</html>
