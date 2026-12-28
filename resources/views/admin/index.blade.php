@extends('adminlte::page')

@section('title', 'Panel')

@section('content_header')<h1>Panel</h1>@stop

@section('content')
    <div class="row">
        @foreach ([
            ['Cobrado este mes', \App\Support\Dinero::formato($cobradoMes), route('admin.pedidos.index')],
            ['Por cobrar', \App\Support\Dinero::formato($porCobrar), route('admin.pedidos.index')],
            ['Pedidos pendientes', $pendientes, route('admin.pedidos.index')],
            ['Productos con stock bajo', $totalBajos, route('productos.index')],
        ] as [$texto, $valor, $url])
            <div class="col-lg-3 col-6">
                <a href="{{ $url }}" class="card card-body text-dark">
                    <span>{{ $texto }}</span>
                    <span style="font-size: 1.7rem; font-weight: 700">{{ $valor }}</span>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Pedidos por día, últimos 14 días (con IVA)</h3></div>
        <div class="card-body">
            @if ($serie->sum('total') > 0)
                <div style="height: 240px"><canvas id="ventas" role="img" aria-label="Barras con el valor de los pedidos de cada día"></canvas></div>
                <details class="mt-2">
                    <summary>Ver como tabla</summary>
                    <table class="table table-sm" style="max-width: 320px">
                        @foreach ($serie as $s)<tr><td>{{ $s['dia'] }}</td><td class="text-right">@pesos($s['total'])</td></tr>@endforeach
                    </table>
                </details>
            @else
                <p class="mb-0">Sin pedidos en los últimos 14 días.</p>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Stock bajo</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table mb-0">
                        <thead><tr><th>Producto</th><th class="text-right">Hay</th><th class="text-right">Mínimo</th></tr></thead>
                        <tbody>
                            @forelse ($bajos as $p)
                                <tr><td><a href="{{ route('producto.show', $p->id) }}">{{ $p->nombre }}</a></td><td class="text-right">{{ $p->stock }}</td><td class="text-right">{{ $p->stock_minimo }}</td></tr>
                            @empty
                                <tr><td colspan="3">Todos los productos superan su mínimo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer"><a href="{{ route('compras.create') }}">Registrar una compra</a></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Pedidos recientes</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table mb-0">
                        <thead><tr><th>Pedido</th><th>Cliente</th><th>Estado</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                            @forelse ($recientes as $p)
                                <tr><td><a href="{{ route('admin.pedidos.show', $p->id) }}">{{ $p->referencia }}</a></td><td>{{ $p->nombre_cliente }}</td><td>{{ ucfirst($p->estado) }}</td><td class="text-right">@pesos($p->total)</td></tr>
                            @empty
                                <tr><td colspan="4">Aquí aparecerán los pedidos de la tienda.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    @if ($serie->sum('total') > 0)
        <script>
            (function () {
                const serie = @json($serie);
                const lienzo = document.getElementById('ventas');
                if (!window.Chart) { document.querySelector('details').open = true; lienzo.parentElement.hidden = true; return; }
                const pesos = v => '$' + Number(v).toLocaleString('es-CO', { maximumFractionDigits: 0 });
                new Chart(lienzo, {
                    type: 'bar',
                    data: { labels: serie.map(s => s.dia), datasets: [{ data: serie.map(s => s.total), backgroundColor: '#2f9e64', borderRadius: 4, maxBarThickness: 28 }] },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => pesos(c.parsed.y) } } },
                        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { callback: pesos, maxTicksLimit: 5 }, grid: { color: '#e6ebe9' } } },
                    },
                });
            })();
        </script>
    @endif
@stop
