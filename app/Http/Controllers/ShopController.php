<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    private const ORDENES = [
        'recientes' => ['id', 'desc'],
        'precio_asc' => ['precio_venta', 'asc'],
        'precio_desc' => ['precio_venta', 'desc'],
        'nombre' => ['nombre', 'asc'],
    ];

    public function index()
    {
        // Primero lo que sí se puede comprar.
        $productos = Producto::activos()->conStock()->with('categoria')
            ->whereHas('lotes', fn ($q) => $q->vigentes())->take(8)->get();
        $categorias = Categoria::withCount(['productos' => fn ($q) => $q->activos()])->orderBy('nombre')->get();

        return view('shop.index', compact('productos', 'categorias'));
    }

    public function catalog(Request $request)
    {
        return $this->listar($request, Producto::query(), 'Catálogo');
    }

    public function category(Request $request, $id)
    {
        $categoria = Categoria::findOrFail($id);

        return $this->listar($request, $categoria->productos()->getQuery(), $categoria->nombre, $categoria);
    }

    public function search(Request $request)
    {
        $query = trim((string) $request->string('query'));
        $filtro = Producto::where(fn ($q) => $q
            ->where('nombre', 'like', "%$query%")
            ->orWhere('codigo', 'like', "%$query%")
            ->orWhere('descripcion', 'like', "%$query%"));

        return $this->listar($request, $filtro, $query === '' ? 'Catálogo' : "Resultados para “{$query}”");
    }

    private function listar(Request $request, $consulta, string $titulo, ?Categoria $categoria = null)
    {
        $orden = array_key_exists($request->input('orden'), self::ORDENES) ? $request->input('orden') : 'recientes';

        $productos = $consulta->activos()->conStock()->with('categoria')
            ->orderByRaw('coalesce(stock_total, 0) > 0 desc') // los agotados van al final
            ->orderBy(...self::ORDENES[$orden])->paginate(12)->withQueryString();
        $categorias = Categoria::orderBy('nombre')->get();

        return view('shop.catalog', compact('productos', 'categorias', 'titulo', 'categoria', 'orden'));
    }

    public function product($id)
    {
        $producto = Producto::activos()->conStock()->with('categoria')->findOrFail($id);
        $relacionados = Producto::activos()->conStock()->with('categoria')
            ->where('categoria_id', $producto->categoria_id)->where('id', '!=', $producto->id)->take(4)->get();

        return view('shop.product', compact('producto', 'relacionados'));
    }
}
