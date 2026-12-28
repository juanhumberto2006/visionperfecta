<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante {{ $compra->referencia }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #15181c; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 18px 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        .datos td { vertical-align: top; width: 50%; padding: 0; line-height: 1.5; }
        .items { margin-top: 18px; }
        .items th, .items td { border-bottom: 1px solid #d5dcda; padding: 7px 4px; text-align: left; }
        .items th { border-bottom-color: #15181c; }
        .n { text-align: right !important; }
        .totales { width: 45%; margin: 12px 0 0 55%; }
        .totales td { padding: 4px; }
        .totales .t td { border-top: 1px solid #15181c; font-weight: bold; font-size: 14px; }
        .nota { margin-top: 36px; color: #56605d; font-size: 10px; }
    </style>
</head>
<body>
    <h1>Comprobante de pedido</h1>
    <div>{{ $compra->referencia }}, {{ $compra->created_at->format('d/m/Y H:i') }}</div>

    <table class="datos">
        <tr>
            <td>
                <h2>{{ config('tienda.nombre') }}</h2>
                @if (config('tienda.nit'))NIT {{ config('tienda.nit') }}<br>@endif
                {{ config('tienda.direccion') }}<br>{{ config('tienda.telefono') }}<br>{{ config('tienda.email') }}
            </td>
            <td>
                <h2>Cliente</h2>
                {{ $compra->nombre_cliente }}<br>{{ $compra->direccion_cliente }}<br>{{ $compra->telefono_cliente }}<br>{{ $compra->email_cliente }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead><tr><th>Producto</th><th class="n">Cantidad</th><th class="n">Precio con IVA</th><th class="n">Total</th></tr></thead>
        <tbody>
            @foreach ($detalles as $d)
                <tr><td>{{ $d->nombre }}</td><td class="n">{{ $d->cantidad }}</td><td class="n">@pesos($d->precio)</td><td class="n">@pesos($d->subtotal)</td></tr>
            @endforeach
        </tbody>
    </table>

    <table class="totales">
        <tr><td>Base sin IVA</td><td class="n">@pesos($compra->subtotal)</td></tr>
        <tr><td>IVA ({{ (float) $compra->iva_porcentaje }}%)</td><td class="n">@pesos($compra->iva)</td></tr>
        <tr class="t"><td>Total</td><td class="n">@pesos($compra->total)</td></tr>
    </table>

    <p>Estado: {{ $compra->estado }}. Pago: {{ $compra->metodo_pago_texto }}, {{ $compra->pagado_en ? 'confirmado el '.$compra->pagado_en->format('d/m/Y') : 'sin confirmar' }}.</p>
    <p class="nota">Este comprobante no reemplaza la factura electrónica de venta.</p>
</body>
</html>
