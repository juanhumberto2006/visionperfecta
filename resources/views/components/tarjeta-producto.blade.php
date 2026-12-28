@props(['producto'])
<article class="producto">
    <a class="foto" href="{{ route('shop.product', $producto->id) }}" tabindex="-1" aria-hidden="true">
        <img src="{{ $producto->imagen_url }}" alt="" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('img/sin-imagen.svg') }}'">
    </a>
    <a class="nombre" href="{{ route('shop.product', $producto->id) }}">{{ $producto->nombre }}</a>
    <span class="categoria">{{ $producto->categoria->nombre }}</span>
    <div class="pie">
        <span class="precio">@pesos($producto->precio_publico)</span>
        @if ($producto->stock > 0)
            <form action="{{ route('cart.add') }}" method="POST">
                @csrf
                <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                <input type="hidden" name="cantidad" value="1">
                <button type="submit" class="btn btn-sm btn-primary" aria-label="Agregar {{ $producto->nombre }} al carrito">Agregar</button>
            </form>
        @else
            <span class="agotado">Agotado</span>
        @endif
    </div>
</article>
