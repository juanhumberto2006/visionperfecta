<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * La tabla guarda dos cosas, separadas por "tipo":
 *  - compra: lo que la óptica compra a un proveedor (entra stock)
 *  - venta:  un pedido de un cliente en la tienda (sale stock)
 */
class Compra extends Model
{
    use HasFactory;

    public const COMPRA = 'compra';

    public const VENTA = 'venta';

    public const METODOS_PAGO = [
        'contra_entrega' => 'Pago contra entrega',
        'transferencia' => 'Transferencia bancaria',
    ];

    protected $table = 'compras';

    protected $fillable = [
        'tipo',
        'proveedor_id',
        'user_id',
        'sucursal_id',
        'fecha',
        'subtotal',
        'iva_porcentaje',
        'iva',
        'total',
        'estado',
        'metodo_pago',
        'pagado_en',
        'observaciones',
        'referencia',
        'nombre_cliente',
        'email_cliente',
        'direccion_cliente',
        'telefono_cliente',
    ];

    protected $casts = [
        'pagado_en' => 'datetime',
    ];

    public function scopeVentas($query)
    {
        return $query->where('compras.tipo', self::VENTA);
    }

    public function scopeAProveedor($query)
    {
        return $query->where('compras.tipo', self::COMPRA);
    }

    public function siguientesEstados(): array
    {
        return match ($this->estado) {
            'pendiente' => ['enviado', 'cancelado'],
            'enviado' => ['entregado', 'cancelado'],
            default => [],
        };
    }

    public function getMetodoPagoTextoAttribute(): string
    {
        return self::METODOS_PAGO[$this->metodo_pago] ?? 'Sin registrar';
    }

    /** Un producto puede salir de varios lotes; al cliente se le muestra una sola línea. */
    public function detallesAgrupados(): Collection
    {
        return $this->detalles()->with('producto')->get()
            ->groupBy(fn ($d) => $d->producto_id.'|'.$d->precio_unitario)
            ->map(fn ($g) => (object) [
                'nombre' => $g->first()->producto->nombre ?? 'Producto #'.$g->first()->producto_id,
                'cantidad' => $g->sum('cantidad'),
                'precio' => $g->first()->precio_unitario,
                'subtotal' => $g->sum('subtotal'),
            ])->values();
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function detalles()
    {
        return $this->hasMany(DetalleCompra::class);
    }
}
