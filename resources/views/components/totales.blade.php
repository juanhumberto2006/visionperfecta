@props(['subtotal', 'iva', 'total', 'porcentaje' => config('tienda.iva')])
<dl>
    <dt>Base sin IVA</dt><dd>@pesos($subtotal)</dd>
    <dt>IVA ({{ (float) $porcentaje }}%)</dt><dd>@pesos($iva)</dd>
    <dt class="total">Total</dt><dd class="total">@pesos($total)</dd>
</dl>
