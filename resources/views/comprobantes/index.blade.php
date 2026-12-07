@extends('layouts.app')

@section('title', 'Comprobantes internos | SGCV')

@section('content')
    <h1 class="h3 mb-4">Comprobantes internos</h1>
    <p class="text-muted">Documentos internos no fiscales.</p>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Crear comprobante</h2>
            <form method="POST" action="{{ route('comprobantes.store') }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="receipt-owner">Dueño</label>
                    <select class="form-select" id="receipt-owner" name="dueno_id" required>
                        <option value="">Selecciona dueño</option>
                        @foreach ($duenos as $dueno)
                            <option value="{{ $dueno->id }}" @selected(old('dueno_id') == $dueno->id)>{{ $dueno->nombre }} · {{ $dueno->documento }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="receipt-pet">Mascota (opcional)</label>
                    <select class="form-select" id="receipt-pet" name="mascota_id">
                        <option value="">Sin mascota</option>
                        @foreach ($mascotas as $mascota)
                            <option value="{{ $mascota->id }}" @selected(old('mascota_id') == $mascota->id)>{{ $mascota->nombre }} · {{ $mascota->dueno->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="receipt-concept">Concepto</label>
                    <input class="form-control" id="receipt-concept" name="concepto" value="{{ old('concepto') }}" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="receipt-total">Total</label>
                    <input class="form-control" id="receipt-total" name="monto_total" type="number" step="0.01" min="0.01" value="{{ old('monto_total') }}" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="receipt-paid">Abono inicial</label>
                    <input class="form-control" id="receipt-paid" name="monto_pagado" type="number" step="0.01" min="0" value="{{ old('monto_pagado', '0') }}">
                </div>
                <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Crear</button></div>
            </form>
        </div>
    </section>

    <form method="GET" action="{{ route('comprobantes.index') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-3">
            <label class="form-label" for="filter-state">Estado</label>
            <select class="form-select" id="filter-state" name="estado">
                <option value="">Todos</option>
                @foreach (['pendiente', 'parcial', 'pagado'] as $estado)
                    <option value="{{ $estado }}" @selected(($filters['estado'] ?? '') === $estado)>{{ ucfirst($estado) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="filter-query">Buscar</label>
            <input class="form-control" id="filter-query" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Concepto, dueño o mascota">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('comprobantes.index') }}">Limpiar</a></div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle bg-white">
            <thead><tr><th>Fecha</th><th>Dueño / mascota</th><th>Concepto</th><th>Total</th><th>Pagado</th><th>Saldo</th><th>Estado</th><th>Abono</th></tr></thead>
            <tbody>
                @forelse ($comprobantes as $comprobante)
                    <tr>
                        <td>{{ $comprobante->created_at->format('Y-m-d') }}</td>
                        <td>{{ $comprobante->dueno->nombre }}<br><small class="text-muted">{{ $comprobante->mascota?->nombre ?? 'Sin mascota' }}</small></td>
                        <td>{{ $comprobante->concepto }}</td>
                        <td>${{ number_format((float) $comprobante->monto_total, 2) }}</td>
                        <td>${{ number_format((float) $comprobante->monto_pagado, 2) }}</td>
                        <td>${{ number_format((float) $comprobante->saldo_pendiente, 2) }}</td>
                        <td>
                            @php($badge = ['pendiente' => 'warning', 'parcial' => 'info', 'pagado' => 'success'][$comprobante->estado])
                            <span class="badge text-bg-{{ $badge }}">{{ ucfirst($comprobante->estado) }}</span>
                        </td>
                        <td>
                            @if ($comprobante->saldo_pendiente > 0)
                                <form method="POST" action="{{ route('comprobantes.abonar', $comprobante) }}" class="d-flex gap-1 mb-1">
                                    @csrf
                                    <label class="visually-hidden" for="payment-{{ $comprobante->id }}">Monto del abono</label>
                                    <input class="form-control form-control-sm" id="payment-{{ $comprobante->id }}" name="monto_abono" type="number" step="0.01" min="0.01" max="{{ $comprobante->saldo_pendiente }}" placeholder="Monto" required>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Abonar</button>
                                </form>
                                <form method="POST" action="{{ route('comprobantes.abonar', $comprobante) }}">
                                    @csrf
                                    <input type="hidden" name="liquidar" value="1">
                                    <button class="btn btn-sm btn-outline-success" type="submit">Liquidar saldo</button>
                                </form>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">No hay comprobantes para los filtros seleccionados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection