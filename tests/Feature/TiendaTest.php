<?php

namespace Tests\Feature;

use App\Livewire\Admin\Compras\ItemsCompra;
use App\Mail\PedidoRecibido;
use App\Models\Categoria;
use App\Models\Compra;
use App\Models\InventarioSucursalLote;
use App\Models\Lote;
use App\Models\Movimiento_Inventario;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    use RefreshDatabase;

    private Producto $producto;

    private Proveedor $proveedor;

    private Sucursal $sucursal;

    private User $cliente;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        config(['tienda.iva' => 19]);

        $categoria = Categoria::create(['nombre' => 'Sol']);
        $this->producto = Producto::create($this->datosProducto(['categoria_id' => $categoria->id]));
        $this->proveedor = Proveedor::create(['empresa' => 'Lentes SAS', 'direccion' => 'x', 'nombre' => 'Ana', 'telefono' => '1', 'email' => 'a@b.co']);
        $this->sucursal = Sucursal::create(['nombre' => 'Centro', 'direccion' => 'x', 'telefono' => '1', 'activa' => true]);
        $this->cliente = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    private function datosProducto(array $extra = []): array
    {
        return $extra + [
            'codigo' => 'A1', 'nombre' => 'Gafa Uno', 'descripcion' => '<p>Marco &amp; lente</p>',
            'imagen' => 'https://ejemplo.test/a.png', 'precio_compra' => 50000, 'precio_venta' => 100000,
            'stock_minimo' => 1, 'stock_maximo' => 9, 'unidad_medida' => 'unidad', 'estado' => 1,
        ];
    }

    private function lote(int $cantidad, ?string $vence = null, ?int $enSucursal = null): Lote
    {
        $lote = Lote::create(['producto_id' => $this->producto->id, 'proveedor_id' => $this->proveedor->id, 'codigo_lote' => uniqid(),
            'fecha_entrada' => '2026-01-01', 'fecha_vencimiento' => $vence, 'cantidad_inicial' => $cantidad, 'cantidad_actual' => $cantidad]);
        InventarioSucursalLote::create(['lote_id' => $lote->id, 'sucursal_id' => $this->sucursal->id, 'cantidad_en_sucursal' => $enSucursal ?? $cantidad]);

        return $lote;
    }

    private function comprar(int $cantidad, string $metodo = 'contra_entrega')
    {
        $this->actingAs($this->cliente)->post('/cart/add', ['producto_id' => $this->producto->id, 'cantidad' => $cantidad]);

        return $this->post('/checkout/process', ['nombre' => 'Luz', 'email' => 'luz@b.co', 'direccion' => 'Calle 1', 'telefono' => '300', 'metodo_pago' => $metodo]);
    }

    public function test_un_cliente_no_entra_al_panel_ni_borra_productos(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->cliente);
        foreach (['', '/pedidos', '/productos', '/productos/create', '/categorias', '/sucursales', '/proveedores', '/compras', '/compras/create'] as $u) {
            $this->get('/admin'.$u)->assertForbidden();
        }
        $this->delete('/admin/producto/'.$this->producto->id)->assertForbidden();
        $this->assertModelExists($this->producto);
        $this->get('/home')->assertRedirect('/');
        Livewire::test(ItemsCompra::class, ['compra' => new Compra])->assertForbidden();
    }

    public function test_registrarse_no_permite_volverse_administrador(): void
    {
        $this->post('/register', ['name' => 'X', 'email' => 'x@b.co', 'password' => 'secreta123', 'password_confirmation' => 'secreta123', 'is_admin' => 1]);
        $this->assertFalse(User::where('email', 'x@b.co')->first()->is_admin);
    }

    public function test_todas_las_paginas_del_panel_abren(): void
    {
        $this->lote(5);
        $this->comprar(1);
        $venta = Compra::ventas()->first();
        $this->actingAs($this->admin);
        $id = $this->producto->id;
        foreach (['', '/pedidos', "/pedidos/$venta->id", '/productos', '/productos/create', "/producto/$id", "/producto/$id/edit", '/categorias',
            '/categorias/create', "/categorias/{$this->producto->categoria_id}", "/categorias/{$this->producto->categoria_id}/edit", '/sucursales',
            '/sucursales/create', "/sucursales/{$this->sucursal->id}", "/sucursales/{$this->sucursal->id}/edit", '/proveedores', '/compras', '/compras/create'] as $u) {
            $this->get('/admin'.$u)->assertOk();
        }
        foreach (['/producto/999', '/producto/999/edit', '/sucursales/999', "/compra/$venta->id/edit"] as $u) {
            $this->get('/admin'.$u)->assertNotFound();
        }
    }

    public function test_no_se_vende_mas_de_lo_que_hay(): void
    {
        $this->lote(5);
        $this->comprar(9999)->assertRedirect('/cart');
        $this->assertSame(0, Compra::count());

        // El stock baja después de llenar el carrito.
        $this->post('/cart/add', ['producto_id' => $this->producto->id, 'cantidad' => 5]);
        Lote::query()->update(['cantidad_actual' => 2]);
        $this->get('/checkout')->assertRedirect('/cart');
        $this->post('/checkout/process', ['nombre' => 'L', 'email' => 'l@b.co', 'direccion' => 'x', 'telefono' => '3', 'metodo_pago' => 'contra_entrega'])
            ->assertRedirect('/cart')->assertSessionHas('error');
        $this->assertSame(0, Compra::count());
        $this->assertSame(2, $this->producto->stock);
    }

    public function test_el_pedido_descuenta_por_vencimiento_y_cancelar_devuelve(): void
    {
        $tarde = $this->lote(5, null, 3);
        $pronto = $this->lote(3, now()->addMonth()->toDateString());
        $vencido = $this->lote(10, now()->subDay()->toDateString());
        $this->assertSame(8, $this->producto->stock);

        $this->comprar(7)->assertRedirect();
        $venta = Compra::ventas()->first();
        $this->assertSame([1, 0, 10], [$tarde->fresh()->cantidad_actual, $pronto->fresh()->cantidad_actual, $vencido->fresh()->cantidad_actual]);
        $this->assertSame(7, (int) Movimiento_Inventario::where('compra_id', $venta->id)->sum('cantidad'));
        $this->assertSame('pendiente', $venta->estado);
        $this->assertNull($venta->pagado_en);
        $this->assertEquals(833000, $venta->total);
        $this->assertEquals([700000, 133000], [$venta->subtotal, $venta->iva]);
        $this->assertEquals(833000, $venta->detalles->sum('subtotal'));
        $this->assertCount(1, $venta->detallesAgrupados());

        $this->actingAs($this->admin)->post("/admin/pedidos/$venta->id/estado", ['estado' => 'cancelado'])->assertSessionHas('icono', 'success');
        $this->post("/admin/pedidos/$venta->id/estado", ['estado' => 'cancelado'])->assertSessionHas('icono', 'error');
        $this->assertSame(8, $this->producto->stock);
        $this->assertSame(3, (int) InventarioSucursalLote::where('lote_id', $tarde->id)->value('cantidad_en_sucursal'));
    }

    public function test_repetir_el_envio_no_crea_otro_pedido(): void
    {
        $this->lote(5);
        $this->comprar(1);
        $this->post('/checkout/process', ['nombre' => 'L', 'email' => 'l@b.co', 'direccion' => 'x', 'telefono' => '3', 'metodo_pago' => 'contra_entrega'])->assertRedirect('/cart');
        $this->assertSame(1, Compra::count());
    }

    public function test_transferencia_exige_confirmar_pago_antes_de_enviar(): void
    {
        $this->lote(5);
        $this->comprar(1, 'transferencia');
        $venta = Compra::ventas()->first();
        $this->get("/mis-pedidos/$venta->referencia")->assertOk()->assertSee('Falta tu transferencia');

        $this->actingAs($this->admin);
        $this->post("/admin/pedidos/$venta->id/estado", ['estado' => 'enviado'])->assertSessionHas('icono', 'error');
        $this->post("/admin/pedidos/$venta->id/pago")->assertSessionHas('icono', 'success');
        $this->post("/admin/pedidos/$venta->id/estado", ['estado' => 'enviado'])->assertSessionHas('icono', 'success');
        $this->assertSame('enviado', $venta->fresh()->estado);
    }

    public function test_comprobante_precio_correcto_y_privado(): void
    {
        $this->lote(5);
        $this->comprar(2);
        Mail::assertSent(PedidoRecibido::class);
        $venta = Compra::ventas()->first();
        $html = view('pdf.factura', ['compra' => $venta, 'detalles' => $venta->detallesAgrupados()])->render();
        $this->assertStringContainsString('$119.000', $html);
        $this->assertStringContainsString('$238.000', $html);
        $this->assertStringContainsString($venta->referencia, (new PedidoRecibido($venta))->render());
        $this->get("/checkout/factura/$venta->referencia")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/mis-pedidos')->assertOk()->assertSee($venta->referencia);

        $this->actingAs(User::factory()->create());
        $this->get("/checkout/factura/$venta->referencia")->assertForbidden();
        $this->get("/mis-pedidos/$venta->referencia")->assertForbidden();
    }

    public function test_los_productos_inactivos_no_aparecen_ni_se_compran(): void
    {
        $this->lote(5);
        $this->get('/shop/search?query=Gafa')->assertSee('Gafa Uno')->assertSee('$119.000');
        $this->get("/shop/product/{$this->producto->id}")->assertOk()->assertSee('Marco & lente');
        $this->producto->update(['estado' => 0]);
        $this->get('/shop/search?query=lente')->assertDontSee('Gafa Uno');
        $this->get("/shop/product/{$this->producto->id}")->assertNotFound();
        $this->post('/cart/add', ['producto_id' => $this->producto->id, 'cantidad' => 1])->assertNotFound();
        $this->get("/shop/category/{$this->producto->categoria_id}?orden=precio_asc")->assertOk();
    }

    public function test_compra_a_proveedor_completa_ingresa_stock_una_sola_vez(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/compras/create', ['proveedor_id' => $this->proveedor->id, 'fecha' => '2026-12-27'])->assertRedirect();
        $compra = Compra::aProveedor()->first();
        $this->get("/admin/compra/$compra->id/edit")->assertOk()->assertSeeLivewire(ItemsCompra::class);

        $c = Livewire::test(ItemsCompra::class, ['compra' => $compra]);
        $c->set('sucursalId', $this->sucursal->id)->call('finalizar')->assertHasErrors('sucursalId');
        $c->call('agregar')->assertHasErrors('productoId');
        $c->set('productoId', $this->producto->id)->assertSet('precioCompra', 50000)
            ->set('cantidad', 4)->set('precioCompra', 60000)->set('precioVenta', 120000)->call('agregar')->assertHasNoErrors();
        $c->set('productoId', $this->producto->id)->set('cantidad', 1)->call('agregar');
        $c->call('quitar', $compra->detalles()->latest('id')->value('id'));
        $this->assertSame(0, $this->producto->stock);
        $this->assertEquals(240000, $compra->fresh()->total);

        $c->set('sucursalId', $this->sucursal->id)->call('finalizar')->assertRedirect(route('compras.show', $compra->id));
        $this->assertSame(4, $this->producto->stock);
        $this->assertEquals(120000, $this->producto->fresh()->precio_venta);
        $this->assertSame(1, Movimiento_Inventario::where('tipo_movimiento', 'entrada')->count());
        $this->get("/admin/compra/$compra->id")->assertOk();

        $c->call('finalizar')->assertStatus(409);
        $this->assertSame(4, $this->producto->stock);
        $this->delete("/admin/compra/$compra->id")->assertSessionHas('icono', 'error');
    }

    public function test_eliminar_compra_pendiente_borra_sus_lotes(): void
    {
        $this->actingAs($this->admin)->post('/admin/compras/create', ['proveedor_id' => $this->proveedor->id, 'fecha' => '2026-12-27']);
        $compra = Compra::first();
        Livewire::test(ItemsCompra::class, ['compra' => $compra])->set('productoId', $this->producto->id)->call('agregar');
        $this->delete("/admin/compra/$compra->id")->assertRedirect('/admin/compras');
        $this->assertSame([0, 0], [Compra::count(), Lote::count()]);
    }

    public function test_no_se_borra_lo_que_tiene_historial(): void
    {
        $this->lote(1);
        $this->actingAs($this->admin);
        foreach (["producto/{$this->producto->id}", "categorias/{$this->producto->categoria_id}", "proveedor/{$this->proveedor->id}", "sucursales/{$this->sucursal->id}"] as $u) {
            $this->delete("/admin/$u")->assertSessionHas('icono', 'error');
        }
        $this->assertSame(1, Lote::count());
    }

    public function test_editar_producto_conserva_o_cambia_la_imagen(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);
        $datos = $this->datosProducto(['categoria_id' => $this->producto->categoria_id, 'imagen_tipo' => 'archivo']);
        unset($datos['imagen']);
        $url = '/admin/producto/'.$this->producto->id;

        $this->put($url, ['nombre' => 'Otra'] + $datos)->assertRedirect('/admin/productos');
        $this->assertSame(['Otra', 'https://ejemplo.test/a.png'], [$this->producto->fresh()->nombre, $this->producto->fresh()->imagen]);

        $this->put($url, $datos + ['imagen' => UploadedFile::fake()->image('g.png')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($this->producto->fresh()->imagen);
        $this->put($url, $datos + ['imagen' => UploadedFile::fake()->create('x.php', 1)])->assertSessionHasErrors('imagen');
    }

    public function test_el_seeder_carga_el_catalogo_y_no_repite(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(1, Producto::count(), 'Con datos existentes no debe cargar el ejemplo');
    }
}
