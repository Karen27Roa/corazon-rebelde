<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis datos - Corazón Rebelde</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Georgia', serif;
            min-height: 100vh;
            overflow-x: hidden;
            background:
                radial-gradient(circle at 10% 0%, #e9defc 0%, transparent 45%),
                radial-gradient(circle at 90% 20%, #ffe3f3 0%, transparent 40%),
                linear-gradient(160deg, #f5f3ff 0%, #ece6fb 100%);
            background-attachment: fixed;
        }

        /* ---------- Menú ---------- */
        nav {
            position: relative; z-index: 5;
            background: linear-gradient(135deg, #c9c2ee, #b4aae0);
            padding: 10px 32px;
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 10px;
            box-shadow: 0 6px 24px rgba(107,92,165,0.3);
        }
        .nav-links { display: flex; align-items: center; gap: 22px; flex-wrap: wrap; }
        .nav-links a {
            color: white; text-decoration: none; font-size: 14px; font-weight: bold;
            position: relative; transition: transform .2s;
        }
        .nav-links a::after {
            content: ''; position: absolute; left: 0; bottom: -4px; width: 0; height: 2px;
            background: white; transition: width .3s;
        }
        .nav-links a:hover { transform: translateY(-2px); }
        .nav-links a:hover::after { width: 100%; }
        .btn-logout {
            background: white; color: #6b5ca5; border: none;
            padding: 9px 20px; border-radius: 25px; font-weight: bold; cursor: pointer; font-size: 13px;
            transition: transform .2s, box-shadow .2s;
        }
        .btn-logout:hover { transform: scale(1.06); box-shadow: 0 6px 16px rgba(107,92,165,.3); }

        /* ---------- Estructura ---------- */
        .container { position: relative; z-index: 2; max-width: 720px; margin: 34px auto 60px; padding: 0 20px; }
        @keyframes entrar { from { opacity: 0; transform: translateY(26px); } to { opacity: 1; transform: translateY(0); } }

        .alert-success {
            background: #d1f5e0; color: #276749; padding: 14px 20px; border-radius: 14px;
            margin-bottom: 20px; font-size: 14px; font-weight: bold; animation: entrar .6s ease both;
        }
        .alert-error {
            background: #fde2e2; color: #9b2c2c; padding: 14px 20px; border-radius: 14px;
            margin-bottom: 20px; font-size: 14px; animation: entrar .6s ease both;
        }
        .alert-error ul { margin-left: 18px; margin-top: 6px; }

        .hero {
            position: relative; overflow: hidden;
            background: linear-gradient(135deg, #5b3a8f 0%, #8b5fd0 55%, #c08bf0 100%);
            border-radius: 28px; padding: 30px 36px; color: white;
            box-shadow: 0 18px 44px rgba(107,92,165,.4);
            animation: entrar .7s ease both; margin-bottom: 24px;
        }
        .hero h1 { font-size: 28px; font-weight: normal; }
        .hero p { margin-top: 8px; font-size: 14px; opacity: .92; }

        .card {
            background: white; border-radius: 26px; padding: 30px 32px; margin-bottom: 22px;
            box-shadow: 0 12px 34px rgba(168,159,212,.45);
            border: 2px solid #efe9fc; animation: entrar .8s ease both;
        }
        .card h2 { color: #6b5ca5; font-size: 22px; font-weight: normal; margin-bottom: 6px; }
        .card .sub { color: #9b8ec4; font-size: 13px; margin-bottom: 20px; }

        .campo { margin-bottom: 18px; }
        .campo label { display: block; color: #6b5ca5; font-size: 14px; font-weight: bold; margin-bottom: 6px; }
        .campo input {
            width: 100%; padding: 14px 18px; border-radius: 16px; font-size: 15px; font-family: inherit;
            border: 2px solid #e8e1fb; background: #faf8ff; color: #444; transition: border .2s, box-shadow .2s;
        }
        .campo input:focus { outline: none; border-color: #a89fd4; box-shadow: 0 0 0 4px rgba(201,194,238,.35); }
        .campo .ayuda { color: #9b8ec4; font-size: 12px; margin-top: 6px; }
        .campo .error { color: #c53030; font-size: 13px; margin-top: 6px; }

        .btn-guardar {
            display: inline-block; border: none; cursor: pointer; font-family: inherit;
            background: linear-gradient(135deg, #8b5fd0, #c08bf0); color: white;
            padding: 14px 32px; border-radius: 30px; font-weight: bold; font-size: 15px;
            box-shadow: 0 8px 22px rgba(107,92,165,.35); transition: transform .25s, box-shadow .25s;
        }
        .btn-guardar:hover { transform: translateY(-3px) scale(1.04); box-shadow: 0 14px 30px rgba(107,92,165,.45); }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>

<nav>
    <x-logo />
    <div class="nav-links">
        @if(auth()->user()->role === 'cliente')
            <a href="{{ route('cliente.dashboard') }}">✦ Mi panel</a>
            <a href="{{ route('citas.create') }}">✦ Agendar cita</a>
            <a href="{{ route('citas.mias') }}">✦ Mis citas</a>
            <a href="{{ route('lista-espera.index') }}">✦ Lista de espera</a>
        @else
            <a href="{{ url('/') }}">✦ Volver a mi panel</a>
        @endif
        <a href="{{ route('perfil.edit') }}">✦ Mis datos</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">Cerrar sesión</button>
        </form>
    </div>
</nav>

<div class="container">

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert-error">
            Revisa estos datos:
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="hero">
        <h1>👤 Mis datos</h1>
        <p>Si escribiste algo mal al registrarte, aquí lo puedes corregir 💜</p>
    </div>

    <form method="POST" action="{{ route('perfil.update') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <h2>✦ Información personal</h2>
            <p class="sub">Usamos tu correo y tu WhatsApp para enviarte la confirmación de tus citas.</p>

            <div class="campo">
                <label for="name">Nombre completo</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name">
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="campo">
                <label for="email">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="campo">
                <label for="telefono">Celular (WhatsApp)</label>
                <input id="telefono" name="telefono" type="tel" value="{{ old('telefono', $user->telefono) }}" autocomplete="tel" placeholder="Ej: 3101234567">
                <div class="ayuda">Escríbelo igual que cuando te registraste, sin espacios.</div>
                @error('telefono') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="card">
            <h2>✦ Cambiar contraseña <span style="font-size:14px; color:#9b8ec4;">(opcional)</span></h2>
            <p class="sub">Si no quieres cambiarla, deja estos campos vacíos.</p>

            <div class="campo">
                <label for="password_actual">Contraseña actual</label>
                <input id="password_actual" name="password_actual" type="password" autocomplete="current-password">
                @error('password_actual') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="campo">
                <label for="password">Nueva contraseña</label>
                <input id="password" name="password" type="password" autocomplete="new-password">
                <div class="ayuda">Mínimo 8 caracteres.</div>
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="campo">
                <label for="password_confirmation">Repite la nueva contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
            </div>
        </div>

        <button type="submit" class="btn-guardar">✦ Guardar mis datos</button>
    </form>
</div>

</body>
</html>