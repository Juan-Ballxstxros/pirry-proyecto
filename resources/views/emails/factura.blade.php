@php
    $cop = fn ($v) => '$'.number_format((float) $v, 0, ',', '.');
    $e = $f['emisor'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Factura {{ $f['numero'] }}</title>
</head>
<body style="margin:0; padding:0; background:#f3f5fa; font-family:'Segoe UI', Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:16px; overflow:hidden; max-width:100%;">
                    <tr>
                        <td style="background:#ff8c42; padding:24px 32px;">
                            <span style="color:#fff; font-size:20px; font-weight:700;">{{ $e['razon_social'] }}</span><br>
                            <span style="color:#fff; font-size:13px; opacity:.9;">Factura {{ $f['numero'] }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="font-size:20px; color:#1f2430; margin:0 0 12px;">¡Gracias por tu compra, {{ $f['cliente']['nombre'] }}!</h1>
                            <p style="font-size:14.5px; color:#4b5563; line-height:1.6; margin:0 0 20px;">
                                Recibimos tu pago del pedido <strong>{{ $f['pedido'] }}</strong>.
                                Aquí está el detalle de tu factura@if($conAdjunto), también adjunta en PDF @endif.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px; color:#1f2430; border-collapse:collapse;">
                                <tr style="background:#fff4ec;">
                                    <th align="left" style="padding:10px 8px;">Producto</th>
                                    <th align="center" style="padding:10px 8px;">Cant.</th>
                                    <th align="right" style="padding:10px 8px;">Valor</th>
                                </tr>
                                @foreach($f['items'] as $item)
                                <tr>
                                    <td style="padding:10px 8px; border-bottom:1px solid #eee;">{{ $item['nombre'] }}</td>
                                    <td align="center" style="padding:10px 8px; border-bottom:1px solid #eee;">{{ $item['cantidad'] }}</td>
                                    <td align="right" style="padding:10px 8px; border-bottom:1px solid #eee;">{{ $cop($item['subtotal']) }}</td>
                                </tr>
                                @endforeach
                                @if($f['impuesto_porcentaje'] > 0)
                                <tr>
                                    <td colspan="2" align="right" style="padding:8px; color:#6b7280;">Base gravable</td>
                                    <td align="right" style="padding:8px; color:#6b7280;">{{ $cop($f['base']) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2" align="right" style="padding:8px; color:#6b7280;">{{ $f['impuesto_nombre'] }} ({{ rtrim(rtrim(number_format($f['impuesto_porcentaje'], 2, ',', '.'), '0'), ',') }}%)</td>
                                    <td align="right" style="padding:8px; color:#6b7280;">{{ $cop($f['impuesto']) }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td colspan="2" align="right" style="padding:12px 8px; font-size:16px; font-weight:700;">Total pagado</td>
                                    <td align="right" style="padding:12px 8px; font-size:16px; font-weight:700; color:#e6702a;">{{ $cop($f['total']) }}</td>
                                </tr>
                            </table>

                            <p style="font-size:13px; color:#6b7280; line-height:1.7; margin:20px 0 0;">
                                Método de pago: <strong>{{ $f['metodo_pago'] }}</strong><br>
                                @if($f['transaccion'])Referencia de la transacción: {{ $f['transaccion'] }}<br>@endif
                                Fecha: {{ \Illuminate\Support\Carbon::parse($f['fecha'])->format('d/m/Y H:i') }}
                            </p>

                            <p style="font-size:12.5px; color:#9ca3af; line-height:1.6; margin:24px 0 0;">
                                {{ $e['razon_social'] }}@if($e['nit']) · NIT {{ $e['nit'] }}@endif
                                @if($e['direccion']) · {{ $e['direccion'] }}@endif
                                @if($e['ciudad']) · {{ $e['ciudad'] }}@endif
                                <br>{{ $f['leyenda'] }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>