@extends('layouts.app')

@section('title', 'Inicio | SGCV')

@section('content')
    <h1 class="h3 mb-2">Bienvenido, {{ $user->name }}</h1>
    <p class="text-muted mb-4">Rol: {{ ucfirst($user->role) }}</p>

    @if ($user->role === 'veterinario')
        <h2 class="h5 mb-3">Itinerario de consultas pendientes</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle bg-white">
                <thead><tr><th>Fecha</th><th>Hora</th><th>Mascota</th><th>Dueño</th><th>Motivo</th><th>Consulta</th></tr></thead>
                <tbody>
                    @forelse ($citas as $cita)
                        <tr class="{{ $cita->fecha->isToday() ? 'table-primary' : ($cita->fecha->isFuture() ? 'table-info' : '') }}">
                            <td>{{ $cita->fecha->format('Y-m-d') }} @if ($cita->fecha->isToday())<span class="badge text-bg-primary">Hoy</span>@elseif ($cita->fecha->isFuture())<span class="badge text-bg-info">Próxima</span>@endif</td>
                            <td>{{ substr($cita->hora_inicio, 0, 5) }}–{{ substr($cita->hora_fin, 0, 5) }}</td>
                            <td>{{ $cita->mascota->nombre }}</td>
                            <td>{{ $cita->mascota->dueno->nombre }}</td>
                            <td>{{ $cita->motivo }}</td>
                            <td><a class="btn btn-sm btn-primary" href="{{ route('historias.index', ['mascota_id' => $cita->mascota_id, 'cita_id' => $cita->id]) }}#registrar-atencion">Gestionar consulta</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No tienes consultas pendientes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif ($user->role === 'administrador')
        <h2 class="h5 mb-3">Resumen del mes actual</h2>
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">Citas programadas</div><div class="fs-3">{{ $citasProgramadas }}</div></div></div></div>
            <div class="col-sm-6 col-lg-3"><div class="card h-100 border-success"><div class="card-body"><div class="text-muted">Citas atendidas</div><div class="fs-3 text-success">{{ $citasAtendidas }}</div></div></div></div>
            <div class="col-sm-6 col-lg-3"><div class="card h-100 border-warning"><div class="card-body"><div class="text-muted">Alertas de bajo stock</div><div class="fs-3 text-warning-emphasis">{{ $alertasStock }}</div></div></div></div>
            <div class="col-sm-6 col-lg-3"><div class="card h-100 border-danger"><div class="card-body"><div class="text-muted">Vencidos o próximos a vencer</div><div class="fs-3 text-danger">{{ $alertasVencimiento }}</div></div></div></div>
            <div class="col-sm-6"><div class="card h-100"><div class="card-body"><div class="text-muted">Cobrado en el mes</div><div class="fs-3">${{ number_format((float) $cobradoMes, 2) }}</div></div></div></div>
            <div class="col-sm-6"><div class="card h-100"><div class="card-body"><div class="text-muted">Saldo pendiente</div><div class="fs-3">${{ number_format((float) $saldoMes, 2) }}</div></div></div></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('usuarios.index') }}">Usuarios</a>
            <a class="btn btn-outline-primary" href="{{ route('clientes.index') }}">Clientes y mascotas</a>
            <a class="btn btn-outline-primary" href="{{ route('citas.index') }}">Citas</a>
            <a class="btn btn-outline-primary" href="{{ route('historias.index') }}">Historias clínicas</a>
            <a class="btn btn-outline-primary" href="{{ route('inventario.index') }}">Inventario</a>
            <a class="btn btn-outline-primary" href="{{ route('comprobantes.index') }}">Comprobantes</a>
            <a class="btn btn-outline-primary" href="{{ route('reportes.index') }}">Reportes</a>
        </div>
    @else
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Accesos rápidos</h2>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary" href="{{ route('clientes.index') }}">Clientes y mascotas</a>
                    <a class="btn btn-outline-primary" href="{{ route('citas.index') }}">Agenda de citas</a>
                    <a class="btn btn-outline-primary" href="{{ route('comprobantes.index') }}">Comprobantes internos</a>
                </div>
            </div>
        </div>
    @endif
@endsection