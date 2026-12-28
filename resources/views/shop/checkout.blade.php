@extends('layouts.shop')

@section('title', 'Finalizar pedido')

@section('content')
    <h1 class="mb-4">Finalizar pedido</h1>

    <div class="row g-5">
        <div class="col-lg-7">
            <form action="{{ route('checkout.process') }}" method="POST" onsubmit="this.querySelector('[type=submit]').disabled = true">
                @csrf
                <h2 class="h4">Datos de entrega</h2>
                @foreach ([['nombre', 'Nombre completo', 'text', 'name', Auth::user()->name], ['email', 'Correo electrónico', 'email', 'email', Auth::user()->email], ['telefono', 'Teléfono', 'tel', 'tel', ''], ['direccion', 'Dirección, barrio y ciudad', 'text', 'street-address', '']] as [$campo, $texto, $tipo, $auto, $valor])
                    <div class="mb-3">
                        <label for="{{ $campo }}" class="form-label">{{ $texto }}</label>
                        <input type="{{ $tipo }}" class="form-control @error($campo) is-invalid @enderror" id="{{ $campo }}" name="{{ $campo }}" value="{{ old($campo, $valor) }}" autocomplete="{{ $auto }}" required>
                        @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endforeach

                <fieldset class="my-4">
                    <legend class="h4">Cómo quieres pagar</legend>
                    @foreach (['contra_entrega' => ['Pago contra entrega', 'Pagas cuando recibes el pedido.'], 'transferencia' => ['Transferencia bancaria', 'Enviamos el pedido cuando confirmemos la transferencia.']] as $valor => [$texto, $ayuda])
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="metodo_pago" id="{{ $valor }}" value="{{ $valor }}" @checked(old('metodo_pago', 'contra_entrega') === $valor)>
                            <label class="form-check-label" for="{{ $valor }}">{{ $texto }}<br><span class="text-muted">{{ $ayuda }}</span></label>
                        </div>
                    @endforeach
                    @error('metodo_pago')<div class="text-danger">{{ $message }}</div>@enderror
                </fieldset>

                <button type="submit" class="btn btn-primary btn-lg">Hacer pedido</button>
                <a href="{{ route('cart.index') }}" class="btn btn-link">Volver al carrito</a>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="resumen">
                <dl class="mb-3">
                    @foreach ($lineas as $l)
                        <dt>{{ $l->cantidad }} × {{ $l->producto->nombre }}</dt><dd>@pesos($l->total)</dd>
                    @endforeach
                </dl>
                <x-totales :subtotal="$subtotal" :iva="$iva" :total="$total" />
            </div>
        </div>
    </div>
@endsection
