<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte SGCV</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #202b38; font-size: 12px; }
        h1, h2 { color: #174b75; }
        h1 { margin-bottom: 4px; }
        h2 { margin-top: 24px; font-size: 16px; }
        .muted { color: #667085; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid #d5dbe2; text-align: left; }
        th { background: #edf3f8; }
    </style>
</head>
<body>
    <h1>SGCV · Reporte</h1>
    <p class="muted">Período: {{ $desde->toDateString() }} a {{ $hasta->toDateString() }}</p>
    <p class="muted">Generado por: {{ $generadoPor }} ({{ $correoGenerador }})<br>Fecha de generación: {{ $generadoEn->format('Y-m-d H:i:s') }}</p>

    <h2>Citas</h2>
    <table>
        <tbody>
            <tr><th>Total</th><td>{{ $totalCitas }}</td></tr>
            <tr><th>Programadas</th><td>{{ $estadosCitas['programada'] }}</td></tr>
            <tr><th>Atendidas</th><td>{{ $estadosCitas['atendida'] }}</td></tr>
            <tr><th>Canceladas</th><td>{{ $estadosCitas['cancelada'] }}</td></tr>
        </tbody>
    </table>

    <h2>Comprobantes internos</h2>
    <table>
        <tbody>
            <tr><th>Total cobrado en el período</th><td>${{ number_format((float) $totalCobrado, 2) }}</td></tr>
            <tr><th>Saldo pendiente</th><td>${{ number_format((float) $saldoPendiente, 2) }}</td></tr>
        </tbody>
    </table>

    <h2>Inventario actual</h2>
    <table>
        <tbody>
            <tr><th>Productos</th><td>{{ $totalProductos }}</td></tr>
            <tr><th>Bajo stock o agotados</th><td>{{ $productosBajoStock }}</td></tr>
            <tr><th>Vencidos</th><td>{{ $productosVencidos }}</td></tr>
            <tr><th>Vencen en 30 días</th><td>{{ $productosPorVencer }}</td></tr>
        </tbody>
    </table>
</body>
</html>
