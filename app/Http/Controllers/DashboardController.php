<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Comprobante;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $inicio = now()->startOfMonth();
        $fin = now()->endOfMonth();
        $data = ['user' => $user];

        if ($user->role === 'veterinario') {
            $data['citas'] = Cita::query()
                ->with(['mascota.dueno'])
                ->where('veterinario_id', $user->id)
                ->where('estado', 'programada')
                ->orderBy('fecha')
                ->orderBy('hora_inicio')
                ->get();
        } elseif ($user->role === 'administrador') {
            $citas = Cita::query()
                ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
                ->selectRaw('estado, COUNT(*) as cantidad')
                ->groupBy('estado')
                ->pluck('cantidad', 'estado');
            $comprobantes = Comprobante::query()->where(function (Builder $query) use ($inicio, $fin): void {
                $query->whereBetween('created_at', [$inicio, $fin])
                    ->orWhereBetween('updated_at', [$inicio, $fin]);
            });
            $hoy = today();

            $data += [
                'citasProgramadas' => (int) ($citas['programada'] ?? 0),
                'citasAtendidas' => (int) ($citas['atendida'] ?? 0),
                'alertasStock' => Producto::query()->whereColumn('cantidad_stock', '<=', 'stock_minimo')->count(),
                'alertasVencimiento' => Producto::query()->whereNotNull('fecha_vencimiento')
                    ->whereDate('fecha_vencimiento', '<=', $hoy->copy()->addDays(30))
                    ->count(),
                'cobradoMes' => DB::table('comprobante_abonos')->whereBetween('created_at', [$inicio, $fin])->sum('monto'),
                'saldoMes' => $comprobantes->sum('saldo_pendiente'),
            ];
        }

        return view('dashboard', $data);
    }
}
