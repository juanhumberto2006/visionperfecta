@extends('adminlte::page')

@section('title', 'Pedido '.$pedido->referencia)

@section('content_header')
    <a href="{{ route('admin.pedidos.index') }}">Pedidos</a>
    <h1>{{ $pedido->referencia }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body table-responsive p-0">
                    <table class="table mb-0">
                        <thead><tr><th>Producto</th><th>Lote</th><th class="text-right">Cantidad</th><th class="text-right">Precio con IVA</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                            @foreach ($pedido->detalles as $d)
                                <tr>
                                    <td>{{ $d->producto->nombre ?? 'Producto #'.$d->producto_id }}</td>
                                    <td>{{ $d->lote->codigo_lote ?? 'Sin lote' }}</td>
                                    <td class="text-right">{{ $d->cantidad }}</td>
                                    <td class="text-right">@pesos($d->precio_unitario)</td>
                                    <td class="text-right">@pesos($d->subtotal)</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="4" class="text-right">Base sin IVA</td><td class="text-right">@pesos($pedido->subtotal)</td></tr>
                            <tr><td colspan="4" class="text-right">IVA ({{ (float) $pedido->iva_porcentaje }}%)</td><td class="text-right">@pesos($pedido->iva)</td></tr>
                            <tr><th colspan="4" class="text-right">Total</th><th class="text-right">@pesos($pedido->total)</th></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <p><strong>Estado</strong><br>{{ ucfirst($pedido->estado) }}</p>
                    <p><strong>Pago</strong><br>{{ $pedido->metodo_pago_texto }}, {{ $pedido->pagado_en ? 'confirmado el '.$pedido->pagado_en->format('d/m/Y H:i') : 'sin confirmar' }}</p>
                    <p><strong>Entrega</strong><br>{{ $pedido->nombre_cliente }}<br>{{ $pedido->direccion_cliente }}<br>{{ $pedido->telefono_cliente }}<br>{{ $pedido->email_cliente }}</p>

                    @if (! $pedido->pagado_en && $pedido->estado !== 'cancelado')
                        <form method="POST" action="{{ route('admin.pedidos.pago', $pedido->id) }}" class="mb-2" onsubmit="return confirm('¿Confirmas que recibiste @pesos($pedido->total)?')">
                            @csrf<button class="btn btn-success btn-block">Confirmar pago</button>
                        </form>
                    @endif
                    @foreach ($pedido->siguientesEstados() as $e)
                        <form method="POST" action="{{ route('admin.pedidos.estado', $pedido->id) }}" class="mb-2" @if ($e === 'cancelado') onsubmit="return confirm('Se cancelará el pedido y sus unidades volverán al inventario. ¿Continuar?')" @endif>
                            @csrf<input type="hidden" name="estado" value="{{ $e }}">
                            <button class="btn btn-block {{ $e === 'cancelado' ? 'btn-outline-danger' : 'btn-dark' }}">{{ ['enviado' => 'Marcar como enviado', 'entregado' => 'Marcar como entregado', 'cancelado' => 'Cancelar pedido'][$e] }}</button>
                        </form>
                    @endforeach
                    <a href="{{ route('checkout.factura', $pedido->referencia) }}">Descargar comprobante</a>
                </div>
            </div>
        </div>
    </div>
@stop
