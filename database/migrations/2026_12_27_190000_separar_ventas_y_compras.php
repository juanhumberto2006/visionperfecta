<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->string('tipo', 20)->default('compra')->index();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursals')->nullOnDelete();
            $table->decimal('subtotal', 14, 2)->nullable();
            $table->decimal('iva_porcentaje', 5, 2)->nullable();
            $table->decimal('iva', 14, 2)->nullable();
            $table->string('metodo_pago', 30)->nullable();
            $table->timestamp('pagado_en')->nullable();
        });

        // Los totales en pesos superan fácil el límite anterior de 99.999.999.
        Schema::table('compras', fn (Blueprint $t) => $t->decimal('total', 14, 2)->change());
        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->decimal('precio_unitario', 14, 2)->change();
            $table->decimal('subtotal', 14, 2)->change();
        });

        Schema::table('movimiento_inventarios', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->nullable()->change();
            $table->foreignId('compra_id')->nullable()->constrained('compras')->nullOnDelete();
        });

        // Ventas de la versión anterior: guardaban el total sin IVA (16%) y quedaban
        // "completadas" sin haberse cobrado. Se conservan con su total real y sin pago.
        DB::table('compras')->whereNull('proveedor_id')->whereNotNull('user_id')->orderBy('id')
            ->get()->each(function ($c) {
                $iva = round($c->total * 0.16, 2);
                DB::table('compras')->where('id', $c->id)->update([
                    'tipo' => 'venta',
                    'subtotal' => $c->total,
                    'iva_porcentaje' => 16,
                    'iva' => $iva,
                    'total' => $c->total + $iva,
                    'estado' => 'pendiente',
                ]);
                DB::table('detalle_compras')->where('compra_id', $c->id)->get()->each(
                    fn ($d) => DB::table('detalle_compras')->where('id', $d->id)->update([
                        'precio_unitario' => round($d->precio_unitario * 1.16, 2),
                        'subtotal' => round($d->subtotal * 1.16, 2),
                    ])
                );
            });
    }

    public function down(): void
    {
        DB::table('compras')->where('tipo', 'venta')->get()->each(function ($c) {
            $factor = 1 + $c->iva_porcentaje / 100;
            DB::table('compras')->where('id', $c->id)->update(['total' => $c->subtotal]);
            DB::table('detalle_compras')->where('compra_id', $c->id)->get()->each(
                fn ($d) => DB::table('detalle_compras')->where('id', $d->id)->update([
                    'precio_unitario' => round($d->precio_unitario / $factor, 2),
                    'subtotal' => round($d->subtotal / $factor, 2),
                ])
            );
        });

        Schema::table('movimiento_inventarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('compra_id');
        });
        Schema::table('compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sucursal_id');
            $table->dropIndex(['tipo']);
            $table->dropColumn(['tipo', 'subtotal', 'iva_porcentaje', 'iva', 'metodo_pago', 'pagado_en']);
        });
    }
};
