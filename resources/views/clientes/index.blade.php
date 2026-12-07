@extends('layouts.app')

@section('title', 'Clientes y mascotas | SGCV')

@section('content')
    <h1 class="h3 mb-4">Dueños y mascotas</h1>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" action="{{ route('clientes.index') }}" class="input-group mb-4">
        <label class="visually-hidden" for="search-clients">Buscar dueño o mascota</label>
        <input class="form-control" id="search-clients" name="q" value="{{ $query }}" placeholder="Nombre o documento del dueño, nombre o especie de mascota">
        <button class="btn btn-outline-primary" type="submit">Buscar</button>
        @if ($query)
            <a class="btn btn-outline-secondary" href="{{ route('clientes.index') }}">Limpiar</a>
        @endif
    </form>

    @if (trim((string) $query) === '')
        <section class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5">Registrar dueño</h2>
                <form method="POST" action="{{ route('duenos.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-3"><label class="form-label" for="new-owner-name">Nombre</label><input class="form-control" id="new-owner-name" name="nombre" value="{{ old('nombre') }}" required></div>
                    <div class="col-md-2"><label class="form-label" for="new-owner-documento">Documento</label><input class="form-control" id="new-owner-documento" name="documento" value="{{ old('documento') }}" required></div>
                    <div class="col-md-2"><label class="form-label" for="new-owner-phone">Teléfono</label><input class="form-control" id="new-owner-phone" name="telefono" value="{{ old('telefono') }}" required></div>
                    <div class="col-md-2"><label class="form-label" for="new-owner-email">Correo</label><input class="form-control" id="new-owner-email" name="email" type="email" value="{{ old('email') }}"></div>
                    <div class="col-md-2"><label class="form-label" for="new-owner-address">Dirección</label><input class="form-control" id="new-owner-address" name="direccion" value="{{ old('direccion') }}"></div>
                    <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Crear</button></div>
                </form>
            </div>
        </section>
    @endif

    @forelse ($duenos as $dueno)
        <section class="card shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h5">{{ $dueno->nombre }} <span class="text-muted fw-normal">· {{ $dueno->documento }}</span></h2>
                <form method="POST" action="{{ route('duenos.update', $dueno) }}" class="row g-2 mb-3 owner-edit-form">
                    @csrf
                    @method('PUT')
                    <fieldset disabled class="row g-2 col-12 owner-fields">
                        <div class="col-md-3"><label class="form-label" for="owner-name-{{ $dueno->id }}">Nombre</label><input class="form-control" id="owner-name-{{ $dueno->id }}" name="nombre" value="{{ $dueno->nombre }}" required></div>
                        <div class="col-md-2"><label class="form-label" for="owner-document-{{ $dueno->id }}">Documento</label><input class="form-control" id="owner-document-{{ $dueno->id }}" name="documento" value="{{ $dueno->documento }}" required></div>
                        <div class="col-md-2"><label class="form-label" for="owner-phone-{{ $dueno->id }}">Teléfono</label><input class="form-control" id="owner-phone-{{ $dueno->id }}" name="telefono" value="{{ $dueno->telefono }}" required></div>
                        <div class="col-md-2"><label class="form-label" for="owner-email-{{ $dueno->id }}">Correo</label><input class="form-control" id="owner-email-{{ $dueno->id }}" name="email" type="email" value="{{ $dueno->email }}"></div>
                        <div class="col-md-2"><label class="form-label" for="owner-address-{{ $dueno->id }}">Dirección</label><input class="form-control" id="owner-address-{{ $dueno->id }}" name="direccion" value="{{ $dueno->direccion }}"></div>
                    </fieldset>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button class="btn btn-outline-primary btn-sm owner-edit-toggle" type="button">Modificar</button>
                        <button class="btn btn-primary btn-sm owner-save d-none" type="submit">Guardar</button>
                    </div>
                </form>
                @if (auth()->user()->role === 'administrador')
                    <form method="POST" action="{{ route('duenos.destroy', $dueno) }}" class="mb-3" onsubmit="return confirm('¿Eliminar este dueño y todos sus registros asociados?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar dueño y registros</button>
                    </form>
                @endif

                <h3 class="h6">Mascotas</h3>
                @forelse ($dueno->mascotas as $mascota)
                    <form method="POST" action="{{ route('mascotas.update', $mascota) }}" class="row g-2 border-top py-2">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="dueno_id" value="{{ $dueno->id }}">
                        <div class="col-md-2"><label class="form-label" for="pet-name-{{ $mascota->id }}">Nombre</label><input class="form-control" id="pet-name-{{ $mascota->id }}" name="nombre" value="{{ $mascota->nombre }}" required></div>
                        <div class="col-md-2"><label class="form-label" for="pet-species-{{ $mascota->id }}">Especie</label><input class="form-control" id="pet-species-{{ $mascota->id }}" name="especie" value="{{ $mascota->especie }}" required></div>
                        <div class="col-md-2"><label class="form-label" for="pet-breed-{{ $mascota->id }}">Raza</label><input class="form-control" id="pet-breed-{{ $mascota->id }}" name="raza" value="{{ $mascota->raza }}"></div>
                        <div class="col-md-1"><label class="form-label" for="pet-sex-{{ $mascota->id }}">Sexo</label><select class="form-select" id="pet-sex-{{ $mascota->id }}" name="sexo"><option value="">Sin especificar</option><option value="Macho" @selected($mascota->sexo === 'Macho')>Macho</option><option value="Hembra" @selected($mascota->sexo === 'Hembra')>Hembra</option></select></div>
                        <div class="col-md-2"><label class="form-label" for="pet-birth-{{ $mascota->id }}">Nacimiento</label><input class="form-control" id="pet-birth-{{ $mascota->id }}" name="fecha_nacimiento" type="date" max="{{ today()->toDateString() }}" value="{{ $mascota->fecha_nacimiento?->format('Y-m-d') }}"></div>
                        <div class="col-md-1"><label class="form-label" for="pet-weight-{{ $mascota->id }}">Peso</label><input class="form-control" id="pet-weight-{{ $mascota->id }}" name="peso" type="number" step="0.01" min="0" value="{{ $mascota->peso }}"></div>
                        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary btn-sm" type="submit">Guardar mascota</button></div>
                    </form>
                    @if (auth()->user()->role === 'administrador')
                        <form method="POST" action="{{ route('mascotas.destroy', $mascota) }}" class="mt-1 mb-2" onsubmit="return confirm('¿Eliminar esta mascota y su historia clínica?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar mascota</button>
                        </form>
                    @endif
                @empty
                    <p class="text-muted">Este dueño aún no tiene mascotas.</p>
                @endforelse

                <form method="POST" action="{{ route('mascotas.store') }}" class="row g-2 border-top pt-3 mt-2">
                    @csrf
                    <input type="hidden" name="dueno_id" value="{{ $dueno->id }}">
                    <div class="col-md-2"><label class="form-label" for="new-pet-name-{{ $dueno->id }}">Nueva mascota</label><input class="form-control" id="new-pet-name-{{ $dueno->id }}" name="nombre" placeholder="Nombre" required></div>
                    <div class="col-md-2"><label class="form-label" for="new-pet-species-{{ $dueno->id }}">Especie</label><input class="form-control" id="new-pet-species-{{ $dueno->id }}" name="especie" placeholder="Especie" required></div>
                    <div class="col-md-2"><label class="form-label" for="new-pet-breed-{{ $dueno->id }}">Raza</label><input class="form-control" id="new-pet-breed-{{ $dueno->id }}" name="raza"></div>
                    <div class="col-md-2"><label class="form-label" for="new-pet-sex-{{ $dueno->id }}">Sexo</label><select class="form-select" id="new-pet-sex-{{ $dueno->id }}" name="sexo"><option value="">Sin especificar</option><option value="Macho" @selected(old('sexo') === 'Macho')>Macho</option><option value="Hembra" @selected(old('sexo') === 'Hembra')>Hembra</option></select></div>
                    <div class="col-md-2"><label class="form-label" for="new-pet-birth-{{ $dueno->id }}">Nacimiento</label><input class="form-control" id="new-pet-birth-{{ $dueno->id }}" name="fecha_nacimiento" type="date" max="{{ today()->toDateString() }}"></div>
                    <div class="col-md-1"><label class="form-label" for="new-pet-weight-{{ $dueno->id }}">Peso</label><input class="form-control" id="new-pet-weight-{{ $dueno->id }}" name="peso" type="number" step="0.01" min="0"></div>
                    <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary btn-sm w-100" type="submit">Agregar</button></div>
                </form>
            </div>
        </section>
    @empty
        <p class="text-center text-muted">No se encontraron dueños o mascotas.</p>
    @endforelse
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.owner-edit-toggle').forEach((button) => {
            button.addEventListener('click', () => {
                const form = button.closest('.owner-edit-form');
                form.querySelector('fieldset').disabled = false;
                button.classList.add('d-none');
                form.querySelector('.owner-save').classList.remove('d-none');
            });
        });
    </script>
@endpush