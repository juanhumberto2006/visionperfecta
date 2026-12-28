@extends('layouts.shop')

@section('title', 'Mis pedidos')

@section('content')
    <h1 class="mb-4">Mis pedidos</h1>
    @if ($pedidos->isEmpty())
        <p>Todavía no has hecho pedidos.</p>
        <a href="{{ route('shop.catalog') }}" class="btn btn-primary">Ver catálogo</a>
    @else
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Número</th><th>Fecha</th><th>Estado</th><th>Pago</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                    @foreach ($pedidos as $p)
                        <tr>
                            <td><a href="{{ route('pedidos.show', $p->referencia) }}">{{ $p->referencia }}</a></td>
                            <td>{{ $p->created_at->format('d/m/Y') }}</td>
                            <td>{{ ucfirst($p->estado) }}</td>
                            <td>{{ $p->pagado_en ? 'Confirmado' : 'Sin confirmar' }}</td>
                            <td class="text-end">@pesos($p->total)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $pedidos->links() }}
    @endif
@endsection
