<?php

namespace App\Http\Controllers;

use App\Mail\PedidoRecibido;
use App\Models\Compra;
use App\Services\FacturaPDFService;
use App\Services\PedidoService;
use App\Support\Carrito;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function index(Carrito $carrito)
    {
        $lineas = $carrito->lineas();

        if ($lineas->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Tu carrito está vacío');
        }
        if ($lineas->contains('alcanza', false)) {
            return redirect()->route('cart.index')->with('error', 'Ajusta las cantidades que superan lo disponible.');
        }

        $total = $lineas->sum('total');
        [$subtotal, $iva] = Dinero::desglosar($total);

        return view('shop.checkout', compact('lineas', 'total', 'subtotal', 'iva'));
    }

    public function process(Request $request, PedidoService $pedidos)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'direccion' => 'required|string|max:500',
            'telefono' => 'required|string|max:50',
            'metodo_pago' => ['required', Rule::in(array_keys(Compra::METODOS_PAGO))],
        ]);

        try {
            $pedido = $pedidos->crear($request->user(), $datos);
        } catch (RuntimeException $e) {
            if ($e instanceof \PDOException) {
                throw $e;
            }

            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('pedidos.show', $pedido->referencia)
            ->with('pedido_nuevo', true)
            ->with('correo_enviado', $this->enviarCorreo($pedido));
    }

    /** El pedido ya quedó guardado: si el correo falla, se registra y no se afecta la compra. */
    private function enviarCorreo(Compra $pedido): bool
    {
        try {
            Mail::to($pedido->email_cliente)->send(new PedidoRecibido($pedido));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        // "log" y "array" no envían nada: solo sirven para pruebas.
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    public function pedidos(Request $request)
    {
        $pedidos = $request->user()->compras()->ventas()->latest('id')->paginate(10);

        return view('shop.pedidos', compact('pedidos'));
    }

    public function pedido(Request $request, string $referencia)
    {
        $compra = $this->buscar($request, $referencia);

        return view('shop.complete', ['compra' => $compra, 'detalles' => $compra->detallesAgrupados()]);
    }

    public function descargarFactura(Request $request, string $referencia, FacturaPDFService $servicio)
    {
        return $servicio->generarFactura($this->buscar($request, $referencia));
    }

    private function buscar(Request $request, string $referencia): Compra
    {
        $compra = Compra::ventas()->where('referencia', $referencia)->firstOrFail();
        abort_unless($request->user()->is_admin || $request->user()->id === (int) $compra->user_id, 403);

        return $compra;
    }
}
