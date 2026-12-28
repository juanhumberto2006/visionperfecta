<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Producto;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /** /home: cada quien a su lugar. */
    public function inicio(Request $request)
    {
        return redirect()->route($request->user()->is_admin ? 'admin.index' : 'shop.index');
    }

    public function index()
    {
        $ventas = fn () => Compra::ventas()->where('estado', '!=', 'cancelado');
        $productos = Producto::activos()->conStock()->get();
        $bajos = $productos->filter(fn ($p) => $p->stock <= $p->stock_minimo)->sortBy('stock');

        // Pedidos de los últimos 14 días, con los días sin ventas en cero.
        $porDia = $ventas()->where('created_at', '>=', today()->subDays(13))->get(['created_at', 'total'])
            ->groupBy(fn ($c) => $c->created_at->toDateString())->map->sum('total');
        $serie = collect(range(13, 0))->map(fn ($d) => today()->subDays($d))
            ->map(fn ($f) => ['dia' => $f->format('d/m'), 'total' => (float) ($porDia[$f->toDateString()] ?? 0)]);

        return view('admin.index', [
            'cobradoMes' => $ventas()->where('pagado_en', '>=', now()->startOfMonth())->sum('total'),
            'porCobrar' => $ventas()->whereNull('pagado_en')->sum('total'),
            'pendientes' => $ventas()->where('estado', 'pendiente')->count(),
            'totalBajos' => $bajos->count(),
            'bajos' => $bajos->take(8),
            'recientes' => Compra::ventas()->latest('id')->take(6)->get(),
            'serie' => $serie,
        ]);
    }
}
