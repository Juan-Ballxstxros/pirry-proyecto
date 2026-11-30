@php
    $cop = fn ($v) => '$'.number_format((float) $v, 0, ',', '.');
    $r = $d['resumen'];
    $maxProd = max(1, collect($d['productos_top'])->max('cantidad') ?? 1);
    $maxHora = max(1, collect($d['horarios_pico']['serie'])->max('total') ?? 1);
    $maxDia = max(1, collect($d['ventas_por_dia'])->max('total') ?? 1);
    $destacadas = $d['horarios_pico']['horarios_destacados'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Estadísticas {{ $d['desde'] }} a {{ $d['hasta'] }}</title>
<style>
    @page { margin: 30px 34px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1f2430; }
    h1 { font-size: 19px; margin: 0; color: #e6702a; }
    h2 { font-size: 13px; margin: 22px 0 6px; padding-bottom: 3px; border-bottom: 2px solid #ff8c42; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #fff4ec; text-align: left; padding: 5px 6px; border-bottom: 1px solid #ff8c42; }
    td { padding: 4px 6px; border-bottom: 1px solid #eee; }
    .r { text-align: right; }
    .muted { color: #6b7280; }
    .kpis td { width: 25%; border: 1px solid #e5e7eb; padding: 8px; vertical-align: top; }
    .kpi-v { font-size: 15px; font-weight: bold; color: #e6702a; }
    .barra { height: 8px; background: #ffd8b8; }
    .barra.pico { background: #ff8c42; }
    .pie { margin-top: 22px; font-size: 9px; color: #9ca3af; text-align: center; }
    .nobreak { page-break-inside: avoid; }
</style>
</head>
<body>
    <h1>Estadísticas — {{ config('app.name', 'El Pirry') }}</h1>
    <div class="muted">
        Periodo: {{ \Illuminate\Support\Carbon::parse($d['desde'])->format('d/m/Y') }}
        al {{ \Illuminate\Support\Carbon::parse($d['hasta'])->format('d/m/Y') }} ({{ $d['rango_dias'] }} días)
        · Generado: {{ $generado->format('d/m/Y H:i') }}
    </div>

    <h2>Resumen</h2>
    <table class="kpis">
        <tr>
            <td><div class="muted">Ingresos en el periodo</div><div class="kpi-v">{{ $cop($r['ingresos_totales']) }}</div></td>
            <td><div class="muted">Pedidos en el periodo</div><div class="kpi-v">{{ $r['pedidos_totales'] }}</div></td>
            <td><div class="muted">Ticket promedio</div><div class="kpi-v">{{ $cop($r['ticket_promedio']) }}</div></td>
            <td><div class="muted">Horas pico</div><div class="kpi-v" style="font-size:11px;">{{ implode(', ', $destacadas) ?: '—' }}</div></td>
        </tr>
        <tr>
            <td><div class="muted">Pedidos de hoy</div><div class="kpi-v">{{ $r['pedidos_hoy'] }}</div></td>
            <td><div class="muted">Ingresos de hoy</div><div class="kpi-v">{{ $cop($r['ingresos_hoy']) }}</div></td>
            <td><div class="muted">Usuarios activos</div><div class="kpi-v">{{ $r['usuarios_activos'] }}</div></td>
            <td><div class="muted">Productos activos</div><div class="kpi-v">{{ $r['productos_activos'] }}</div></td>
        </tr>
    </table>

    <h2>Productos más vendidos</h2>
    @if(count($d['productos_top']))
    <table class="nobreak">
        <tr><th>Producto</th><th class="r" style="width:60px;">Unidades</th><th class="r" style="width:80px;">Ingresos</th><th style="width:140px;"></th></tr>
        @foreach($d['productos_top'] as $p)
        <tr>
            <td>{{ $p['nombre'] }}</td>
            <td class="r">{{ $p['cantidad'] }}</td>
            <td class="r">{{ $cop($p['ingresos']) }}</td>
            <td><div class="barra pico" style="width: {{ max(2, round($p['cantidad'] / $maxProd * 100)) }}%;"></div></td>
        </tr>
        @endforeach
    </table>
    @else
        <div class="muted">Aún no hay ventas de productos en este periodo.</div>
    @endif

    <h2>Pedidos por estado</h2>
    @if(count($d['pedidos_por_estado']))
    <table class="nobreak" style="width:50%;">
        <tr><th>Estado</th><th class="r">Pedidos</th></tr>
        @foreach($d['pedidos_por_estado'] as $e)
        <tr><td>{{ $e['estado'] }}</td><td class="r">{{ $e['total'] }}</td></tr>
        @endforeach
    </table>
    @else
        <div class="muted">Aún no hay pedidos en este periodo.</div>
    @endif

    <h2>Ventas por horario</h2>
    <table>
        <tr><th style="width:50px;">Hora</th><th class="r" style="width:55px;">Pedidos</th><th class="r" style="width:85px;">Total</th><th></th></tr>
        @foreach($d['horarios_pico']['serie'] as $h)
        <tr>
            <td>{{ $h['etiqueta'] }}</td>
            <td class="r">{{ $h['pedidos'] }}</td>
            <td class="r">{{ $cop($h['total']) }}</td>
            <td>@if($h['total'] > 0)<div class="barra {{ in_array($h['etiqueta'], $destacadas, true) ? 'pico' : '' }}" style="width: {{ max(2, round($h['total'] / $maxHora * 100)) }}%;"></div>@endif</td>
        </tr>
        @endforeach
    </table>

    <h2>Usuarios por rol</h2>
    @if(count($d['usuarios_por_rol']))
    <table class="nobreak" style="width:50%;">
        <tr><th>Rol</th><th class="r">Usuarios</th></tr>
        @foreach($d['usuarios_por_rol'] as $u)
        <tr><td>{{ $u['rol'] }}</td><td class="r">{{ $u['total'] }}</td></tr>
        @endforeach
    </table>
    @endif

    <h2>Ventas por día</h2>
    <table>
        <tr><th style="width:70px;">Fecha</th><th class="r" style="width:55px;">Pedidos</th><th class="r" style="width:85px;">Total</th><th></th></tr>
        @foreach($d['ventas_por_dia'] as $v)
        <tr>
            <td>{{ \Illuminate\Support\Carbon::parse($v['fecha'])->format('d/m/Y') }}</td>
            <td class="r">{{ $v['pedidos'] }}</td>
            <td class="r">{{ $cop($v['total']) }}</td>
            <td>@if($v['total'] > 0)<div class="barra pico" style="width: {{ max(2, round($v['total'] / $maxDia * 100)) }}%;"></div>@endif</td>
        </tr>
        @endforeach
        <tr>
            <td><strong>Total</strong></td>
            <td class="r"><strong>{{ collect($d['ventas_por_dia'])->sum('pedidos') }}</strong></td>
            <td class="r"><strong>{{ $cop(collect($d['ventas_por_dia'])->sum('total')) }}</strong></td>
            <td></td>
        </tr>
    </table>

    <div class="pie">Reporte generado automáticamente por {{ config('app.name', 'El Pirry') }}.</div>
</body>
</html>
