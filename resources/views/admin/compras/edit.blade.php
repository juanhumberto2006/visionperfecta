@extends('adminlte::page')

@section('title', 'Compra N° '.$compra->id)

@section('content_header')
    <a href="{{ route('compras.index') }}">Compras</a>
    <h1>Compra N° {{ $compra->id }}</h1>
    <p class="mb-0">{{ $compra->proveedor->empresa ?? 'Sin proveedor' }}, {{ \Illuminate\Support\Carbon::parse($compra->fecha)->format('d/m/Y') }}{{ $compra->observaciones ? '. '.$compra->observaciones : '' }}</p>
@stop

@section('content')
    <livewire:admin.compras.items-compra :compra="$compra" />
@stop
