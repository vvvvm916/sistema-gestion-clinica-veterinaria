@extends('layouts.app')

@section('title', 'Reportes | SGCV')

@section('content')
    <h1 class="h3 mb-4">Reportes</h1>

    <form method="GET" action="{{ route('reportes.index') }}" class="row g-2 align-items-end mb-4">
        <div class="col-md-3">
            <label class="form-label" for="report-from">Desde</label>
            <input class="form-control" id="report-from" name="desde" type="date" value="{{ $desde->toDateString() }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="report-to">Hasta</label>
            <input class="form-control" id="report-to" name="hasta" type="date" value="{{ $hasta->toDateString() }}" required>
        </div>
        <div class="col-auto"><button class="btn btn-primary" type="submit">Actualizar</button></div>
    </form>
    <form method="POST" action="{{ route('reportes.pdf') }}" class="mb-4">
        @csrf
        <input type="hidden" name="desde" value="{{ $desde->toDateString() }}">
        <input type="hidden" name="hasta" value="{{ $hasta->toDateString() }}">
        <button class="btn btn-outline-danger" type="submit">Descargar reporte PDF</button>
    </form>

    <h2 class="h5">Citas · {{ $desde->toDateString() }} a {{ $hasta->toDateString() }}</h2>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">Total citas</div><div class="fs-3">{{ $totalCitas }}</div></div></div></div>
        @foreach (['programada' => 'primary', 'atendida' => 'success', 'cancelada' => 'secondary'] as $estado => $color)
            <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">{{ ucfirst($estado) }}</div><div class="fs-3 text-{{ $color }}">{{ $estadosCitas[$estado] }}</div></div></div></div>
        @endforeach
    </div>

    <h2 class="h5">Comprobantes internos</h2>
    <p class="text-muted small">El cobro se suma según la fecha de cada abono. El saldo pendiente refleja el saldo actual de comprobantes creados o actualizados en el rango.</p>
    <div class="row g-3 mb-4">
        <div class="col-md-6"><div class="card h-100"><div class="card-body"><div class="text-muted">Total cobrado</div><div class="fs-3">${{ number_format((float) $totalCobrado, 2) }}</div></div></div></div>
        <div class="col-md-6"><div class="card h-100"><div class="card-body"><div class="text-muted">Saldo pendiente</div><div class="fs-3">${{ number_format((float) $saldoPendiente, 2) }}</div></div></div></div>
    </div>

    <h2 class="h5">Inventario actual</h2>
    <div class="row g-3">
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">Productos</div><div class="fs-3">{{ $totalProductos }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100 border-warning"><div class="card-body"><div class="text-muted">Bajo stock o agotado</div><div class="fs-3 text-warning-emphasis">{{ $productosBajoStock }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100 border-danger"><div class="card-body"><div class="text-muted">Vencidos</div><div class="fs-3 text-danger">{{ $productosVencidos }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100 border-info"><div class="card-body"><div class="text-muted">Vencen en 30 días</div><div class="fs-3 text-info-emphasis">{{ $productosPorVencer }}</div></div></div></div>
    </div>

    <section class="mt-5">
        <h2 class="h5">Historial de generación de reportes</h2>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead><tr><th>Generado por</th><th>Correo</th><th>Período</th><th>Fecha de generación</th></tr></thead>
                <tbody>
                    @forelse ($generaciones as $generacion)
                        <tr>
                            <td>{{ $generacion->generado_por }}</td>
                            <td>{{ $generacion->correo_generador }}</td>
                            <td>{{ $generacion->desde->toDateString() }} a {{ $generacion->hasta->toDateString() }}</td>
                            <td>{{ $generacion->created_at->format('Y-m-d H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Aún no se han generado archivos PDF.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection