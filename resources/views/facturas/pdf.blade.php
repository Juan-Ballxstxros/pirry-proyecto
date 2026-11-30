@php
    $cop = fn ($v) => '$'.number_format((float) $v, 0, ',', '.');
    $e = $f['emisor'];
    $c = $f['cliente'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Factura {{ $f['numero'] }}</title>
<style>
    @page { margin: 32px 36px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2430; }
    h1 { font-size: 20px; margin: 0; color: #e6702a; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .right { text-align: right; }
    .center { text-align: center; }
    .muted { color: #6b7280; }
    .box { border: 1px solid #e5e7eb; padding: 8px 10px; }
    .items th { background: #fff4ec; text-align: left; padding: 7px 6px; border-bottom: 2px solid #ff8c42; }
    .items td { padding: 7px 6px; border-bottom: 1px solid #eee; }
    .totales td { padding: 5px 6px; }
    .total-final td { font-size: 14px; font-weight: bold; border-top: 2px solid #ff8c42; padding-top: 8px; }
    .pie { margin-top: 28px; font-size: 9.5px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <h1>{{ $e['razon_social'] }}</h1>
                @if($e['nit'])<div>NIT {{ $e['nit'] }}</div>@endif
                @if($e['regimen'])<div class="muted">{{ $e['regimen'] }}</div>@endif
                @if($e['direccion'])<div class="muted">{{ $e['direccion'] }}</div>@endif
                @if($e['ciudad'])<div class="muted">{{ $e['ciudad'] }}</div>@endif
                @if($e['telefono'])<div class="muted">Tel. {{ $e['telefono'] }}</div>@endif
                @if($e['correo'])<div class="muted">{{ $e['correo'] }}</div>@endif
            </td>
            <td class="right">
                <div style="font-size:15px; font-weight:bold;">FACTURA DE VENTA</div>
                <div style="font-size:15px; color:#e6702a; font-weight:bold;">{{ $f['numero'] }}</div>
                <div class="muted">Fecha: {{ \Illuminate\Support\Carbon::parse($f['fecha'])->format('d/m/Y H:i') }}</div>
                <div class="muted">Pedido: {{ $f['pedido'] }}</div>
            </td>
        </tr>
    </table>

    <br>
    <div class="box">
        <strong>Cliente:</strong> {{ $c['nombre'] }}
        @if($c['documento']) &nbsp;·&nbsp; <strong>Documento:</strong> {{ $c['documento'] }}@endif
        @if($c['correo']) &nbsp;·&nbsp; {{ $c['correo'] }}@endif
    </div>

    <br>
    <table class="items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="center" style="width:50px;">Cant.</th>
                <th class="right" style="width:90px;">Vr. unitario</th>
                <th class="right" style="width:90px;">Vr. total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($f['items'] as $item)
            <tr>
                <td>{{ $item['nombre'] }}</td>
                <td class="center">{{ $item['cantidad'] }}</td>
                <td class="right">{{ $cop($item['precio']) }}</td>
                <td class="right">{{ $cop($item['subtotal']) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <br>
    <table class="totales" style="width:50%; margin-left:50%;">
        @if($f['impuesto_porcentaje'] > 0)
        <tr><td class="muted">Base gravable</td><td class="right">{{ $cop($f['base']) }}</td></tr>
        <tr><td class="muted">{{ $f['impuesto_nombre'] }} ({{ rtrim(rtrim(number_format($f['impuesto_porcentaje'], 2, ',', '.'), '0'), ',') }}%)</td><td class="right">{{ $cop($f['impuesto']) }}</td></tr>
        @endif
        <tr class="total-final"><td>TOTAL PAGADO</td><td class="right">{{ $cop($f['total']) }}</td></tr>
    </table>

    <br>
    <div class="box">
        <strong>Método de pago:</strong> {{ $f['metodo_pago'] }}
        @if($f['fecha_pago']) &nbsp;·&nbsp; <strong>Pagado el:</strong> {{ \Illuminate\Support\Carbon::parse($f['fecha_pago'])->format('d/m/Y H:i') }}@endif
        @if($f['transaccion']) &nbsp;·&nbsp; <strong>Ref. transacción:</strong> {{ $f['transaccion'] }}@endif
    </div>

    <div class="pie">{{ $f['leyenda'] }}</div>
</body>
</html>