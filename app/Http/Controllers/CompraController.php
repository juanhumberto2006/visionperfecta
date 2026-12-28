<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Compras a proveedores. Los pedidos de clientes están en PedidoController. */
class CompraController extends Controller
{
    public function index()
    {
        $compras = Compra::aProveedor()->with('proveedor')->latest('id')->get();

        return view('admin.compras.index', compact('compras'));
    }

    public function create()
    {
        $proveedores = Proveedor::orderBy('empresa')->get();

        return view('admin.compras.create', compact('proveedores'));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'proveedor_id' => 'required|exists:proveedors,id',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string|max:255',
        ]);

        $compra = Compra::create($datos + [
            'tipo' => Compra::COMPRA,
            'user_id' => $request->user()->id,
            'total' => 0,
            'estado' => 'pendiente',
        ]);

        return redirect()->route('compras.edit', $compra->id)
            ->with('mensaje', 'Compra registrada. Ahora agrega los productos.')
            ->with('icono', 'success');
    }

    public function show($id)
    {
        $compra = Compra::aProveedor()->with('proveedor', 'sucursal', 'detalles.producto', 'detalles.lote')->findOrFail($id);

        return view('admin.compras.show', compact('compra'));
    }

    public function edit($id)
    {
        $compra = Compra::aProveedor()->with('proveedor')->findOrFail($id);

        if ($compra->estado !== 'pendiente') {
            return redirect()->route('compras.show', $compra->id);
        }

        return view('admin.compras.edit', compact('compra'));
    }

    public function destroy($id)
    {
        $compra = Compra::aProveedor()->findOrFail($id);

        if ($compra->estado !== 'pendiente') {
            return back()->with('mensaje', 'Esta compra ya entró al inventario y no se puede eliminar.')->with('icono', 'error');
        }

        DB::transaction(function () use ($compra) {
            $lotes = $compra->detalles()->with('lote')->get()->pluck('lote')->filter();
            $compra->delete();
            $lotes->each->delete();
        });

        return redirect()->route('compras.index')->with('mensaje', 'Compra eliminada')->with('icono', 'success');
    }
}
