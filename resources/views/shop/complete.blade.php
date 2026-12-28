@extends('layouts.shop')

@section('title', 'Pedido '.$compra->referencia)

@section('content')
    @if (session('pedido_nuevo'))
        <h1>Recibimos tu pedido</h1>
        <p>
            @if (session('correo_enviado'))
                Enviamos el resumen a <strong>{{ $compra->email_cliente }}</strong>.
            @else
                Guarda el número <strong>{{ $compra->referencia }}</strong> para consultarlo.
            @endif
        </p>
    @else
        <h1>Pedido {{ $compra->referencia }}</h1>
    @endif

    @if ($compra->metodo_pago === 'transferencia' && ! $compra->pagado_en && $compra->estado === 'pendiente')
        <div class="alert alert-warning">
            <strong>Falta tu transferencia por @pesos($compra->total).</strong><br>
            @if (config('tienda.datos_transferencia'))
                {{ config('tienda.datos_transferencia') }}. Escribe {{ $compra->referencia }} como referencia.
            @else
                Escríbenos al {{ config('tienda.telefono') }} o a {{ config('tienda.email') }} para darte los datos de la cuenta.
            @endif
        </div>
    @endif

    <div class="row g-5 mt-1">
        <div class="col-lg-7">
            <table class="table">
                <thead><tr><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                    @foreach ($detalles as $d)
                        <tr><td>{{ $d->nombre }}</td><td class="text-end">{{ $d->cantidad }}</td><td class="text-end">@pesos($d->subtotal)</td></tr>
                    @endforeach
                </tbody>
            </table>
            <div class="resumen"><x-totales :subtotal="$compra->subtotal" :iva="$compra->iva" :total="$compra->total" :porcentaje="$compra->iva_porcentaje" /></div>
        </div>
        <div class="col-lg-5">
            <p><strong>Número</strong><br>{{ $compra->referencia }}</p>
            <p><strong>Fecha</strong><br>{{ $compra->created_at->format('d/m/Y H:i') }}</p>
            <p><strong>Estado</strong><br>{{ ucfirst($compra->estado) }}</p>
            <p><strong>Pago</strong><br>{{ $compra->metodo_pago_texto }}, {{ $compra->pagado_en ? 'confirmado' : 'sin confirmar' }}</p>
            <p><strong>Entrega</strong><br>{{ $compra->nombre_cliente }}<br>{{ $compra->direccion_cliente }}<br>{{ $compra->telefono_cliente }}</p>
            <a href="{{ route('checkout.factura', $compra->referencia) }}" class="btn btn-outline-primary">Descargar comprobante</a>
            <a href="{{ route('pedidos.index') }}" class="btn btn-link">Mis pedidos</a>
        </div>
    </div>
@endsection
