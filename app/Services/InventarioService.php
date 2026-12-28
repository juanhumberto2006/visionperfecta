<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\InventarioSucursalLote;
use App\Models\Lote;
use App\Models\Movimiento_Inventario;
use App\Models\Producto;
use RuntimeException;

/** Todos los métodos deben llamarse dentro de una transacción. */
class InventarioService
{
    /**
     * Descuenta unidades usando primero los lotes que vencen antes y luego los más antiguos.
     *
     * @return array<int, array{lote: Lote, cantidad: int}>
     */
    public function descontar(Producto $producto, int $cantidad, Compra $venta): array
    {
        $lotes = Lote::vigentes()
            ->where('producto_id', $producto->id)
            ->orderByRaw('fecha_vencimiento is null')
            ->orderBy('fecha_vencimiento')
            ->orderBy('fecha_entrada')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($lotes->sum('cantidad_actual') < $cantidad) {
            throw new RuntimeException("Solo quedan {$lotes->sum('cantidad_actual')} unidades de {$producto->nombre}.");
        }

        $usados = [];
        foreach ($lotes as $lote) {
            if ($cantidad === 0) {
                break;
            }
            $tomar = min($cantidad, $lote->cantidad_actual);
            $lote->decrement('cantidad_actual', $tomar);
            $this->descontarDeSucursales($lote, $tomar, $venta);
            $usados[] = ['lote' => $lote, 'cantidad' => $tomar];
            $cantidad -= $tomar;
        }

        return $usados;
    }

    private function descontarDeSucursales(Lote $lote, int $cantidad, Compra $venta): void
    {
        $filas = InventarioSucursalLote::where('lote_id', $lote->id)
            ->where('cantidad_en_sucursal', '>', 0)
            ->orderByDesc('cantidad_en_sucursal')
            ->lockForUpdate()
            ->get();

        foreach ($filas as $fila) {
            if ($cantidad === 0) {
                return;
            }
            $tomar = min($cantidad, $fila->cantidad_en_sucursal);
            $fila->decrement('cantidad_en_sucursal', $tomar);
            $this->mover('salida', $lote, $fila->sucursal_id, $tomar, $venta, "Venta {$venta->referencia}");
            $cantidad -= $tomar;
        }

        // Unidades del lote que nunca se asignaron a una sucursal.
        if ($cantidad > 0) {
            $this->mover('salida', $lote, null, $cantidad, $venta, "Venta {$venta->referencia}");
        }
    }

    /** Devuelve al inventario exactamente lo que salió con una venta. */
    public function devolver(Compra $venta): void
    {
        $salidas = Movimiento_Inventario::where('compra_id', $venta->id)
            ->where('tipo_movimiento', 'salida')->with('lote')->get();

        foreach ($salidas as $salida) {
            Lote::whereKey($salida->lote_id)->increment('cantidad_actual', $salida->cantidad);
            if ($salida->sucursal_id) {
                $this->sumarEnSucursal($salida->lote_id, $salida->sucursal_id, $salida->cantidad);
            }
            $this->mover('entrada', $salida->lote, $salida->sucursal_id, $salida->cantidad, $venta,
                "Cancelación {$venta->referencia}");
        }
    }

    /** Ingresa al inventario los productos de una compra a proveedor. */
    public function ingresar(Compra $compra, int $sucursalId): void
    {
        foreach ($compra->detalles()->with('lote')->get() as $detalle) {
            $detalle->lote->update([
                'cantidad_inicial' => $detalle->cantidad,
                'cantidad_actual' => $detalle->cantidad,
            ]);
            $this->sumarEnSucursal($detalle->lote_id, $sucursalId, $detalle->cantidad);
            $this->mover('entrada', $detalle->lote, $sucursalId, $detalle->cantidad, $compra,
                "Compra a proveedor N° {$compra->id}");
        }
    }

    private function sumarEnSucursal(int $loteId, int $sucursalId, int $cantidad): void
    {
        InventarioSucursalLote::firstOrCreate(
            ['lote_id' => $loteId, 'sucursal_id' => $sucursalId],
            ['cantidad_en_sucursal' => 0],
        )->increment('cantidad_en_sucursal', $cantidad);
    }

    private function mover(string $tipo, Lote $lote, ?int $sucursalId, int $cantidad, Compra $compra, string $nota): void
    {
        Movimiento_Inventario::create([
            'producto_id' => $lote->producto_id,
            'lote_id' => $lote->id,
            'sucursal_id' => $sucursalId,
            'compra_id' => $compra->id,
            'tipo_movimiento' => $tipo,
            'cantidad' => $cantidad,
            'fecha' => now(),
            'observaciones' => $nota,
        ]);
    }
}
