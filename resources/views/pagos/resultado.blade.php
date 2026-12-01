@extends('layouts.store')

@section('title', 'Resultado del pago - El Pirry')
@section('body_class', 'pagos-page')

@php
    $estadoPago = $pedido?->estado_pago ?? 'pendiente';
    $pendiente = $pedido && $estadoPago === 'pendiente' && $pedido->pago_transaccion_id;
@endphp

@push('styles')
@if($pendiente)
{{-- Pago en proceso (PSE / Nequi pueden tardar): la página se refresca sola. --}}
<meta http-equiv="refresh" content="10">
@endif
@endpush

@section('content')
<section class="py-5">
    <div class="container" style="max-width:560px;">
        <div class="card shadow-sm border-0 text-center p-4">
            @if(! $pedido)
                <div style="font-size:48px;">🤔</div>
                <h2 class="h4 mt-2">No encontramos un pago para mostrar</h2>
                <p class="text-muted">Revisa tus pedidos para ver el estado de cada uno.</p>
                <a href="{{ route('mis-pedidos') }}" class="btn btn-warning fw-semibold">Ir a mis pedidos</a>
            @elseif($estadoPago === 'aprobado')
                <div style="font-size:48px;">✅</div>
                <h2 class="h4 mt-2">¡Pago aprobado!</h2>
                <p class="text-muted mb-1">Pedido <strong>{{ $pedido->codigo }}</strong> · ${{ number_format($pedido->total, 0, ',', '.') }}</p>
                <p class="text-muted">Ya estamos preparando tu pedido. Te enviamos la factura a tu correo.</p>
                <div class="d-flex gap-2 justify-content-center flex-wrap">
                    <a href="{{ route('mis-pedidos') }}" class="btn btn-warning fw-semibold">Seguir mi pedido</a>
                    @if($pedido->factura_numero)
                        <a href="{{ route('facturas.descargar', $pedido) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">🧾 Ver factura</a>
                    @endif
                </div>
            @elseif($pendiente)
                <div style="font-size:48px;">⏳</div>
                <h2 class="h4 mt-2">Tu pago está en proceso</h2>
                <p class="text-muted">Pedido <strong>{{ $pedido->codigo }}</strong>. PayPal aún no confirma el cobro. Esta página se actualiza sola y te enviaremos la factura al correo cuando se apruebe.</p>
                <a href="{{ route('mis-pedidos') }}" class="btn btn-outline-secondary">Ir a mis pedidos</a>
            @else
                <div style="font-size:48px;">❌</div>
                <h2 class="h4 mt-2">
                    @if($errorConsulta) No pudimos verificar tu pago
                    @elseif($cancelado) Cancelaste el pago
                    @elseif($estadoPago === 'rechazado') Tu pago fue rechazado
                    @elseif($estadoPago === 'anulado') Tu pago fue anulado
                    @else Tu pago no se completó @endif
                </h2>
                <p class="text-muted">
                    Pedido <strong>{{ $pedido->codigo }}</strong>. No se hizo ningún cobro
                    @if($errorConsulta)(si ya pagaste, en unos minutos se reflejará en "Mis pedidos")@endif.
                    Puedes intentarlo de nuevo cuando quieras.
                </p>
                <div class="d-flex gap-2 justify-content-center flex-wrap">
                    @if(! in_array($pedido->estado, ['cancelado'], true))
                        <a href="{{ route('pagos.pagar', $pedido) }}" class="btn btn-warning fw-semibold">💳 Reintentar pago</a>
                    @endif
                    <a href="{{ route('mis-pedidos') }}" class="btn btn-outline-secondary">Mis pedidos</a>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
