<div>
    <div class="card">
        <div class="card-header"><h3 class="card-title">Agregar producto</h3></div>
        <form wire:submit="agregar" class="card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="productoId">Producto</label>
                    <select id="productoId" wire:model.live="productoId" class="form-control @error('productoId') is-invalid @enderror">
                        <option value="">Selecciona un producto</option>
                        @foreach ($productos as $p)<option value="{{ $p->id }}">{{ $p->nombre }} ({{ $p->codigo }})</option>@endforeach
                    </select>
                    @error('productoId')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                @foreach ([['cantidad', 'Cantidad', 'number', 1], ['precioCompra', 'Precio de compra', 'number', 'any'], ['precioVenta', 'Precio de venta sin IVA', 'number', 'any']] as [$campo, $texto, $tipo, $paso])
                    <div class="col-md-2 form-group">
                        <label for="{{ $campo }}">{{ $texto }}</label>
                        <input type="{{ $tipo }}" id="{{ $campo }}" wire:model="{{ $campo }}" step="{{ $paso }}" min="0" class="form-control @error($campo) is-invalid @enderror">
                        @error($campo)<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                @endforeach
                <div class="col-md-3 form-group">
                    <label for="codigoLote">Código de lote (opcional)</label>
                    <input type="text" id="codigoLote" wire:model="codigoLote" class="form-control @error('codigoLote') is-invalid @enderror">
                    @error('codigoLote')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-3 form-group">
                    <label for="fechaVencimiento">Vencimiento (opcional)</label>
                    <input type="date" id="fechaVencimiento" wire:model="fechaVencimiento" class="form-control @error('fechaVencimiento') is-invalid @enderror">
                    @error('fechaVencimiento')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </div>
            <button type="submit" class="btn btn-dark" wire:loading.attr="disabled">Agregar</button>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Producto</th><th>Lote</th><th class="text-right">Cantidad</th><th class="text-right">Precio</th><th class="text-right">Total</th><th></th></tr></thead>
                <tbody>
                    @forelse ($compra->detalles as $d)
                        <tr wire:key="d{{ $d->id }}">
                            <td>{{ $d->producto->nombre }}</td>
                            <td>{{ $d->lote->codigo_lote ?? '' }}</td>
                            <td class="text-right">{{ $d->cantidad }}</td>
                            <td class="text-right">@pesos($d->precio_unitario)</td>
                            <td class="text-right">@pesos($d->subtotal)</td>
                            <td class="text-right"><button type="button" class="btn btn-sm btn-outline-danger" wire:click="quitar({{ $d->id }})">Quitar</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Agrega el primer producto de esta compra.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th colspan="4" class="text-right">Total</th><th class="text-right">@pesos($compra->total)</th><th></th></tr></tfoot>
            </table>
        </div>
        <form wire:submit="finalizar" class="card-body border-top">
            <div class="form-group" style="max-width: 24rem">
                <label for="sucursalId">Sucursal que recibe</label>
                <select id="sucursalId" wire:model="sucursalId" class="form-control @error('sucursalId') is-invalid @enderror">
                    <option value="">Selecciona una sucursal</option>
                    @foreach ($sucursales as $s)<option value="{{ $s->id }}">{{ $s->nombre }}</option>@endforeach
                </select>
                @error('sucursalId')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <p>Al finalizar, las unidades entran al inventario, se actualizan los precios de los productos y la compra ya no se puede cambiar.</p>
            <button type="submit" class="btn btn-success" wire:loading.attr="disabled" wire:confirm="¿Finalizar la compra e ingresar el stock?">Finalizar compra</button>
        </form>
    </div>
</div>
