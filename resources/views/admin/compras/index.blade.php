@extends('adminlte::page')

@section('title', 'Compras')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Compras a proveedores</h1>
        <a href="{{ route('compras.create') }}" class="btn btn-dark">Registrar compra</a>
    </div>
@stop

@section('content')
    <div class="card">
        <div class="card-body table-responsive">
            <table id="tabla" class="table table-hover">
                <thead><tr><th>N°</th><th>Proveedor</th><th>Fecha</th><th>Estado</th><th class="text-right">Total</th><th>Acciones</th></tr></thead>
                <tbody>
                    @foreach ($compras as $c)
                        <tr>
                            <td>{{ $c->id }}</td>
                            <td>{{ $c->proveedor->empresa ?? 'Sin proveedor' }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($c->fecha)->format('d/m/Y') }}</td>
                            <td>{{ ucfirst($c->estado) }}</td>
                            <td class="text-right" data-order="{{ $c->total }}">@pesos($c->total)</td>
                            <td>
                                @if ($c->estado === 'pendiente')
                                    <a href="{{ route('compras.edit', $c->id) }}" class="btn btn-sm btn-dark">Continuar</a>
                                    <form method="POST" action="{{ route('compras.destroy', $c->id) }}" class="d-inline" onsubmit="return confirm('¿Eliminar esta compra pendiente?')">
                                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                    </form>
                                @else
                                    <a href="{{ route('compras.show', $c->id) }}" class="btn btn-sm btn-outline-dark">Ver</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('js')@include('admin.partials.tabla')@stop
