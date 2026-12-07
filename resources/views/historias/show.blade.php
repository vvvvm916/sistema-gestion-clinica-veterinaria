@extends('layouts.app')

@section('title', 'Historias clínicas | SGCV')

@section('content')
    <h1 class="h3 mb-4">Historias clínicas</h1>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" action="{{ route('historias.index') }}" class="card card-body shadow-sm mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="pet-search">Buscar mascota o dueño</label>
                <input class="form-control" id="pet-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nombre, especie, dueño o documento">
            </div>
            <div class="col-md-5">
                <label class="form-label" for="pet-select">Mascota</label>
                <select class="form-select" id="pet-select" name="mascota_id">
                    <option value="">Selecciona una mascota</option>
                    @if ($mascota && ! $mascotas->contains('id', $mascota->id))
                        <option value="{{ $mascota->id }}" selected>{{ $mascota->nombre }} · {{ $mascota->dueno->nombre }}</option>
                    @endif
                    @foreach ($mascotas as $opcion)
                        <option value="{{ $opcion->id }}" @selected(($filters['mascota_id'] ?? '') == $opcion->id)>
                            {{ $opcion->nombre }} · {{ $opcion->dueno->nombre }} ({{ $opcion->especie }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Consultar</button>
                <a class="btn btn-outline-secondary" href="{{ route('historias.index') }}">Limpiar</a>
            </div>
        </div>
    </form>

    @if ($mascota)
        <section class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5">{{ $mascota->nombre }} <span class="text-muted fw-normal">· {{ $mascota->especie }} · {{ $mascota->dueno->nombre }}</span></h2>
                @if ($citaSeleccionada)
                    <div class="alert alert-primary mt-3 mb-0">
                        Consulta del {{ $citaSeleccionada->fecha->format('Y-m-d') }} a las {{ substr($citaSeleccionada->hora_inicio, 0, 5) }} · {{ $citaSeleccionada->motivo }}
                    </div>
                @endif
                @if ($esVeterinario)
                    <h3 class="h6 mt-4" id="registrar-atencion">{{ $citaSeleccionada ? 'Registrar consulta' : 'Registrar atención o evolución' }}</h3>
                    <form method="POST" action="{{ route('historias.store') }}" class="row g-3">
                        @csrf
                        <input type="hidden" name="mascota_id" value="{{ $mascota->id }}">
                        @if ($citaSeleccionada)
                            <input type="hidden" name="cita_id" value="{{ $citaSeleccionada->id }}">
                            <input type="hidden" name="tipo_atencion" value="consulta">
                        @else
                            <div class="col-md-3">
                                <label class="form-label" for="history-type">Tipo de atención</label>
                                <select class="form-select" id="history-type" name="tipo_atencion" required>
                                    <option value="consulta" @selected(old('tipo_atencion') === 'consulta')>Consulta</option>
                                    <option value="hospitalizacion" @selected(old('tipo_atencion', 'hospitalizacion') === 'hospitalizacion')>Reporte de hospitalización / evolución</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="history-appointment">Cita asociada (opcional)</label>
                                <select class="form-select" id="history-appointment" name="cita_id">
                                    <option value="">Sin cita</option>
                                    @foreach ($citas as $cita)
                                        <option value="{{ $cita->id }}" @selected(old('cita_id') == $cita->id)>
                                            {{ $cita->fecha->format('Y-m-d') }} · {{ substr($cita->hora_inicio, 0, 5) }} · {{ $cita->motivo }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-3">
                            <label class="form-label" for="history-date">Fecha</label>
                            <input class="form-control" id="history-date" name="fecha" type="date" value="{{ old('fecha', today()->toDateString()) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="history-reason">Motivo de consulta</label>
                            <input class="form-control" id="history-reason" name="motivo_consulta" value="{{ old('motivo_consulta') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="history-diagnosis">Diagnóstico</label>
                            <textarea class="form-control" id="history-diagnosis" name="diagnostico" rows="2" required>{{ old('diagnostico') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="history-treatment">Tratamiento</label>
                            <textarea class="form-control" id="history-treatment" name="tratamiento" rows="2" required>{{ old('tratamiento') }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="vaccine-name">Vacuna (opcional)</label>
                            <input class="form-control" id="vaccine-name" name="vacuna_nombre" value="{{ old('vacuna_nombre') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="vaccine-date">Aplicada en</label>
                            <input class="form-control" id="vaccine-date" name="vacuna_aplicada_en" type="date" value="{{ old('vacuna_aplicada_en') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="vaccine-boost">Refuerzo en</label>
                            <input class="form-control" id="vaccine-boost" name="vacuna_refuerzo_en" type="date" value="{{ old('vacuna_refuerzo_en') }}">
                        </div>
                        <div class="col-12" id="used-products-new">
                            <h4 class="h6">Medicamentos e insumos utilizados</h4>
                            @foreach (range(0, 2) as $index)
                                <div class="row g-2 mb-2" data-product-row>
                                    <div class="col-md-8">
                                        <label class="visually-hidden" for="used-product-{{ $index }}">Producto</label>
                                        <select class="form-select" id="used-product-{{ $index }}" name="productos[{{ $index }}][producto_id]">
                                            <option value="">Sin producto</option>
                                            @foreach ($productos as $producto)
                                                <option value="{{ $producto->id }}" @selected(old("productos.{$index}.producto_id") == $producto->id)>
                                                    {{ $producto->nombre }} · {{ ucfirst($producto->categoria) }} · stock {{ $producto->cantidad_stock }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="visually-hidden" for="used-quantity-{{ $index }}">Cantidad utilizada</label>
                                        <input class="form-control" id="used-quantity-{{ $index }}" name="productos[{{ $index }}][cantidad]" type="number" min="1" placeholder="Cantidad" value="{{ old("productos.{$index}.cantidad") }}">
                                    </div>
                                </div>
                            @endforeach
                            <template id="used-product-template-new">
                                <div class="row g-2 mb-2" data-product-row>
                                    <div class="col-md-8">
                                        <label class="visually-hidden" for="used-product-__INDEX__">Producto</label>
                                        <select class="form-select" id="used-product-__INDEX__" name="productos[__INDEX__][producto_id]">
                                            <option value="">Sin producto</option>
                                            @foreach ($productos as $producto)
                                                <option value="{{ $producto->id }}">{{ $producto->nombre }} · {{ ucfirst($producto->categoria) }} · stock {{ $producto->cantidad_stock }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="visually-hidden" for="used-quantity-__INDEX__">Cantidad utilizada</label>
                                        <input class="form-control" id="used-quantity-__INDEX__" name="productos[__INDEX__][cantidad]" type="number" min="1" placeholder="Cantidad">
                                    </div>
                                </div>
                            </template>
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-add-used-product data-target="used-products-new" data-template="used-product-template-new">Añadir producto</button>
                        </div>
                        <div class="col-12"><button class="btn btn-primary" type="submit">Guardar atención</button></div>
                    </form>
                @elseif (! $esAdministrador)
                    <p class="mb-0 text-muted">Consulta de solo lectura.</p>
                @endif
            </div>
        </section>

        <h2 class="h5 mb-3">Historial cronológico</h2>
        @forelse ($historias as $historia)
            <article class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <h3 class="h6 mb-0">{{ $historia->fecha->format('Y-m-d') }} · {{ $historia->motivo_consulta }}</h3>
                        <span class="text-muted">Atendió: {{ $historia->veterinario->name }}</span>
                    </div>
                    <span class="badge text-bg-{{ $historia->tipo_atencion === 'hospitalizacion' ? 'warning' : 'primary' }}">{{ $historia->tipo_atencion === 'hospitalizacion' ? 'Hospitalización / evolución' : 'Consulta' }}</span>
                    <dl class="row mt-3 mb-0">
                        <dt class="col-sm-2">Diagnóstico</dt><dd class="col-sm-10">{{ $historia->diagnostico }}</dd>
                        <dt class="col-sm-2">Tratamiento</dt><dd class="col-sm-10">{{ $historia->tratamiento }}</dd>
                        @if ($historia->vacuna_nombre)
                            <dt class="col-sm-2">Vacuna</dt>
                            <dd class="col-sm-10">
                                {{ $historia->vacuna_nombre }}
                                @if ($historia->vacuna_aplicada_en) · aplicada {{ $historia->vacuna_aplicada_en->format('Y-m-d') }} @endif
                                @if ($historia->vacuna_refuerzo_en) · refuerzo {{ $historia->vacuna_refuerzo_en->format('Y-m-d') }} @endif
                            </dd>
                        @endif
                        @if ($historia->cita)
                            <dt class="col-sm-2">Cita</dt><dd class="col-sm-10">{{ $historia->cita->fecha->format('Y-m-d') }} · {{ $historia->cita->motivo }}</dd>
                        @endif
                        @if ($historia->productos->isNotEmpty())
                            <dt class="col-sm-2">Utilizados</dt>
                            <dd class="col-sm-10">
                                @foreach ($historia->productos as $producto)
                                    {{ $producto->nombre }} ({{ $producto->pivot->cantidad }})@if (! $loop->last), @endif
                                @endforeach
                            </dd>
                        @endif
                    </dl>

                    @if ($puedeEditar || $esAdministrador)
                        <details class="mt-3">
                            <summary class="btn btn-sm btn-outline-primary">Editar atención</summary>
                            <form method="POST" action="{{ route('historias.update', $historia) }}" class="row g-2 border rounded p-3 mt-2">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="mascota_id" value="{{ $mascota->id }}">
                                <div class="col-md-3">
                                    <label class="form-label" for="edit-type-{{ $historia->id }}">Tipo de atención</label>
                                    <select class="form-select" id="edit-type-{{ $historia->id }}" name="tipo_atencion" required>
                                        <option value="consulta" @selected($historia->tipo_atencion === 'consulta')>Consulta</option>
                                        <option value="hospitalizacion" @selected($historia->tipo_atencion === 'hospitalizacion')>Reporte de hospitalización / evolución</option>
                                    </select>
                                </div>
                                <div class="col-md-3"><label class="form-label" for="edit-date-{{ $historia->id }}">Fecha</label><input class="form-control" id="edit-date-{{ $historia->id }}" name="fecha" type="date" value="{{ $historia->fecha->format('Y-m-d') }}" required></div>
                                <div class="col-md-4">
                                    <label class="form-label" for="edit-cita-{{ $historia->id }}">Cita</label>
                                    <select class="form-select" id="edit-cita-{{ $historia->id }}" name="cita_id">
                                        <option value="">Sin cita</option>
                                        @foreach ($citas as $cita)
                                            <option value="{{ $cita->id }}" @selected($historia->cita_id === $cita->id)>{{ $cita->fecha->format('Y-m-d') }} · {{ $cita->motivo }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5"><label class="form-label" for="edit-reason-{{ $historia->id }}">Motivo</label><input class="form-control" id="edit-reason-{{ $historia->id }}" name="motivo_consulta" value="{{ $historia->motivo_consulta }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="edit-diagnosis-{{ $historia->id }}">Diagnóstico</label><textarea class="form-control" id="edit-diagnosis-{{ $historia->id }}" name="diagnostico" required>{{ $historia->diagnostico }}</textarea></div>
                                <div class="col-md-6"><label class="form-label" for="edit-treatment-{{ $historia->id }}">Tratamiento</label><textarea class="form-control" id="edit-treatment-{{ $historia->id }}" name="tratamiento" required>{{ $historia->tratamiento }}</textarea></div>
                                <div class="col-md-4"><label class="form-label" for="edit-vaccine-{{ $historia->id }}">Vacuna</label><input class="form-control" id="edit-vaccine-{{ $historia->id }}" name="vacuna_nombre" value="{{ $historia->vacuna_nombre }}"></div>
                                <div class="col-md-3"><label class="form-label" for="edit-vaccine-date-{{ $historia->id }}">Aplicada en</label><input class="form-control" id="edit-vaccine-date-{{ $historia->id }}" name="vacuna_aplicada_en" type="date" value="{{ $historia->vacuna_aplicada_en?->format('Y-m-d') }}"></div>
                                <div class="col-md-3"><label class="form-label" for="edit-vaccine-boost-{{ $historia->id }}">Refuerzo en</label><input class="form-control" id="edit-vaccine-boost-{{ $historia->id }}" name="vacuna_refuerzo_en" type="date" value="{{ $historia->vacuna_refuerzo_en?->format('Y-m-d') }}"></div>
                                <div class="col-12" id="used-products-{{ $historia->id }}">
                                    <h4 class="h6">Medicamentos e insumos utilizados</h4>
                                    @foreach (range(0, max(2, $historia->productos->count() - 1)) as $index)
                                        @php($productoActual = $historia->productos->get($index))
                                        <div class="row g-2 mb-2" data-product-row>
                                            <div class="col-md-8">
                                                <label class="visually-hidden" for="edit-used-product-{{ $historia->id }}-{{ $index }}">Producto</label>
                                                <select class="form-select" id="edit-used-product-{{ $historia->id }}-{{ $index }}" name="productos[{{ $index }}][producto_id]">
                                                    <option value="">Sin producto</option>
                                                    @foreach ($productos as $producto)
                                                        <option value="{{ $producto->id }}" @selected($productoActual?->id === $producto->id)>
                                                            {{ $producto->nombre }} · {{ ucfirst($producto->categoria) }} · stock {{ $producto->cantidad_stock }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="visually-hidden" for="edit-used-quantity-{{ $historia->id }}-{{ $index }}">Cantidad</label>
                                                <input class="form-control" id="edit-used-quantity-{{ $historia->id }}-{{ $index }}" name="productos[{{ $index }}][cantidad]" type="number" min="1" placeholder="Cantidad" value="{{ $productoActual?->pivot->cantidad }}">
                                            </div>
                                        </div>
                                    @endforeach
                                    <template id="used-product-template-{{ $historia->id }}">
                                        <div class="row g-2 mb-2" data-product-row>
                                            <div class="col-md-8">
                                                <label class="visually-hidden" for="edit-used-product-{{ $historia->id }}-__INDEX__">Producto</label>
                                                <select class="form-select" id="edit-used-product-{{ $historia->id }}-__INDEX__" name="productos[__INDEX__][producto_id]">
                                                    <option value="">Sin producto</option>
                                                    @foreach ($productos as $producto)
                                                        <option value="{{ $producto->id }}">{{ $producto->nombre }} · {{ ucfirst($producto->categoria) }} · stock {{ $producto->cantidad_stock }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="visually-hidden" for="edit-used-quantity-{{ $historia->id }}-__INDEX__">Cantidad</label>
                                                <input class="form-control" id="edit-used-quantity-{{ $historia->id }}-__INDEX__" name="productos[__INDEX__][cantidad]" type="number" min="1" placeholder="Cantidad">
                                            </div>
                                        </div>
                                    </template>
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-add-used-product data-target="used-products-{{ $historia->id }}" data-template="used-product-template-{{ $historia->id }}">Añadir producto</button>
                                </div>
                                <div class="col-12 d-flex gap-2">
                                    <button class="btn btn-primary btn-sm" type="submit">Guardar cambios</button>
                                </div>
                            </form>
                        </details>
                        @if ($esAdministrador)
                            <form method="POST" action="{{ route('historias.destroy', $historia) }}" class="mt-2" onsubmit="return confirm('¿Eliminar este registro clínico?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm" type="submit">Eliminar registro</button>
                            </form>
                        @endif
                    @endif
                </div>
            </article>
        @empty
            <p class="text-muted">No hay atenciones registradas para esta mascota.</p>
        @endforelse
    @elseif ($mascotas->isEmpty())
        <p class="text-muted">No se encontraron mascotas.</p>
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-add-used-product]').forEach((button) => {
            button.addEventListener('click', () => {
                const list = document.getElementById(button.dataset.target);
                const template = document.getElementById(button.dataset.template);
                const count = list.querySelectorAll('[data-product-row]').length;
                if (count < 20) {
                    list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(count)));
                }
            });
        });
    </script>
@endpush