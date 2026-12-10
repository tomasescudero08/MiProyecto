<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte de reservas</title>
<style>
    @page { margin: 28px 32px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
    .cabecera { background: #111; color: #fff; padding: 14px 18px; }
    .cabecera h1 { margin: 0; font-size: 20px; letter-spacing: 1px; }
    .cabecera h1 span { color: #C9A227; font-style: italic; }
    .cabecera p { margin: 4px 0 0; color: #bbb; font-size: 9px; }
    h2 { font-size: 12px; color: #111; border-bottom: 2px solid #C9A227; padding-bottom: 3px; margin: 18px 0 8px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #111; color: #C9A227; text-align: left; padding: 6px; font-size: 9px; }
    td { padding: 5px 6px; border-bottom: 1px solid #ddd; }
    tr:nth-child(even) td { background: #f7f5ee; }
    .num { text-align: right; }
    .resumen td { border: 1px solid #ddd; }
    .resumen td.valor { font-weight: bold; text-align: right; width: 140px; }
    .filtros { color: #555; margin-top: 6px; }
    .pie { position: fixed; bottom: 0; left: 0; right: 0; font-size: 8px; color: #888; text-align: center; }
</style>
</head>
<body>
    <div class="cabecera">
        <h1>HOTEL<span>PRO</span> · Reporte de reservas</h1>
        <p>Generado por {{ $usuario }} el {{ $generado }}</p>
    </div>

    <p class="filtros">
        <strong>Filtros aplicados:</strong>
        @if (count($filtros))
            @foreach ($filtros as $nombre => $valor)
                {{ $nombre }}: {{ $valor }}@if (! $loop->last) · @endif
            @endforeach
        @else
            ninguno (todas las reservas)
        @endif
    </p>

    <h2>Resumen de indicadores</h2>
    <table class="resumen">
        @foreach ($resumen as [$indicador, $valor])
            <tr>
                <td>{{ $indicador }}</td>
                <td class="valor">{{ is_float($valor) ? 'US$ ' . number_format($valor, 2) : $valor }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Historial de reservas ({{ $reservas->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Habitación</th><th>Cliente</th><th>Entrada</th>
                <th>Salida</th><th class="num">Noches</th><th>Estado</th><th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reservas as $r)
                <tr>
                    <td>{{ $r['id'] }}</td>
                    <td>{{ $r['habitacion'] }}</td>
                    <td>{{ $r['cliente'] }}</td>
                    <td>{{ $r['entrada'] }}</td>
                    <td>{{ $r['salida'] }}</td>
                    <td class="num">{{ $r['noches'] }}</td>
                    <td>{{ $r['estado'] }}</td>
                    <td class="num">US$ {{ number_format($r['total'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No hay reservas con esos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pie">HotelPro · Reporte confidencial · {{ $generado }}</div>
</body>
</html>
