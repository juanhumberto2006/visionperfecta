<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $categorias = Categoria::all();
        //return response()->json($categorias);
        return view('admin.categorias.index', compact('categorias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        return view('admin.categorias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
       // return response()->json($request->all());
       $request->validate([
        'nombre' => 'required|max:255',
       ]);
       $categoria = new Categoria();
       $categoria->nombre = $request->nombre;
       $categoria->descripcion = $request->descripcion;
       $categoria->save();
       
       return redirect()->route('categorias.index')
        ->with('mensaje', 'Categoría creada exitosamente')
        ->with('icono', 'success');
       
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        //
        $categoria = Categoria::findOrFail($id);
        return view('admin.categorias.show', compact('categoria'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        //
        $categoria = Categoria::findOrFail($id);
        return view('admin.categorias.edit', compact('categoria'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //return response()->json($request->all());
        $request->validate([
            'nombre' => 'required|max:255',
           ]);
           $categoria = Categoria::findOrFail($id);
           $categoria->nombre = $request->nombre;
           $categoria->descripcion = $request->descripcion;
           $categoria->save();
           
           return redirect()->route('categorias.index')
            ->with('mensaje', 'Categoría actualizada exitosamente')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
        $categoria = Categoria::findOrFail($id);
        if ($categoria->productos()->exists()) {
            return back()->with('mensaje', 'Esta categoría tiene productos. Muévelos a otra categoría antes de eliminarla.')->with('icono', 'error');
        }
        $categoria->delete();
        return redirect()->route('categorias.index')
        ->with('mensaje', 'Categoría eliminada exitosamente')
        ->with('icono', 'success');
    }
}
