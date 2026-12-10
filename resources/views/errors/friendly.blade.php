{{-- Página de error autónoma: sin layout, sin Vite y sin consultas, para que se vea aunque falle la base o los assets. --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Algo salió mal · Delicias SN</title>
    <link rel="icon" href="{{ asset('img/icono_delicias.png') }}" type="image/png">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: #fbf5ee; color: #3b2a2a; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        .card { width: 100%; max-width: 30rem; border-radius: 2rem; background: #fff; padding: 2.5rem 1.75rem; text-align: center; box-shadow: 0 18px 50px rgba(107, 45, 60, .12); }
        .logo { width: 4.5rem; height: 4.5rem; border-radius: 1.25rem; }
        .kicker { margin: 1.5rem 0 0; color: #c98b8b; font-size: .72rem; font-weight: 700; letter-spacing: .18em; text-transform: uppercase; }
        h1 { margin: .6rem 0 0; color: #6b2d3c; font-family: Georgia, "Times New Roman", serif; font-size: 2rem; line-height: 1.15; font-weight: 600; }
        p.message { margin: 1rem 0 0; color: rgba(59, 42, 42, .7); font-size: 1rem; line-height: 1.65; }
        .actions { margin-top: 2rem; display: grid; gap: .75rem; }
        .btn { display: block; border-radius: 999px; padding: .95rem 1.25rem; font-size: .95rem; font-weight: 700; text-decoration: none; cursor: pointer; border: 0; font-family: inherit; }
        .btn-primary { background: #6b2d3c; color: #fff; }
        .btn-primary:hover { background: #3b2a2a; }
        .btn-secondary { background: #f4d9d5; color: #6b2d3c; }
        .btn-secondary:hover { background: #ecc8c2; }
        @media (min-width: 480px) { .actions { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
    <main class="card" role="alert">
        <img src="{{ asset('img/icono_delicias.png') }}" alt="Delicias SN" class="logo">
        <p class="kicker">Algo salió mal</p>
        <h1>Se nos quemó una tanda</h1>
        <p class="message">{{ $message }}</p>
        <div class="actions">
            <button type="button" class="btn btn-secondary" onclick="history.length > 1 ? history.back() : window.location.assign('{{ url('/') }}')">← Volver</button>
            <a href="{{ url('/') }}" class="btn btn-primary">Ir al inicio</a>
        </div>
    </main>
</body>
</html>
