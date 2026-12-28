@extends('adminlte::page')

@section('title', 'Registrar compra')

@section('content_header')
    <a href="{{ route('compras.index') }}">Compras</a>
    <h1>Registrar compra</h1>
@stop

@section('content')
    <div class="card">
        <form action="{{ route('compras.store') }}" method="POST" class="card-body">
            @csrf
            <div class="row">
                <div class="col-md-5 form-group">
                    <label for="proveedor_id">Proveedor</label>
                    <select id="proveedor_id" name="proveedor_id" class="form-control @error('proveedor_id') is-invalid @enderror" required>
                        <option value="">Selecciona un proveedor</option>
                        @foreach ($proveedores as $p)
                            <option value="{{ $p->id }}" @selected(old('proveedor_id') == $p->id)>{{ $p->empresa }} ({{ $p->nombre }})</option>
                        @endforeach
                    </select>
                    @error('proveedor_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-3 form-group">
                    <label for="fecha">Fecha</label>
                    <input type="date" id="fecha" name="fecha" class="form-control @error('fecha') is-invalid @enderror" value="{{ old('fecha', today()->toDateString()) }}" required>
                    @error('fecha')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-4 form-group">
                    <label for="observaciones">Observaciones (opcional)</label>
                    <input type="text" id="observaciones" name="observaciones" maxlength="255" class="form-control" value="{{ old('observaciones') }}">
                </div>
            </div>
            <button type="submit" class="btn btn-dark">Continuar y agregar productos</button>
            <a class="btn btn-link" href="{{ route('compras.index') }}">Cancelar</a>
        </form>
    </div>
@stop
