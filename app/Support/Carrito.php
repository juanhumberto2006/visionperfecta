<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

/**
 * Carrito en sesión. Solo guarda [producto_id => cantidad]; el precio, el
 * nombre y el stock se leen siempre de la base de datos.
 */
class Carrito
{
    public function cantidades(): array
    {
        // Los carritos de la versión anterior guardaban un arreglo por producto.
        return collect(Session::get('cart', []))
            ->map(fn ($v) => (int) (is_array($v) ? ($v['cantidad'] ?? 0) : $v))
            ->filter(fn ($c) => $c > 0)
            ->all();
    }

    public function unidades(): int
    {
        return array_sum($this->cantidades());
    }

    public function poner(int $id, int $cantidad): void
    {
        $cart = $this->cantidades();
        $cart[$id] = $cantidad;
        Session::put('cart', $cart);
    }

    public function quitar(int $id): void
    {
        $cart = $this->cantidades();
        unset($cart[$id]);
        Session::put('cart', $cart);
    }

    public function vaciar(): void
    {
        Session::forget('cart');
    }

    /** Líneas vigentes: producto, cantidad, precio (con IVA), total y si alcanza el stock. */
    public function lineas(): Collection
    {
        $cart = $this->cantidades();

        return Producto::activos()->conStock()->whereIn('id', array_keys($cart))->get()
            ->map(fn (Producto $p) => (object) [
                'producto' => $p,
                'cantidad' => $cart[$p->id],
                'precio' => $p->precio_publico,
                'total' => $p->precio_publico * $cart[$p->id],
                'alcanza' => $p->stock >= $cart[$p->id],
            ]);
    }
}
