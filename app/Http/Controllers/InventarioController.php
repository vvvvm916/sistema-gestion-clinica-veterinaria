<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventarioController extends Controller
{
    public function index(): View
    {
        $productos = Producto::query()->orderBy('nombre')->get();
        $hoy = today();
        $limite = $hoy->copy()->addDays(30);

        return view('inventario.index', [
            'productos' => $productos,
            'puedeEditar' => in_array(auth()->user()->role, ['administrador', 'veterinario'], true),
            'categorias' => ['medicamento', 'insumo'],
            'totalProductos' => $productos->count(),
            'bajoStock' => $productos->filter(fn (Producto $producto) => $producto->cantidad_stock <= $producto->stock_minimo)->count(),
            'vencidos' => $productos->filter(fn (Producto $producto) => $producto->fecha_vencimiento?->lt($hoy))->count(),
            'porVencer' => $productos->filter(
                fn (Producto $producto) => $producto->fecha_vencimiento
                    && $producto->fecha_vencimiento->betweenIncluded($hoy, $limite),
            )->count(),
            'hoy' => $hoy,
            'limite' => $limite,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Producto::create($request->validate($this->rules()));

        return to_route('inventario.index')->with('success', 'Producto creado correctamente.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $producto->update($request->validate($this->rules()));

        return to_route('inventario.index')->with('success', 'Producto actualizado correctamente.');
    }

    public function adjustStock(Request $request, Producto $producto): RedirectResponse
    {
        $data = $request->validate([
            'operacion' => ['required', Rule::in(['ingreso', 'salida'])],
            'cantidad' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($producto, $data): void {
            $producto = Producto::query()->lockForUpdate()->findOrFail($producto->id);
            $cantidad = $data['operacion'] === 'ingreso'
                ? $producto->cantidad_stock + $data['cantidad']
                : $producto->cantidad_stock - $data['cantidad'];

            if ($cantidad < 0) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La salida no puede superar el stock disponible.',
                ]);
            }

            $producto->update(['cantidad_stock' => $cantidad]);
        });

        return to_route('inventario.index')->with('success', 'Stock actualizado correctamente.');
    }

    private function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'categoria' => ['required', Rule::in(['medicamento', 'insumo'])],
            'cantidad_stock' => ['required', 'integer', 'min:0'],
            'stock_minimo' => ['required', 'integer', 'min:0'],
            'fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}
