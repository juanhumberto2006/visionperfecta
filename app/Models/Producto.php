<?php

namespace App\Models;

use App\Support\Dinero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    /** @use HasFactory<\Database\Factories\ProductoFactory> */
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'categoria_id',
        'codigo',
        'nombre',
        'descripcion',
        'imagen',
        'precio_compra',
        'precio_venta',
        'stock_minimo',
        'stock_maximo',
        'unidad_medida',
        'estado',
    ];

    public function scopeActivos($query)
    {
        return $query->where('productos.estado', true);
    }

    /** Agrega stock_total en la misma consulta (evita una consulta por producto). */
    public function scopeConStock($query)
    {
        return $query->withSum(['lotes as stock_total' => fn ($q) => $q->vigentes()], 'cantidad_actual');
    }

    public function getStockAttribute(): int
    {
        return (int) (array_key_exists('stock_total', $this->attributes)
            ? $this->attributes['stock_total']
            : $this->lotes()->vigentes()->sum('cantidad_actual'));
    }

    /** Precio que paga el cliente, con IVA. */
    public function getPrecioPublicoAttribute(): int
    {
        return Dinero::conIva($this->precio_venta);
    }

    /** La descripción se escribe en un editor HTML; en la tienda se muestra como texto. */
    public function getDescripcionTextoAttribute(): string
    {
        $texto = preg_replace('/<\/(p|li|h[1-6])>|<br\s*\/?>/i', "\n", (string) $this->descripcion);

        return trim(html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function tieneImagenExterna(): bool
    {
        return str_starts_with((string) $this->imagen, 'http://') || str_starts_with((string) $this->imagen, 'https://');
    }

    public function getImagenUrlAttribute(): string
    {
        if (! $this->imagen) {
            return asset('img/sin-imagen.svg');
        }

        return $this->tieneImagenExterna() ? $this->imagen : asset('storage/'.$this->imagen);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function lotes()
    {
        return $this->hasMany(Lote::class);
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
