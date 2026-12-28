<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Support\Carrito;
use App\Support\Dinero;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private Carrito $carrito) {}

    public function index()
    {
        $lineas = $this->carrito->lineas();
        $total = $lineas->sum('total');
        [$subtotal, $iva] = Dinero::desglosar($total);

        return view('shop.cart', compact('lineas', 'total', 'subtotal', 'iva'));
    }

    public function add(Request $request)
    {
        $datos = $request->validate([
            'producto_id' => 'required|integer',
            'cantidad' => 'required|integer|min:1|max:9999',
        ]);

        $actual = $this->carrito->cantidades()[$datos['producto_id']] ?? 0;

        return $this->guardar($datos['producto_id'], $actual + $datos['cantidad'], 'Producto agregado al carrito');
    }

    public function update(Request $request)
    {
        $datos = $request->validate([
            'producto_id' => 'required|integer',
            'cantidad' => 'required|integer|min:1|max:9999',
        ]);

        return $this->guardar($datos['producto_id'], $datos['cantidad'], 'Cantidad actualizada');
    }

    private function guardar(int $id, int $cantidad, string $mensaje)
    {
        $producto = Producto::activos()->conStock()->findOrFail($id);

        if ($producto->stock < 1) {
            return back()->with('error', "{$producto->nombre} está agotado.");
        }
        if ($cantidad > $producto->stock) {
            return back()->with('error', "Solo hay {$producto->stock} unidades disponibles de {$producto->nombre}.");
        }

        $this->carrito->poner($id, $cantidad);

        return redirect()->route('cart.index')->with('success', $mensaje);
    }

    public function remove(int $id)
    {
        $this->carrito->quitar($id);

        return redirect()->route('cart.index')->with('success', 'Producto eliminado del carrito');
    }

    public function clear()
    {
        $this->carrito->vaciar();

        return redirect()->route('cart.index')->with('success', 'Carrito vaciado');
    }
}
