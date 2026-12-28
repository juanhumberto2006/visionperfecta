@extends('layouts.shop')

@section('portada')
    <section class="optotipo">
        <h1><span class="l1">Ve</span> <span class="l2">bien</span> <span class="l3">todo el día</span></h1>
    </section>
    <div class="bajo-cartel">
        <div class="container d-md-flex align-items-center justify-content-between">
            <p>Monturas, gafas de sol y lentes para lectura, deporte y pantalla. Pagas al recibir o por transferencia.</p>
            <a href="{{ route('shop.catalog') }}" class="btn btn-primary btn-lg mt-3 mt-md-0">Ver catálogo</a>
        </div>
    </div>
@endsection

@section('content')
    <h2 class="mb-4">Disponibles ahora</h2>
    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-5">
        @forelse ($productos as $producto)
            <div class="col"><x-tarjeta-producto :producto="$producto" /></div>
        @empty
            <p class="w-100">Todavía no hay productos con existencias. <a href="{{ route('shop.catalog') }}">Mira el catálogo completo</a>.</p>
        @endforelse
    </div>

    <h2 class="mb-3">Busca por categoría</h2>
    <ul class="lista-categorias">
        @foreach ($categorias as $categoria)
            <li><a href="{{ route('shop.category', $categoria->id) }}">{{ $categoria->nombre }} <small>{{ $categoria->productos_count }}</small></a></li>
        @endforeach
    </ul>
@endsection
