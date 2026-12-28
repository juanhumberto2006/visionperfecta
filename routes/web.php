<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SucursalController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Tienda
Route::get('/', [ShopController::class, 'index'])->name('shop.index');
Route::redirect('/shop', '/');
Route::get('/shop/catalog', [ShopController::class, 'catalog'])->name('shop.catalog');
Route::get('/shop/category/{id}', [ShopController::class, 'category'])->name('shop.category');
Route::get('/shop/product/{id}', [ShopController::class, 'product'])->name('shop.product');
Route::get('/shop/search', [ShopController::class, 'search'])->name('shop.search');

// Carrito
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{id}', [CartController::class, 'remove'])->whereNumber('id')->name('cart.remove');
Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

Auth::routes();

// Clientes con sesión iniciada
Route::middleware('auth')->group(function () {
    Route::get('/home', [AdminController::class, 'inicio'])->name('home');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    // block(): un doble clic no crea dos pedidos.
    Route::post('/checkout/process', [CheckoutController::class, 'process'])->name('checkout.process')->block(15, 15);
    Route::get('/mis-pedidos', [CheckoutController::class, 'pedidos'])->name('pedidos.index');
    Route::get('/mis-pedidos/{referencia}', [CheckoutController::class, 'pedido'])->name('pedidos.show');
    Route::get('/checkout/factura/{referencia}', [CheckoutController::class, 'descargarFactura'])->name('checkout.factura');
});

// Panel: solo administradores
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');

    Route::get('/pedidos', [PedidoController::class, 'index'])->name('admin.pedidos.index');
    Route::get('/pedidos/{id}', [PedidoController::class, 'show'])->name('admin.pedidos.show');
    Route::post('/pedidos/{id}/pago', [PedidoController::class, 'pago'])->name('admin.pedidos.pago');
    Route::post('/pedidos/{id}/estado', [PedidoController::class, 'estado'])->name('admin.pedidos.estado');

    foreach (['categorias' => CategoriaController::class, 'sucursales' => SucursalController::class] as $uri => $controlador) {
        Route::get("/$uri", [$controlador, 'index'])->name("$uri.index");
        Route::get("/$uri/create", [$controlador, 'create'])->name("$uri.create");
        Route::post("/$uri/create", [$controlador, 'store'])->name("$uri.store");
        Route::get("/$uri/{id}", [$controlador, 'show'])->name("$uri.show");
        Route::get("/$uri/{id}/edit", [$controlador, 'edit'])->name("$uri.edit");
        Route::put("/$uri/{id}", [$controlador, 'update'])->name("$uri.update");
        Route::delete("/$uri/{id}", [$controlador, 'destroy'])->name("$uri.destroy");
    }

    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::get('/productos/create', [ProductoController::class, 'create'])->name('productos.create');
    Route::post('/productos/create', [ProductoController::class, 'store'])->name('productos.store');
    Route::get('/producto/{id}', [ProductoController::class, 'show'])->name('producto.show');
    Route::get('/producto/{id}/edit', [ProductoController::class, 'edit'])->name('producto.edit');
    Route::put('/producto/{id}', [ProductoController::class, 'update'])->name('producto.update');
    Route::delete('/producto/{id}', [ProductoController::class, 'destroy'])->name('producto.destroy');

    Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
    Route::post('/proveedor/create', [ProveedorController::class, 'store'])->name('proveedores.store');
    Route::put('/proveedor/{id}', [ProveedorController::class, 'update'])->name('proveedores.update');
    Route::delete('/proveedor/{id}', [ProveedorController::class, 'destroy'])->name('proveedores.destroy');

    Route::get('/compras', [CompraController::class, 'index'])->name('compras.index');
    Route::get('/compras/create', [CompraController::class, 'create'])->name('compras.create');
    Route::post('/compras/create', [CompraController::class, 'store'])->name('compras.store');
    Route::get('/compra/{id}', [CompraController::class, 'show'])->name('compras.show');
    Route::get('/compra/{id}/edit', [CompraController::class, 'edit'])->name('compras.edit');
    Route::delete('/compra/{id}', [CompraController::class, 'destroy'])->name('compras.destroy');
});
