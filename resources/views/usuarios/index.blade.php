@extends('layouts.app')

@section('title', 'Usuarios | SGCV')

@section('content')
    <h1 class="h3 mb-4">Usuarios</h1>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Crear usuario</h2>
            <form method="POST" action="{{ route('usuarios.store') }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="new-name">Nombre</label>
                    <input class="form-control" id="new-name" name="name" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="new-email">Correo</label>
                    <input class="form-control" id="new-email" name="email" type="email" value="{{ old('email') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="new-password">Contraseña</label>
                    <input class="form-control" id="new-password" name="password" type="password" minlength="8" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="new-role">Rol</label>
                    <select class="form-select" id="new-role" name="role" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', 'recepcionista') === $role)>{{ ucfirst($role) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="new-active">Estado</label>
                    <select class="form-select" id="new-active" name="active" required>
                        <option value="1" @selected(old('active', '1') === '1')>Activo</option>
                        <option value="0" @selected(old('active') === '0')>Inactivo</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">Crear</button>
                </div>
            </form>
        </div>
    </section>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle bg-white">
            <thead>
                <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                @forelse ($usuarios as $usuario)
                    <tr>
                        <td>{{ $usuario->name }}</td>
                        <td>{{ $usuario->email }}</td>
                        <td>{{ ucfirst($usuario->role) }}</td>
                        <td><span class="badge {{ $usuario->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $usuario->active ? 'Activo' : 'Inactivo' }}</span></td>
                        <td class="d-flex flex-wrap gap-2">
                            <details>
                                <summary class="btn btn-sm btn-outline-primary">Editar</summary>
                                <form method="POST" action="{{ route('usuarios.update', $usuario) }}" class="border rounded p-3 mt-2">
                                    @csrf
                                    @method('PUT')
                                    <label class="form-label" for="name-{{ $usuario->id }}">Nombre</label>
                                    <input class="form-control mb-2" id="name-{{ $usuario->id }}" name="name" value="{{ $usuario->name }}" required>
                                    <label class="form-label" for="email-{{ $usuario->id }}">Correo</label>
                                    <input class="form-control mb-2" id="email-{{ $usuario->id }}" name="email" type="email" value="{{ $usuario->email }}" required>
                                    <label class="form-label" for="role-{{ $usuario->id }}">Rol</label>
                                    <select class="form-select mb-2" id="role-{{ $usuario->id }}" name="role" required>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role }}" @selected($usuario->role === $role)>{{ ucfirst($role) }}</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label" for="active-{{ $usuario->id }}">Estado</label>
                                    <select class="form-select mb-3" id="active-{{ $usuario->id }}" name="active" required>
                                        <option value="1" @selected($usuario->active)>Activo</option>
                                        <option value="0" @selected(! $usuario->active)>Inactivo</option>
                                    </select>
                                    <button class="btn btn-primary btn-sm" type="submit">Guardar cambios</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('usuarios.estado', $usuario) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $usuario->active ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">
                                    {{ $usuario->active ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">No hay usuarios registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection