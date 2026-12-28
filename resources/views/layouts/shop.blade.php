<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif{{ config('tienda.nombre') }}</title>
    <meta name="description" content="@yield('descripcion', 'Monturas, gafas de sol y lentes en '.config('tienda.nombre').'.')">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <a class="saltar" href="#contenido">Ir al contenido</a>

    <nav class="navbar navbar-expand-lg cabecera">
        <div class="container">
            <a class="navbar-brand" href="{{ route('shop.index') }}">
                <img src="{{ asset('img/logo.svg') }}" alt="">{{ config('tienda.nombre') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="{{ route('shop.catalog') }}">Catálogo</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Categorías</a>
                        <ul class="dropdown-menu">
                            @foreach ($menuCategorias as $c)
                                <li><a class="dropdown-item" href="{{ route('shop.category', $c->id) }}">{{ $c->nombre }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                </ul>

                <form class="d-flex flex-grow-1 mx-lg-4 my-2 my-lg-0" action="{{ route('shop.search') }}" method="GET" role="search">
                    <input class="form-control me-2" type="search" name="query" value="{{ request('query') }}" placeholder="Buscar por marca, modelo o código" aria-label="Buscar productos">
                    <button class="btn btn-outline-primary" type="submit">Buscar</button>
                </form>

                <ul class="navbar-nav align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('cart.index') }}">Carrito
                            @if ($unidadesCarrito > 0)<span class="cuenta-carrito">{{ $unidadesCarrito }}</span>@endif
                        </a>
                    </li>
                    @guest
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Iniciar sesión</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Crear cuenta</a></li>
                    @else
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ Auth::user()->name }}</a>
                            <div class="dropdown-menu dropdown-menu-end">
                                @if (Auth::user()->is_admin)
                                    <a class="dropdown-item" href="{{ route('admin.index') }}">Panel de administración</a>
                                @endif
                                <a class="dropdown-item" href="{{ route('pedidos.index') }}">Mis pedidos</a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button class="dropdown-item" type="submit">Cerrar sesión</button>
                                </form>
                            </div>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main id="contenido">
        @yield('portada')
        <div class="container pt-4">
            @foreach (['success' => 'success', 'error' => 'danger'] as $clave => $tipo)
                @if (session($clave))
                    <div class="alert alert-{{ $tipo }}" role="alert">{{ session($clave) }}</div>
                @endif
            @endforeach
            @yield('content')
        </div>
    </main>

    <footer class="pie-pagina">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-5">
                    <strong>{{ config('tienda.nombre') }}</strong>
                    <p class="mb-0">{{ config('tienda.direccion') }}</p>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('shop.catalog') }}">Catálogo</a><br>
                    <a href="{{ route('cart.index') }}">Carrito</a><br>
                    @auth<a href="{{ route('pedidos.index') }}">Mis pedidos</a>@endauth
                </div>
                <div class="col-md-4">
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('tienda.telefono')) }}">{{ config('tienda.telefono') }}</a><br>
                    <a href="mailto:{{ config('tienda.email') }}">{{ config('tienda.email') }}</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
