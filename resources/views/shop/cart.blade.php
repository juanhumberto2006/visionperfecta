@extends('layouts.shop')

@section('title', 'Carrito')

@section('content')
    <h1 class="mb-4">Carrito</h1>

    @if ($lineas->isEmpty())
        <p>Tu carrito está vacío.</p>
        <a href="{{ route('shop.catalog') }}" class="btn btn-primary">Ver catálogo</a>
    @else
        <div class="row g-5">
            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Producto</th><th>Cantidad</th><th class="text-end">Total</th><th><span class="visually-hidden">Quitar</span></th></tr></thead>
                        <tbody>
                            @foreach ($lineas as $l)
                                <tr>
                                    <td>
                                        <div class="d-flex gap-3 align-items-center">
                                            <img class="miniatura d-none d-sm-block" src="{{ $l->producto->imagen_url }}" alt="" onerror="this.onerror=null;this.src='{{ asset('img/sin-imagen.svg') }}'">
                                            <div>
                                                <a href="{{ route('shop.product', $l->producto->id) }}">{{ $l->producto->nombre }}</a><br>
                                                <span class="text-muted">@pesos($l->precio) c/u</span>
                                                @unless ($l->alcanza)
                                                    <br><strong class="text-danger">{{ $l->producto->stock > 0 ? 'Solo quedan '.$l->producto->stock : 'Agotado: quítalo para continuar' }}</strong>
                                                @endunless
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <form action="{{ route('cart.update') }}" method="POST" class="d-flex gap-2">
                                            @csrf
                                            <input type="hidden" name="producto_id" value="{{ $l->producto->id }}">
                                            <input type="number" name="cantidad" value="{{ $l->cantidad }}" min="1" max="{{ max(1, $l->producto->stock) }}" class="form-control form-control-sm" style="width: 5rem" aria-label="Cantidad de {{ $l->producto->nombre }}" onchange="this.form.submit()">
                                            <noscript><button class="btn btn-sm btn-outline-primary">Actualizar</button></noscript>
                                        </form>
                                    </td>
                                    <td class="text-end">@pesos($l->total)</td>
                                    <td class="text-end">
                                        <form action="{{ route('cart.remove', $l->producto->id) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-link" aria-label="Quitar {{ $l->producto->nombre }}">Quitar</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="{{ route('shop.catalog') }}" class="btn btn-outline-primary">Seguir comprando</a>
                    <form action="{{ route('cart.clear') }}" method="POST">@csrf @method('DELETE')<button class="btn btn-link">Vaciar carrito</button></form>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="resumen">
                    <x-totales :subtotal="$subtotal" :iva="$iva" :total="$total" />
                    @if ($lineas->contains('alcanza', false))
                        <p class="mt-3 mb-0">Ajusta las cantidades marcadas para continuar.</p>
                    @else
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary w-100 mt-3">Continuar con el pedido</a>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endsection
