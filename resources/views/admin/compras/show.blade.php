@extends('adminlte::page')

@section('title', 'Compra N° '.$compra->id)

@section('content_header')
    <a href="{{ route('compras.index') }}">Compras</a>
    <h1>Compra N° {{ $compra->id }}</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-body">
            <p class="mb-0">
                <strong>Proveedor:</strong> {{ $compra->proveedor->empresa ?? 'Sin proveedor' }}<br>
                <strong>Fecha:</strong> {{ \Illuminate\Support\Carbon::parse($compra->fecha)->format('d/m/Y') }}<br>
                <strong>Estado:</strong> {{ ucfirst($compra->estado) }}<br>
                @if ($compra->sucursal)<strong>Entró en:</strong> {{ $compra->sucursal->nombre }}<br>@endif
                @if ($compra->observaciones)<strong>Observaciones:</strong> {{ $compra->observaciones }}@endif
            </p>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Producto</th><th>Lote</th><th>Vence</th><th class="text-right">Cantidad</th><th class="text-right">Quedan</th><th class="text-right">Precio</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    @foreach ($compra->detalles as $d)
                        <tr>
                            <td>{{ $d->producto->nombre ?? 'Producto #'.$d->producto_id }}</td>
                            <td>{{ $d->lote->codigo_lote ?? 'Sin lote' }}</td>
                            <td>{{ $d->lote?->fecha_vencimiento ? \Illuminate\Support\Carbon::parse($d->lote->fecha_vencimiento)->format('d/m/Y') : 'No vence' }}</td>
                            <td class="text-right">{{ $d->cantidad }}</td>
                            <td class="text-right">{{ $d->lote->cantidad_actual ?? 0 }}</td>
                            <td class="text-right">@pesos($d->precio_unitario)</td>
                            <td class="text-right">@pesos($d->subtotal)</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th colspan="6" class="text-right">Total</th><th class="text-right">@pesos($compra->total)</th></tr></tfoot>
            </table>
        </div>
    </div>
@stop
