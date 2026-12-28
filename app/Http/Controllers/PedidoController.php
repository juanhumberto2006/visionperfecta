<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Services\PedidoService;
use Illuminate\Http\Request;
use RuntimeException;

class PedidoController extends Controller
{
    public function __construct(private PedidoService $pedidos) {}

    public function index()
    {
        $pedidos = Compra::ventas()->latest('id')->get();

        return view('admin.pedidos.index', compact('pedidos'));
    }

    public function show($id)
    {
        $pedido = Compra::ventas()->with('detalles.producto', 'detalles.lote', 'user')->findOrFail($id);

        return view('admin.pedidos.show', compact('pedido'));
    }

    public function pago($id)
    {
        return $this->ejecutar($id, fn ($p) => $this->pedidos->confirmarPago($p), 'Pago confirmado');
    }

    public function estado(Request $request, $id)
    {
        $datos = $request->validate(['estado' => 'required|in:enviado,entregado,cancelado']);

        return $this->ejecutar($id, fn ($p) => $this->pedidos->cambiarEstado($p, $datos['estado']),
            "El pedido quedó {$datos['estado']}");
    }

    private function ejecutar($id, callable $accion, string $mensaje)
    {
        $pedido = Compra::ventas()->findOrFail($id);
        try {
            $accion($pedido);
        } catch (RuntimeException $e) {
            if ($e instanceof \PDOException) {
                throw $e;
            }

            return back()->with('mensaje', $e->getMessage())->with('icono', 'error');
        }

        return back()->with('mensaje', $mensaje)->with('icono', 'success');
    }
}
