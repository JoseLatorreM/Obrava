<!DOCTYPE html>
<html lang="es-CL">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Baja de correo — OBRAVA.CL</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <style>
        body { margin: 0; background: #F8FAFC; color: #0B1F3B; font-family: Inter, Arial, sans-serif; }
        .wrap { max-width: 32rem; margin: 4rem auto; padding: 0 1rem; }
        .card { background: #fff; border: 1px solid #CBD5E1; border-radius: 12px; padding: 2rem; }
        h1 { font-size: 1.25rem; margin: 0 0 .75rem; }
        p { font-size: .9rem; line-height: 1.6; color: #64748B; margin: 0 0 .75rem; }
        a { color: #0B1F3B; font-weight: 700; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <h1>Listo, te dimos de baja</h1>
            <p>El correo <strong>{{ $email }}</strong> no volverá a recibir campañas de OBRAVA.CL.</p>
            <p>Si fue un error, escríbenos a <a href="mailto:ventas@obrava.cl">ventas@obrava.cl</a> y lo revertimos.</p>
            <p><a href="{{ route('catalogo') }}">Volver al catálogo</a></p>
        </div>
    </div>
</body>
</html>
