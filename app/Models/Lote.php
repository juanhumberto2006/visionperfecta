<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lote extends Model
{
    protected $table = 'lotes';

    protected $fillable = [
        'producto_id',
        'proveedor_id',
        'codigo_lote',
        'fecha_entrada',
        'fecha_vencimiento',
        'cantidad_inicial',
        'cantidad_actual',
        'precio_compra',
        'precio_venta',
        'estado'
    ];

    /** Lotes activos, con unidades y sin vencer. */
    public function scopeVigentes($query)
    {
        return $query->where('estado', true)
            ->where('cantidad_actual', '>', 0)
            ->where(fn ($q) => $q->whereNull('fecha_vencimiento')
                ->orWhereDate('fecha_vencimiento', '>=', today()));
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }
    public function inventarioSucursalLotes()
    {
        return $this->hasMany(InventarioSucursalLote::class);
    }
    public function movimientosInventario()
    {
        return $this->hasMany(Movimiento_Inventario::class);
    }
    public function detalleCompras()
    {
        return $this->hasMany(DetalleCompra::class);
    } 
}
