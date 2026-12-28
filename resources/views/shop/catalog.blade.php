@extends('layouts.shop')

@section('title', $titulo)

@section('content')
    <div class="d-md-flex align-items-end justify-content-between mb-4">
        <div>
            <h1 class="mb-1">{{ $titulo }}</h1>
            <span class="text-muted">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}</span>
        </div>
        <form method="GET" class="mt-3 mt-md-0">
            @if (request('query'))<input type="hidden" name="query" value="{{ request('query') }}">@endif
            <label class="visually-hidden" for="orden">Ordenar</label>
            <select class="form-select" id="orden" name="orden" onchange="this.form.submit()">
                @foreach (['recientes' => 'Más recientes', 'precio_asc' => 'Menor precio', 'precio_desc' => 'Mayor precio', 'nombre' => 'Nombre'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected($orden === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-outline-primary mt-2">Ordenar</button></noscript>
        </form>
    </div>

    <div class="row g-4">
        <nav class="col-md-3" aria-label="Categorías">
            <div class="filtro">
                <a href="{{ route('shop.catalog') }}" class="{{ request()->routeIs('shop.catalog') ? 'activa' : '' }}">Todas</a>
                @foreach ($categorias as $c)
                    <a href="{{ route('shop.category', $c->id) }}" class="{{ $categoria?->id === $c->id ? 'activa' : '' }}">{{ $c->nombre }}</a>
                @endforeach
            </div>
        </nav>
        <div class="col-md-9">
            <div class="row row-cols-2 row-cols-lg-3 g-4">
                @forelse ($productos as $producto)
                    <div class="col"><x-tarjeta-producto :producto="$producto" /></div>
                @empty
                    <p class="w-100">No encontramos productos. Prueba con otra palabra o <a href="{{ route('shop.catalog') }}">mira todo el catálogo</a>.</p>
                @endforelse
            </div>
            <div class="mt-5">{{ $productos->links() }}</div>
        </div>
    </div>
@endsection
