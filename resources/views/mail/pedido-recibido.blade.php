<x-mail::message>
# Recibimos tu pedido

Hola, {{ $compra->nombre_cliente }}. Tu pedido es el **{{ $compra->referencia }}** por **@pesos($compra->total)**.

@if ($compra->metodo_pago === 'transferencia')
Lo enviaremos cuando confirmemos tu transferencia.
@if (config('tienda.datos_transferencia'))
{{ config('tienda.datos_transferencia') }}
@endif
@else
Lo pagas cuando lo recibas.
@endif

<x-mail::button :url="route('pedidos.show', $compra->referencia)">
Ver mi pedido
</x-mail::button>

{{ config('tienda.nombre') }}<br>
{{ config('tienda.telefono') }}
</x-mail::message>
