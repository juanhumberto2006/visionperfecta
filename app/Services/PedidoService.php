<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\User;
use App\Support\Carrito;
use App\Support\Dinero;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PedidoService
{
    public function __construct(private InventarioService $inventario, private Carrito $carrito) {}

    /** Crea el pedido pendiente y aparta el stock. Si algo falla, no se guarda nada. */
    public function crear(User $user, array $cliente): Compra
    {
        return DB::transaction(function () use ($user, $cliente) {
            $lineas = $this->carrito->lineas()->sortBy('producto.id');
            if ($lineas->isEmpty()) {
                throw new RuntimeException('Tu carrito está vacío.');
            }

            $total = $lineas->sum('total');
            [$subtotal, $iva] = Dinero::desglosar($total);

            $pedido = Compra::create([
                'tipo' => Compra::VENTA,
                'user_id' => $user->id,
                'fecha' => now()->toDateString(),
                'estado' => 'pendiente',
                'metodo_pago' => $cliente['metodo_pago'],
                'subtotal' => $subtotal,
                'iva_porcentaje' => config('tienda.iva'),
                'iva' => $iva,
                'total' => $total,
                'referencia' => 'VP-'.Str::upper(Str::random(8)),
                'nombre_cliente' => $cliente['nombre'],
                'email_cliente' => $cliente['email'],
                'direccion_cliente' => $cliente['direccion'],
                'telefono_cliente' => $cliente['telefono'],
            ]);

            foreach ($lineas as $linea) {
                foreach ($this->inventario->descontar($linea->producto, $linea->cantidad, $pedido) as $uso) {
                    $pedido->detalles()->create([
                        'producto_id' => $linea->producto->id,
                        'lote_id' => $uso['lote']->id,
                        'cantidad' => $uso['cantidad'],
                        'precio_unitario' => $linea->precio,
                        'subtotal' => $linea->precio * $uso['cantidad'],
                    ]);
                }
            }

            $this->carrito->vaciar();

            return $pedido;
        });
    }

    public function confirmarPago(Compra $pedido): void
    {
        DB::transaction(function () use ($pedido) {
            $pedido = Compra::lockForUpdate()->findOrFail($pedido->id);
            if ($pedido->estado === 'cancelado') {
                throw new RuntimeException('Un pedido cancelado no se puede marcar como pagado.');
            }
            if (! $pedido->pagado_en) {
                $pedido->update(['pagado_en' => now()]);
            }
        });
    }

    public function cambiarEstado(Compra $pedido, string $nuevo): void
    {
        DB::transaction(function () use ($pedido, $nuevo) {
            $pedido = Compra::lockForUpdate()->findOrFail($pedido->id);

            if (! in_array($nuevo, $pedido->siguientesEstados(), true)) {
                throw new RuntimeException("El pedido no puede pasar de {$pedido->estado} a {$nuevo}.");
            }
            if ($nuevo === 'enviado' && $pedido->metodo_pago === 'transferencia' && ! $pedido->pagado_en) {
                throw new RuntimeException('Confirma la transferencia antes de enviar el pedido.');
            }
            if ($nuevo === 'cancelado') {
                $this->inventario->devolver($pedido);
            }
            $pedido->update(['estado' => $nuevo]);
        });
    }
}
