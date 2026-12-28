<?php

namespace App\Providers;

use App\Http\Middleware\EsAdministrador;
use App\Models\Categoria;
use App\Support\Carrito;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // @pesos($valor) => $1.234.567
        Blade::directive('pesos', fn ($e) => "<?php echo e(\\App\\Support\\Dinero::formato($e)); ?>");

        // Las acciones de Livewire también exigen ser administrador.
        Livewire::addPersistentMiddleware([EsAdministrador::class]);

        View::composer('layouts.shop', function ($view) {
            $view->with('menuCategorias', Categoria::orderBy('nombre')->get(['id', 'nombre']))
                ->with('unidadesCarrito', app(Carrito::class)->unidades());
        });
    }
}
