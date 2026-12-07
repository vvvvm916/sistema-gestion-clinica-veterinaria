@extends('layouts.app')

@section('title', 'Agenda de citas | SGCV')

@section('content')
    <h1 class="h3 mb-4">Agenda de citas</h1>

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
            <h2 class="h5">Agendar cita</h2>
            @if ($mascotas->isEmpty() || $veterinariosActivos->isEmpty())
                <p class="text-muted mb-0">Registra una mascota y un veterinario activo antes de agendar.</p>
            @else
                <form method="POST" action="{{ route('citas.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label" for="new-pet">Mascota</label>
                        <select class="form-select" id="new-pet" name="mascota_id" required>
                            @foreach ($mascotas as $mascota)
                                <option value="{{ $mascota->id }}" @selected(old('mascota_id') == $mascota->id)>
                                    {{ $mascota->nombre }} · {{ $mascota->dueno->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="new-vet">Veterinario</label>
                        <select class="form-select" id="new-vet" name="veterinario_id" required>
                            @foreach ($veterinariosActivos as $veterinario)
                                <option value="{{ $veterinario->id }}" @selected(old('veterinario_id') == $veterinario->id)>{{ $veterinario->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="new-date">Fecha</label>
                        <input class="form-control" id="new-date" name="fecha" type="date" value="{{ old('fecha', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="new-start">Inicio</label>
                        <input class="form-control" id="new-start" name="hora_inicio" type="time" value="{{ old('hora_inicio') }}" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="new-end">Fin</label>
                        <input class="form-control" id="new-end" name="hora_fin" type="time" value="{{ old('hora_fin') }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="new-reason">Motivo</label>
                        <input class="form-control" id="new-reason" name="motivo" value="{{ old('motivo') }}" required>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Agendar</button></div>
                </form>
            @endif
        </div>
    </section>

    <form method="GET" action="{{ route('citas.index') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-4">
            <label class="form-label" for="filter-vet">Veterinario</label>
            <select class="form-select" id="filter-vet" name="veterinario_id">
                <option value="">Todos</option>
                @foreach ($veterinarios as $veterinario)
                    <option value="{{ $veterinario->id }}" @selected(($filters['veterinario_id'] ?? '') == $veterinario->id)>{{ $veterinario->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="filter-date">Fecha</label>
            <input class="form-control" id="filter-date" name="fecha" type="date" value="{{ $filters['fecha'] ?? '' }}">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('citas.index') }}">Limpiar</a></div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle bg-white">
            <thead><tr><th>Fecha</th><th>Horario</th><th>Mascota / dueño</th><th>Veterinario</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
                @forelse ($citas as $cita)
                    <tr>
                        <td>{{ $cita->fecha->format('Y-m-d') }}</td>
                        <td>{{ substr($cita->hora_inicio, 0, 5) }}–{{ substr($cita->hora_fin, 0, 5) }}</td>
                        <td>{{ $cita->mascota->nombre }}<br><small class="text-muted">{{ $cita->mascota->dueno->nombre }}</small></td>
                        <td>{{ $cita->veterinario->name }}</td>
                        <td>{{ $cita->motivo }}</td>
                        <td>
                            @php($badge = ['programada' => 'primary', 'atendida' => 'success', 'cancelada' => 'secondary'][$cita->estado])
                            <span class="badge text-bg-{{ $badge }}">{{ ucfirst($cita->estado) }}</span>
                        </td>
                        <td>
                            <details class="mb-2">
                                <summary class="btn btn-sm btn-outline-primary">Reprogramar</summary>
                                <form method="POST" action="{{ route('citas.update', $cita) }}" class="border rounded p-2 mt-2">
                                    @csrf
                                    @method('PUT')
                                    <label class="form-label" for="pet-{{ $cita->id }}">Mascota</label>
                                    <select class="form-select form-select-sm mb-2" id="pet-{{ $cita->id }}" name="mascota_id" required>
                                        @foreach ($mascotas as $mascota)
                                            <option value="{{ $mascota->id }}" @selected($cita->mascota_id === $mascota->id)>{{ $mascota->nombre }} · {{ $mascota->dueno->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label" for="vet-{{ $cita->id }}">Veterinario</label>
                                    <select class="form-select form-select-sm mb-2" id="vet-{{ $cita->id }}" name="veterinario_id" required>
                                        @foreach ($veterinariosActivos as $veterinario)
                                            <option value="{{ $veterinario->id }}" @selected($cita->veterinario_id === $veterinario->id)>{{ $veterinario->name }}</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label" for="date-{{ $cita->id }}">Fecha</label>
                                    <input class="form-control form-control-sm mb-2" id="date-{{ $cita->id }}" name="fecha" type="date" value="{{ $cita->fecha->format('Y-m-d') }}" required>
                                    <label class="form-label" for="start-{{ $cita->id }}">Inicio</label>
                                    <input class="form-control form-control-sm mb-2" id="start-{{ $cita->id }}" name="hora_inicio" type="time" value="{{ substr($cita->hora_inicio, 0, 5) }}" required>
                                    <label class="form-label" for="end-{{ $cita->id }}">Fin</label>
                                    <input class="form-control form-control-sm mb-2" id="end-{{ $cita->id }}" name="hora_fin" type="time" value="{{ substr($cita->hora_fin, 0, 5) }}" required>
                                    <label class="form-label" for="reason-{{ $cita->id }}">Motivo</label>
                                    <input class="form-control form-control-sm mb-2" id="reason-{{ $cita->id }}" name="motivo" value="{{ $cita->motivo }}" required>
                                    <button class="btn btn-primary btn-sm" type="submit">Guardar horario</button>
                                </form>
                            </details>
                            @if ($cita->estado !== 'atendida')
                                <form method="POST" action="{{ route('citas.estado', $cita) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="estado" value="atendida">
                                    <button class="btn btn-sm btn-outline-success" type="submit">Atendida</button>
                                </form>
                            @endif
                            @if ($cita->estado !== 'cancelada')
                                <form method="POST" action="{{ route('citas.estado', $cita) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="estado" value="cancelada">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Cancelar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">No hay citas para los filtros seleccionados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection