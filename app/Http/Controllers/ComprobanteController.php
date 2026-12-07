<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Models\Dueno;
use App\Models\Mascota;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ComprobanteController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'estado' => ['nullable', 'in:pendiente,parcial,pagado'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $comprobantes = Comprobante::query()
            ->with(['dueno', 'mascota'])
            ->when($filters['estado'] ?? null, fn (Builder $query, $estado) => $query->where('estado', $estado))
            ->latest()
            ->get();

        if (($filters['q'] ?? '') !== '') {
            $term = $this->normalizar($filters['q']);
            $comprobantes = $comprobantes->filter(fn (Comprobante $item) => str_contains($this->normalizar($item->concepto), $term)
                || str_contains($this->normalizar($item->dueno->nombre), $term)
                || str_contains($this->normalizar($item->dueno->documento), $term)
                || str_contains($this->normalizar($item->mascota?->nombre ?? ''), $term))
                ->values();
        }

        return view('comprobantes.index', [
            'comprobantes' => $comprobantes,
            'duenos' => Dueno::query()->orderBy('nombre')->get(),
            'mascotas' => Mascota::query()->with('dueno')->orderBy('nombre')->get(),
            'filters' => $filters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dueno_id' => ['required', 'exists:duenos,id'],
            'mascota_id' => ['nullable', 'exists:mascotas,id'],
            'concepto' => ['required', 'string', 'max:255'],
            'monto_total' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'monto_pagado' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ]);

        $this->validarMascotaDelDueno($data['dueno_id'], $data['mascota_id'] ?? null);

        $total = $this->aCentavos($data['monto_total']);
        $pagado = $this->aCentavos($data['monto_pagado'] ?? '0');

        if ($pagado > $total) {
            throw ValidationException::withMessages(['monto_pagado' => 'El monto pagado no puede superar el total.']);
        }

        $saldo = $total - $pagado;

        DB::transaction(function () use ($data, $total, $pagado, $saldo): void {
            $comprobante = Comprobante::create([
                'dueno_id' => $data['dueno_id'],
                'mascota_id' => $data['mascota_id'] ?? null,
                'concepto' => $data['concepto'],
                'monto_total' => $this->formatearMonto($total),
                'monto_pagado' => $this->formatearMonto($pagado),
                'saldo_pendiente' => $this->formatearMonto($saldo),
                'estado' => $this->estado($total, $pagado),
            ]);

            if ($pagado > 0) {
                $this->registrarAbono($comprobante, $pagado);
            }
        });

        return to_route('comprobantes.index')->with('success', 'Comprobante interno creado.');
    }

    public function abonar(Request $request, Comprobante $comprobante): RedirectResponse
    {
        $liquidar = $request->boolean('liquidar');
        $data = $liquidar ? [] : $request->validate([
            'monto_abono' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
        ]);

        DB::transaction(function () use ($comprobante, $data, $liquidar): void {
            $comprobante = Comprobante::query()->lockForUpdate()->findOrFail($comprobante->id);
            $saldo = $this->aCentavos($comprobante->saldo_pendiente);

            if ($saldo === 0) {
                throw ValidationException::withMessages(['monto_abono' => 'El comprobante ya está pagado.']);
            }

            $abono = $liquidar ? $saldo : $this->aCentavos($data['monto_abono']);

            if ($abono > $saldo) {
                throw ValidationException::withMessages(['monto_abono' => 'El abono no puede superar el saldo pendiente.']);
            }

            $total = $this->aCentavos($comprobante->monto_total);
            $pagado = $this->aCentavos($comprobante->monto_pagado) + $abono;
            $nuevoSaldo = max(0, $total - $pagado);

            $comprobante->update([
                'monto_pagado' => $this->formatearMonto($pagado),
                'saldo_pendiente' => $this->formatearMonto($nuevoSaldo),
                'estado' => $this->estado($total, $pagado),
            ]);
            $this->registrarAbono($comprobante, $abono);
        });

        return to_route('comprobantes.index')->with('success', 'Abono registrado correctamente.');
    }

    private function validarMascotaDelDueno(int $duenoId, ?int $mascotaId): void
    {
        if ($mascotaId !== null && ! Mascota::query()->whereKey($mascotaId)->where('dueno_id', $duenoId)->exists()) {
            throw ValidationException::withMessages(['mascota_id' => 'La mascota debe pertenecer al dueño seleccionado.']);
        }
    }

    private function aCentavos(string|int|float $monto): int
    {
        return (int) round((float) $monto * 100);
    }

    private function formatearMonto(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }

    private function estado(int $total, int $pagado): string
    {
        if ($pagado >= $total) {
            return 'pagado';
        }

        return $pagado > 0 ? 'parcial' : 'pendiente';
    }

    private function registrarAbono(Comprobante $comprobante, int $centavos): void
    {
        DB::table('comprobante_abonos')->insert([
            'comprobante_id' => $comprobante->id,
            'monto' => $this->formatearMonto($centavos),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function normalizar(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }
}
