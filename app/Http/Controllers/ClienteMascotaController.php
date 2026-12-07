<?php

namespace App\Http\Controllers;

use App\Models\Dueno;
use App\Models\Mascota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClienteMascotaController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;

        $duenos = Dueno::query()
            ->with('mascotas')
            ->orderBy('nombre')
            ->get();

        if ($query !== null && trim($query) !== '') {
            $term = $this->normalizar($query);
            $duenos = $duenos->filter(fn (Dueno $dueno) => str_contains($this->normalizar($dueno->nombre), $term)
                || str_contains($this->normalizar($dueno->documento), $term)
                || $dueno->mascotas->contains(fn (Mascota $mascota) => str_contains($this->normalizar($mascota->nombre), $term)
                    || str_contains($this->normalizar($mascota->especie), $term)))
                ->values();
        }

        return view('clientes.index', compact('duenos', 'query'));
    }

    public function storeDueno(Request $request): RedirectResponse
    {
        Dueno::create($request->validate($this->duenoRules()));

        return to_route('clientes.index')->with('success', 'Dueño creado correctamente.');
    }

    public function updateDueno(Request $request, Dueno $dueno): RedirectResponse
    {
        $dueno->update($request->validate($this->duenoRules($dueno)));

        return to_route('clientes.index')->with('success', 'Dueño actualizado correctamente.');
    }

    public function storeMascota(Request $request): RedirectResponse
    {
        Mascota::create($request->validate($this->mascotaRules()));

        return to_route('clientes.index')->with('success', 'Mascota creada correctamente.');
    }

    public function updateMascota(Request $request, Mascota $mascota): RedirectResponse
    {
        $mascota->update($request->validate($this->mascotaRules()));

        return to_route('clientes.index')->with('success', 'Mascota actualizada correctamente.');
    }

    public function destroyDueno(Dueno $dueno): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'administrador', 403);
        $dueno->delete();

        return to_route('clientes.index')->with('success', 'Dueño y sus registros asociados eliminados.');
    }

    public function destroyMascota(Mascota $mascota): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'administrador', 403);
        $mascota->delete();

        return to_route('clientes.index')->with('success', 'Mascota y su historial asociado eliminados.');
    }

    private function normalizar(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }

    private function duenoRules(?Dueno $dueno = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'documento' => [
                'required',
                'string',
                'max:255',
                Rule::unique('duenos', 'documento')->ignore($dueno),
            ],
            'telefono' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function mascotaRules(): array
    {
        return [
            'dueno_id' => ['required', 'exists:duenos,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'especie' => ['required', 'string', 'max:255'],
            'raza' => ['nullable', 'string', 'max:255'],
            'sexo' => ['nullable', Rule::in(['Macho', 'Hembra'])],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'peso' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
