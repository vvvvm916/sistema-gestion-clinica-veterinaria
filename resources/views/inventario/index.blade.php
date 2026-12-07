@extends('layouts.app')

@section('title', 'Inventario | SGCV')

@section('content')
    <h1 class="h3 mb-4">Inventario</h1>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">Productos</div><div class="fs-3">{{ $totalProductos }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100 border-warning"><div class="card-body"><div class="text-muted">Bajo stock o agotado</div><div class="fs-3 text-warning-emphasis">{{ $bajoStock }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100 border-danger"><div class="card-body"><div class="text-muted">Vencidos</div><div class="fs-3 text-danger">{{ $vencidos }}</div></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card h-100 border-info"><div class="card-body"><div class="text-muted">Vencen en 30 días</div><div class="fs-3 text-info-emphasis">{{ $porVencer }}</div></div></div></div>
    </div>

    @if ($puedeEditar)
        <section class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5">Registrar producto</h2>
                <form method="POST" action="{{ route('inventario.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-3"><label class="form-label" for="new-product-name">Nombre</label><input class="form-control" id="new-product-name" name="nombre" required></div>
                    <div class="col-md-2">
                        <label class="form-label" for="new-product-category">Categoría</label>
                        <select class="form-select" id="new-product-category" name="categoria" required>
                            <option value="">Selecciona</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria }}">{{ ucfirst($categoria) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><label class="form-label" for="new-product-stock">Stock inicial</label><input class="form-control" id="new-product-stock" name="cantidad_stock" type="number" min="0" value="0" required></div>
                    <div class="col-md-2"><label class="form-label" for="new-product-min">Stock mínimo</label><input class="form-control" id="new-product-min" name="stock_minimo" type="number" min="0" value="0" required></div>
                    <div class="col-md-2"><label class="form-label" for="new-product-expiry">Vencimiento</label><input class="form-control" id="new-product-expiry" name="fecha_vencimiento" type="date" min="{{ today()->toDateString() }}"></div>
                    <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Crear</button></div>
                </form>
            </div>
        </section>
    @endif

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle bg-white">
            <thead><tr><th>Producto</th><th>Categoría</th><th>Stock</th><th>Mínimo</th><th>Vencimiento</th>@if ($puedeEditar)<th>Acciones</th>@endif</tr></thead>
            <tbody>
                @forelse ($productos as $producto)
                    <tr>
                        <td>{{ $producto->nombre }}</td>
                        <td>{{ $producto->categoria ?? '—' }}</td>
                        <td>
                            {{ $producto->cantidad_stock }}
                            @if ($producto->cantidad_stock <= $producto->stock_minimo)
                                <span class="badge text-bg-warning">{{ $producto->cantidad_stock === 0 ? 'Agotado' : 'Bajo stock' }}</span>
                            @endif
                        </td>
                        <td>{{ $producto->stock_minimo }}</td>
                        <td>
                            @if ($producto->fecha_vencimiento)
                                {{ $producto->fecha_vencimiento->format('Y-m-d') }}
                                @if ($producto->fecha_vencimiento->lt($hoy))
                                    <span class="badge text-bg-danger">Vencido</span>
                                @elseif ($producto->fecha_vencimiento->lte($limite))
                                    <span class="badge text-bg-warning">Próximo a vencer</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        @if ($puedeEditar)
                            <td>
                                <details class="mb-2">
                                    <summary class="btn btn-sm btn-outline-primary">Editar</summary>
                                    <form method="POST" action="{{ route('inventario.update', $producto) }}" class="border rounded p-2 mt-2">
                                        @csrf
                                        @method('PUT')
                                        <label class="form-label" for="name-{{ $producto->id }}">Nombre</label>
                                        <input class="form-control form-control-sm mb-2" id="name-{{ $producto->id }}" name="nombre" value="{{ $producto->nombre }}" required>
                                        <label class="form-label" for="category-{{ $producto->id }}">Categoría</label>
                                        <label class="form-label" for="category-{{ $producto->id }}">Categoría</label>
                                        <select class="form-select form-select-sm mb-2" id="category-{{ $producto->id }}" name="categoria" required>
                                            @foreach ($categorias as $categoria)
                                                <option value="{{ $categoria }}" @selected($producto->categoria === $categoria)>{{ ucfirst($categoria) }}</option>
                                            @endforeach
                                        </select>
                                        <label class="form-label" for="stock-{{ $producto->id }}">Stock</label>
                                        <input class="form-control form-control-sm mb-2" id="stock-{{ $producto->id }}" name="cantidad_stock" type="number" min="0" value="{{ $producto->cantidad_stock }}" required>
                                        <label class="form-label" for="minimum-{{ $producto->id }}">Stock mínimo</label>
                                        <input class="form-control form-control-sm mb-2" id="minimum-{{ $producto->id }}" name="stock_minimo" type="number" min="0" value="{{ $producto->stock_minimo }}" required>
                                        <label class="form-label" for="expiry-{{ $producto->id }}">Vencimiento</label>
                                        <input class="form-control form-control-sm mb-2" id="expiry-{{ $producto->id }}" name="fecha_vencimiento" type="date" min="{{ today()->toDateString() }}" value="{{ $producto->fecha_vencimiento?->format('Y-m-d') }}">
                                        <button class="btn btn-primary btn-sm" type="submit">Guardar</button>
                                    </form>
                                </details>
                                <details>
                                    <summary class="btn btn-sm btn-outline-secondary">Ajustar stock</summary>
                                    <form method="POST" action="{{ route('inventario.stock', $producto) }}" class="border rounded p-2 mt-2">
                                        @csrf
                                        @method('PATCH')
                                        <label class="form-label" for="operation-{{ $producto->id }}">Operación</label>
                                        <select class="form-select form-select-sm mb-2" id="operation-{{ $producto->id }}" name="operacion">
                                            <option value="ingreso">Ingreso</option>
                                            <option value="salida">Salida / consumo</option>
                                        </select>
                                        <label class="form-label" for="quantity-{{ $producto->id }}">Cantidad</label>
                                        <input class="form-control form-control-sm mb-2" id="quantity-{{ $producto->id }}" name="cantidad" type="number" min="1" required>
                                        <button class="btn btn-secondary btn-sm" type="submit">Aplicar</button>
                                    </form>
                                </details>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $puedeEditar ? 6 : 5 }}" class="text-center text-muted">No hay productos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection