<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SGCV')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: #f5f7fa; }
        .brand { color: #0d6efd; font-weight: 700; letter-spacing: .08em; }
    </style>
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand brand" href="{{ url('/') }}">SGCV</a>
                @auth
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                        aria-controls="mainNav" aria-expanded="false" aria-label="Mostrar navegación">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="mainNav">
                        <ul class="navbar-nav me-auto">
                            <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Inicio</a></li>
                            @if (auth()->user()->role === 'administrador')
                                <li class="nav-item"><a class="nav-link" href="{{ route('usuarios.index') }}">Usuarios</a></li>
                            @endif
                            @if (in_array(auth()->user()->role, ['administrador', 'recepcionista'], true))
                                <li class="nav-item"><a class="nav-link" href="{{ route('clientes.index') }}">Clientes y mascotas</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('citas.index') }}">Citas</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('comprobantes.index') }}">Comprobantes</a></li>
                                <li class="nav-item"><a class="nav-link" href="{{ route('reportes.index') }}">Reportes</a></li>
                            @endif
                            @if (in_array(auth()->user()->role, ['administrador', 'veterinario'], true))
                                <li class="nav-item"><a class="nav-link" href="{{ route('historias.index') }}">Historias clínicas</a></li>
                            @endif
                            @if (in_array(auth()->user()->role, ['administrador', 'veterinario', 'recepcionista'], true))
                                <li class="nav-item"><a class="nav-link" href="{{ route('inventario.index') }}">Inventario</a></li>
                            @endif
                        </ul>
                        <form method="POST" action="{{ route('logout') }}" class="ms-lg-auto">
                            @csrf
                            <button class="btn btn-outline-light btn-sm" type="submit">Cerrar sesión</button>
                        </form>
                    </div>
                @endauth
            </div>
        </nav>
    </header>

    <main class="container py-4">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>