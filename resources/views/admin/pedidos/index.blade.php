@extends('adminlte::page')

@section('title', 'Pedidos')

@section('content_header')<h1>Pedidos</h1>@stop

@section('content')
    <div class="card">
        <div class="card-body table-responsive">
            <table id="tabla" class="table table-hover">
                <thead><tr><th>Pedido</th><th>Fecha</th><th>Cliente</th><th>Estado</th><th>Pago</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    @foreach ($pedidos as $p)
                        <tr>
                            <td><a href="{{ route('admin.pedidos.show', $p->id) }}">{{ $p->referencia }}</a></td>
                            <td data-order="{{ $p->created_at->timestamp }}">{{ $p->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $p->nombre_cliente }}</td>
                            <td>{{ ucfirst($p->estado) }}</td>
                            <td>{{ $p->metodo_pago_texto }}, {{ $p->pagado_en ? 'confirmado' : 'sin confirmar' }}</td>
                            <td class="text-right" data-order="{{ $p->total }}">@pesos($p->total)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('js')@include('admin.partials.tabla', ['orden' => 1])@stop
