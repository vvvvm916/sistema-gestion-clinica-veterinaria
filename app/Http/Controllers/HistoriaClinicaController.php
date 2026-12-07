<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\HistoriaClinica;
use App\Models\Mascota;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HistoriaClinicaController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'mascota_id' => ['nullable', 'integer', 'exists:mascotas,id'],
            'cita_id' => ['nullable', 'integer', 'exists:citas,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $mascotas = Mascota::query()
            ->with('dueno')
            ->orderBy('nombre')
            ->get();

        if (($filters['q'] ?? '') !== '') {
            $term = $this->normalizar($filters['q']);
            $mascotas = $mascotas->filter(fn (Mascota $item) => str_contains($this->normalizar($item->nombre), $term)
                || str_contains($this->normalizar($item->especie), $term)
                || str_contains($this->normalizar($item->dueno->nombre), $term)
                || str_contains($this->normalizar($item->dueno->documento), $term))
                ->values();
        }

        $cita = isset($filters['cita_id'])
            ? Cita::query()
                ->whereKey($filters['cita_id'])
                ->where('veterinario_id', $request->user()->id)
                ->where('estado', 'programada')
                ->with('mascota.dueno')
                ->firstOrFail()
            : null;
        $mascotaId = $cita?->mascota_id ?? ($filters['mascota_id'] ?? null);
        $mascota = $mascotaId
            ? Mascota::with('dueno')->findOrFail($mascotaId)
            : null;

        return view('historias.show', [
            'mascotas' => $mascotas,
            'mascota' => $mascota,
            'historias' => $mascota
                ? $mascota->historiasClinicas()->with(['veterinario', 'cita', 'productos'])->orderByDesc('fecha')->orderByDesc('id')->get()
                : collect(),
            'citas' => $mascota
                ? $mascota->citas()->where('estado', '!=', 'cancelada')->orderByDesc('fecha')->get()
                : collect(),
            'citaSeleccionada' => $cita,
            'productos' => Producto::query()->whereIn('categoria', ['medicamento', 'insumo'])->orderBy('nombre')->get(),
            'puedeEditar' => in_array($request->user()->role, ['veterinario', 'administrador'], true),
            'esVeterinario' => $request->user()->role === 'veterinario',
            'esAdministrador' => $request->user()->role === 'administrador',
            'filters' => $filters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'veterinario', 403);
        $data = $request->validate($this->rules());
        $this->validarCita($data, $request->user()->id);

        $historia = DB::transaction(function () use ($data, $request): HistoriaClinica {
            $productos = $this->productosSolicitados($data['productos'] ?? []);
            unset($data['productos']);
            $historia = HistoriaClinica::create($data + ['veterinario_id' => $request->user()->id]);
            $this->reemplazarProductos($historia, $productos);
            $this->marcarCitaAtendida($data['cita_id'] ?? null);

            return $historia;
        });

        return to_route('historias.index', ['mascota_id' => $historia->mascota_id])
            ->with('success', 'Atención clínica registrada.');
    }

    public function update(Request $request, HistoriaClinica $historia): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['veterinario', 'administrador'], true), 403);
        $data = $request->validate($this->rules());
        $this->validarCita($data, $request->user()->role === 'veterinario' ? $request->user()->id : null);

        DB::transaction(function () use ($data, $historia, $request): void {
            $productos = $this->productosSolicitados($data['productos'] ?? []);
            unset($data['productos']);
            if ($request->user()->role === 'administrador') {
                unset($data['veterinario_id']);
            }
            $historia->update($data);
            $this->reemplazarProductos($historia, $productos);
            $this->marcarCitaAtendida($data['cita_id'] ?? null);
        });

        return to_route('historias.index', ['mascota_id' => $data['mascota_id']])
            ->with('success', 'Atención clínica actualizada.');
    }

    public function destroy(HistoriaClinica $historia): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'administrador', 403);
        $historia->delete();

        return to_route('historias.index', ['mascota_id' => $historia->mascota_id])
            ->with('success', 'Registro clínico eliminado.');
    }

    private function rules(): array
    {
        return [
            'mascota_id' => ['required', 'exists:mascotas,id'],
            'cita_id' => ['nullable', 'integer', 'exists:citas,id'],
            'tipo_atencion' => ['required', Rule::in(['consulta', 'hospitalizacion'])],
            'fecha' => ['required', 'date'],
            'motivo_consulta' => ['required', 'string'],
            'diagnostico' => ['required', 'string'],
            'tratamiento' => ['required', 'string'],
            'vacuna_nombre' => ['nullable', 'string', 'max:255'],
            'vacuna_aplicada_en' => ['nullable', 'date'],
            'vacuna_refuerzo_en' => ['nullable', 'date'],
            'productos' => ['nullable', 'array', 'max:20'],
            'productos.*.producto_id' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('productos', 'id')->where(fn ($query) => $query->whereIn('categoria', ['medicamento', 'insumo'])),
            ],
            'productos.*.cantidad' => ['nullable', 'required_with:productos.*.producto_id', 'integer', 'min:1'],
        ];
    }

    private function validarCita(array $data, ?int $veterinarioId): void
    {
        if (empty($data['cita_id'])) {
            return;
        }

        $cita = Cita::query()
            ->whereKey($data['cita_id'])
            ->where('mascota_id', $data['mascota_id'])
            ->when($veterinarioId !== null, fn ($query) => $query->where('veterinario_id', $veterinarioId))
            ->first();

        if (! $cita || $cita->estado === 'cancelada') {
            throw ValidationException::withMessages([
                'cita_id' => 'Selecciona una cita vigente de esta mascota asignada a ti.',
            ]);
        }

        if ($data['tipo_atencion'] !== 'consulta') {
            throw ValidationException::withMessages([
                'tipo_atencion' => 'Una atención asociada a una cita debe ser una consulta.',
            ]);
        }
    }

    private function productosSolicitados(array $rows): array
    {
        return collect($rows)
            ->filter(fn (array $row) => filled($row['producto_id'] ?? null))
            ->mapWithKeys(fn (array $row) => [(int) $row['producto_id'] => (int) $row['cantidad']])
            ->all();
    }

    private function reemplazarProductos(HistoriaClinica $historia, array $cantidades): void
    {
        $anteriores = $historia->productos()->pluck('historia_clinica_producto.cantidad', 'productos.id')->all();
        $ids = collect(array_keys($anteriores))->merge(array_keys($cantidades))->unique()->sort()->values();
        $productos = $ids->isEmpty()
            ? collect()
            : Producto::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($ids as $id) {
            $producto = $productos->get($id);
            $delta = ($cantidades[$id] ?? 0) - ($anteriores[$id] ?? 0);

            if (! $producto) {
                throw ValidationException::withMessages([
                    'productos' => 'Uno de los productos utilizados ya no está disponible.',
                ]);
            }

            if ($delta > 0 && $producto->cantidad_stock < $delta) {
                throw ValidationException::withMessages([
                    'productos' => "Stock insuficiente para {$producto->nombre}.",
                ]);
            }

            if ($delta !== 0) {
                $producto->decrement('cantidad_stock', $delta);
            }
        }

        $historia->productos()->sync(
            collect($cantidades)->mapWithKeys(fn (int $cantidad, int $id) => [$id => ['cantidad' => $cantidad]])->all(),
        );
    }

    private function marcarCitaAtendida(?int $citaId): void
    {
        if ($citaId !== null) {
            Cita::query()->whereKey($citaId)->where('estado', 'programada')->update(['estado' => 'atendida']);
        }
    }

    private function normalizar(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }
}
