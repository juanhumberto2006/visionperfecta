@extends('adminlte::auth.auth-page', ['authType' => 'login'])

@section('auth_header', 'Iniciar sesión')

@section('auth_body')
    <form action="{{ route('login') }}" method="post">
        @csrf
        <div class="form-group">
            <label for="email">Correo electrónico</label>
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email')<span class="invalid-feedback" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="form-group">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
            @error('password')<span class="invalid-feedback" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="custom-control custom-checkbox mb-3">
            <input type="checkbox" class="custom-control-input" name="remember" id="remember" @checked(old('remember'))>
            <label class="custom-control-label" for="remember">Mantener la sesión abierta</label>
        </div>
        <button type="submit" class="btn btn-dark btn-block">Iniciar sesión</button>
    </form>
@stop

@section('auth_footer')
    <a href="{{ route('password.request') }}">Olvidé mi contraseña</a><br>
    <a href="{{ route('register') }}">Crear cuenta</a><br>
    <a href="{{ route('shop.index') }}">Volver a la tienda</a>
@stop
