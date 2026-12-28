<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $productos = Producto::conStock()->with('categoria')->get();
        return view('admin.productos.index', compact('productos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categorias = Categoria::all();
        return view('admin.productos.create', compact('categorias'));
    }

    private function reglas(?int $id = null): array
    {
        return [
            'categoria_id' => 'required|exists:categorias,id',
            'codigo' => 'required|string|max:255|unique:productos,codigo'.($id ? ','.$id : ''),
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'imagen_url' => 'nullable|string|max:2000',
            'precio_compra' => 'required|numeric|min:0|max:99999999',
            'precio_venta' => 'required|numeric|min:0|max:99999999',
            'stock_minimo' => 'required|integer|min:0',
            'stock_maximo' => 'required|integer|gte:stock_minimo',
            'unidad_medida' => 'required|string|max:255',
            'estado' => 'required|boolean',
        ];
    }

    /** Imagen nueva (archivo o URL) o null si no se envió ninguna. */
    private function imagenEnviada(Request $request): ?string
    {
        if ($request->input('imagen_tipo') !== 'url' && $request->hasFile('imagen')) {
            return $request->file('imagen')->store('imagenes/productos', 'public');
        }

        $url = trim((string) $request->input('imagen_url'));

        return preg_match('#^https?://#i', $url) ? $url : null;
    }

    private function borrarImagenLocal(Producto $producto): void
    {
        if ($producto->imagen && ! $producto->tieneImagenExterna()) {
            Storage::disk('public')->delete($producto->imagen);
        }
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas());
        unset($datos['imagen_url']);
        $datos['imagen'] = $this->imagenEnviada($request);

        if (! $datos['imagen']) {
            return back()->withInput()->with('mensaje', 'Selecciona una imagen o escribe una URL')->with('icono', 'error');
        }

        Producto::create($datos);

        return redirect()->route('productos.index')
            ->with('mensaje', 'Producto creado. Registra una compra para agregarle stock.')
            ->with('icono', 'success');
    }

    public function show($id)
    {
        $producto = Producto::conStock()->with('categoria')->findOrFail($id);

        return view('admin.productos.show', compact('producto'));
    }

    public function edit($id)
    {
        $producto = Producto::findOrFail($id);
        $categorias = Categoria::all();

        return view('admin.productos.edit', compact('producto', 'categorias'));
    }

    public function update(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);
        $datos = $request->validate($this->reglas($producto->id));
        unset($datos['imagen'], $datos['imagen_url']);

        // Sin imagen nueva se conserva la actual.
        $imagen = $this->imagenEnviada($request);
        if ($imagen && $imagen !== $producto->imagen) {
            $this->borrarImagenLocal($producto);
            $datos['imagen'] = $imagen;
        }

        $producto->update($datos);

        return redirect()->route('productos.index')
            ->with('mensaje', 'Producto actualizado exitosamente')
            ->with('icono', 'success');
    }

    public function destroy($id)
    {
        $producto = Producto::findOrFail($id);

        if ($producto->lotes()->exists() || $producto->detalleCompras()->exists()) {
            return back()->with('icono', 'error')
                ->with('mensaje', 'Este producto tiene compras, ventas o stock. Para retirarlo de la tienda, edítalo y déjalo inactivo.');
        }

        $this->borrarImagenLocal($producto);
        $producto->delete();

        return redirect()->route('productos.index')
            ->with('mensaje', 'Producto eliminado exitosamente')
            ->with('icono', 'success');
    }
}
