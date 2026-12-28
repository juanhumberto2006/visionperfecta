<?php

namespace App\Livewire\Admin\Compras;

use App\Models\Compra;
use App\Models\Lote;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Services\InventarioService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ItemsCompra extends Component
{
    #[Locked]
    public int $compraId;

    public $productoId = '';

    public $cantidad = 1;

    public $precioCompra = '';

    public $precioVenta = '';

    public $codigoLote = '';

    public $fechaVencimiento = '';

    public $sucursalId = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
    }

    public function mount(Compra $compra): void
    {
        $this->compraId = $compra->id;
    }

    /** Al elegir un producto se proponen sus precios actuales. */
    public function updatedProductoId($id): void
    {
        $producto = Producto::find($id);
        $this->precioCompra = $producto ? (float) $producto->precio_compra : '';
        $this->precioVenta = $producto ? (float) $producto->precio_venta : '';
    }

    public function agregar(): void
    {
        $this->validate([
            'productoId' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1|max:100000',
            'precioCompra' => 'required|numeric|min:0|max:99999999',
            'precioVenta' => 'required|numeric|min:0|max:99999999',
            'codigoLote' => 'nullable|string|max:255',
            'fechaVencimiento' => 'nullable|date|after:today',
        ], [], [
            'productoId' => 'producto', 'cantidad' => 'cantidad', 'precioCompra' => 'precio de compra',
            'precioVenta' => 'precio de venta', 'codigoLote' => 'código de lote', 'fechaVencimiento' => 'vencimiento',
        ]);

        DB::transaction(function () {
            $compra = $this->compraPendiente();

            // El lote nace en cero: el stock entra al finalizar la compra.
            $lote = Lote::create([
                'producto_id' => $this->productoId,
                'proveedor_id' => $compra->proveedor_id,
                'codigo_lote' => $this->codigoLote ?: 'C'.$compra->id.'-P'.$this->productoId.'-'.now()->format('ymdHis'),
                'fecha_entrada' => $compra->fecha,
                'fecha_vencimiento' => $this->fechaVencimiento ?: null,
                'cantidad_inicial' => 0,
                'cantidad_actual' => 0,
                'precio_compra' => $this->precioCompra,
                'precio_venta' => $this->precioVenta,
                'estado' => true,
            ]);
            $compra->detalles()->create([
                'producto_id' => $this->productoId,
                'lote_id' => $lote->id,
                'cantidad' => $this->cantidad,
                'precio_unitario' => $this->precioCompra,
                'subtotal' => $this->cantidad * $this->precioCompra,
            ]);
            $compra->update(['total' => $compra->detalles()->sum('subtotal')]);
        });

        $this->reset('productoId', 'cantidad', 'precioCompra', 'precioVenta', 'codigoLote', 'fechaVencimiento');
    }

    public function quitar(int $detalleId): void
    {
        DB::transaction(function () use ($detalleId) {
            $compra = $this->compraPendiente();
            $detalle = $compra->detalles()->with('lote')->findOrFail($detalleId);
            $lote = $detalle->lote;
            $detalle->delete();
            $lote?->delete();
            $compra->update(['total' => $compra->detalles()->sum('subtotal')]);
        });
    }

    public function finalizar(InventarioService $inventario)
    {
        $this->validate(['sucursalId' => 'required|exists:sucursals,id'], [], ['sucursalId' => 'sucursal']);

        $lista = DB::transaction(function () use ($inventario) {
            $compra = $this->compraPendiente();
            if ($compra->detalles()->doesntExist()) {
                return false;
            }
            $inventario->ingresar($compra, (int) $this->sucursalId);
            foreach ($compra->detalles()->with('lote')->get() as $d) {
                Producto::whereKey($d->producto_id)->update([
                    'precio_compra' => $d->lote->precio_compra,
                    'precio_venta' => $d->lote->precio_venta,
                ]);
            }
            $compra->update(['estado' => 'completada', 'sucursal_id' => $this->sucursalId]);

            return true;
        });

        if (! $lista) {
            $this->addError('sucursalId', 'Agrega al menos un producto antes de finalizar.');

            return null;
        }

        session()->flash('mensaje', 'Compra finalizada: el stock ya está disponible.');
        session()->flash('icono', 'success');

        return redirect()->route('compras.show', $this->compraId);
    }

    /** Bloquea la fila para que dos pestañas no finalicen la misma compra dos veces. */
    private function compraPendiente(): Compra
    {
        $compra = Compra::aProveedor()->lockForUpdate()->findOrFail($this->compraId);
        abort_if($compra->estado !== 'pendiente', 409, 'La compra ya fue finalizada.');

        return $compra;
    }

    public function render()
    {
        return view('livewire.admin.compras.items-compra', [
            'compra' => Compra::with('detalles.producto', 'detalles.lote')->findOrFail($this->compraId),
            'productos' => Producto::orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'sucursales' => Sucursal::where('activa', true)->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }
}
