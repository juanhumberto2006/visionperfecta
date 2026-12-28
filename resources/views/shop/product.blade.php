@extends('layouts.shop')

@section('title', $producto->nombre)
@section('descripcion', Str::limit($producto->descripcion_texto, 150))

@section('content')
    <nav aria-label="Ruta" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('shop.catalog') }}">Catálogo</a></li>
            <li class="breadcrumb-item"><a href="{{ route('shop.category', $producto->categoria_id) }}">{{ $producto->categoria->nombre }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $producto->nombre }}</li>
        </ol>
    </nav>

    <div class="row g-5 mb-5">
        <div class="col-md-6">
            <img src="{{ $producto->imagen_url }}" class="ficha-foto" alt="{{ $producto->nombre }}" onerror="this.onerror=null;this.src='{{ asset('img/sin-imagen.svg') }}'">
        </div>
        <div class="col-md-6">
            <h1>{{ $producto->nombre }}</h1>
            <p class="fs-3 precio mb-0">@pesos($producto->precio_publico)</p>
            <p class="text-muted">IVA incluido</p>
            <p style="white-space: pre-line; max-width: 60ch">{{ $producto->descripcion_texto }}</p>
            <p class="text-muted">Código {{ $producto->codigo }}</p>

            @if ($producto->stock > 0)
                <p>{{ $producto->stock <= 3 ? 'Quedan '.$producto->stock.' en existencia' : 'Disponible' }}</p>
                <form action="{{ route('cart.add') }}" method="POST" class="d-flex gap-2 align-items-end">
                    @csrf
                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                    <div>
                        <label for="cantidad" class="form-label">Cantidad</label>
                        <input type="number" id="cantidad" name="cantidad" class="form-control" style="width: 6rem" value="1" min="1" max="{{ $producto->stock }}">
                    </div>
                    <button type="submit" class="btn btn-primary">Agregar al carrito</button>
                </form>
            @else
                <p><strong>Agotado.</strong> Escríbenos a <a href="mailto:{{ config('tienda.email') }}">{{ config('tienda.email') }}</a> para saber cuándo llega.</p>
            @endif
        </div>
    </div>

    @if ($relacionados->isNotEmpty())
        <h2 class="mb-4">También en {{ $producto->categoria->nombre }}</h2>
        <div class="row row-cols-2 row-cols-lg-4 g-4">
            @foreach ($relacionados as $r)
                <div class="col"><x-tarjeta-producto :producto="$r" /></div>
            @endforeach
        </div>
    @endif
@endsection
