@extends('layouts.auth')

@section('title', 'Verifica tu correo - El Pirry')

@section('side_title')
    <h1 class="display-6">Un último paso</h1>
@endsection
@section('side_text')
    <p class="fs-5 opacity-75">Confirmamos tu correo para proteger tu cuenta y enviarte las facturas de tus pedidos.</p>
@endsection

@section('content')
<h2 class="fw-bold mb-2">Verifica tu correo</h2>
<p class="text-muted mb-4">
    Te enviamos un código de 6 dígitos a <strong>{{ $correo }}</strong>. Escríbelo aquí para continuar.
    Revisa también la carpeta de spam.
</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errorEnvio)
    <div class="alert alert-danger">{{ $errorEnvio }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<form action="{{ route('verificacion.verificar') }}" method="POST" class="mb-3">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="codigo">Código de verificación</label>
        <input type="text" id="codigo" name="codigo" class="form-control form-control-lg text-center"
               style="letter-spacing: .5em; font-size: 1.6rem; font-weight: 700;"
               inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
               placeholder="000000" required autofocus>
    </div>
    <button type="submit" class="btn btn-pirry btn-lg w-100">Verificar correo</button>
</form>

<form action="{{ route('verificacion.reenviar') }}" method="POST" class="mb-4">
    @csrf
    <button type="submit" class="btn btn-outline-secondary w-100">Reenviar código</button>
    @if($segundos > 0)
        <small class="text-muted d-block mt-2 text-center">Podrás pedir otro en {{ $segundos }} segundos.</small>
    @endif
</form>

<details class="mb-4">
    <summary class="text-muted" style="cursor:pointer;">¿Escribiste mal tu correo? Cámbialo</summary>
    <form action="{{ route('verificacion.cambiar') }}" method="POST" class="mt-3">
        @csrf
        <input type="email" name="correo" class="form-control mb-2" placeholder="tu-correo@ejemplo.com" value="{{ old('correo') }}" required>
        <button type="submit" class="btn btn-outline-secondary w-100">Cambiar correo y enviar código</button>
    </form>
</details>

<form action="{{ route('logout') }}" method="POST" class="text-center">
    @csrf
    <button type="submit" class="btn btn-link text-muted">Cerrar sesión</button>
</form>
@endsection
