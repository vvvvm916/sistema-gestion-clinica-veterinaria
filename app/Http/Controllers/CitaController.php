<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CitaController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'veterinario_id' => ['nullable', 'integer', 'exists:users,id'],
            'fecha' => ['nullable', 'date'],
        ]);

        $citas = Cita::query()
            ->with(['mascota.dueno', 'veterinario'])
            ->when($filters['veterinario_id'] ?? null, fn (Builder $query, $id) => $query->where('veterinario_id', $id))
            ->when($filters['fecha'] ?? null, fn (Builder $query, $fecha) => $query->whereDate('fecha', $fecha))
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get();

        return view('citas.index', [
            'citas' => $citas,
            'filters' => $filters,
            'mascotas' => Mascota::query()->with('dueno')->orderBy('nombre')->get(),
            'veterinarios' => User::query()
                ->where('role', 'veterinario')
                ->orderBy('name')
                ->get(),
            'veterinariosActivos' => User::query()
                ->where('role', 'veterinario')
                ->where('active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->citaRules());

        DB::transaction(function () use ($data): void {
            $this->lockVeterinario($data['veterinario_id']);
            $this->validarCruce($data);
            Cita::create($data);
        });

        return to_route('citas.index')->with('success', 'Cita agendada correctamente.');
    }

    public function update(Request $request, Cita $cita): RedirectResponse
    {
        $data = $request->validate($this->citaRules());

        DB::transaction(function () use ($data, $cita): void {
            $this->lockVeterinario($data['veterinario_id']);
            $this->validarCruce($data, $cita);
            $cita->update($data);
        });

        return to_route('citas.index')->with('success', 'Cita reprogramada correctamente.');
    }

    public function updateEstado(Request $request, Cita $cita): RedirectResponse
    {
        $data = $request->validate([
            'estado' => ['required', Rule::in(['atendida', 'cancelada'])],
        ]);

        $cita->update($data);

        return to_route('citas.index')->with('success', 'Estado de la cita actualizado.');
    }

    private function citaRules(): array
    {
        return [
            'mascota_id' => ['required', 'exists:mascotas,id'],
            'veterinario_id' => [
                'required',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('role', 'veterinario')->where('active', true),
                ),
            ],
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'motivo' => ['required', 'string', 'max:255'],
        ];
    }

    private function lockVeterinario(int $veterinarioId): void
    {
        $veterinario = User::query()->lockForUpdate()->findOrFail($veterinarioId);

        if ($veterinario->role !== 'veterinario' || ! $veterinario->active) {
            throw ValidationException::withMessages([
                'veterinario_id' => 'Selecciona un veterinario activo.',
            ]);
        }
    }

    private function validarCruce(array $data, ?Cita $cita = null): void
    {
        $query = Cita::query()
            ->where('veterinario_id', $data['veterinario_id'])
            ->whereDate('fecha', $data['fecha'])
            ->whereIn('estado', ['programada', 'atendida'])
            ->whereTime('hora_inicio', '<', $data['hora_fin'].':00')
            ->whereTime('hora_fin', '>', $data['hora_inicio'].':00');

        if ($cita !== null) {
            $query->where('id', '!=', $cita->getKey());
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'hora_inicio' => 'El veterinario ya tiene una cita que se cruza con ese horario.',
            ]);
        }
    }
}
