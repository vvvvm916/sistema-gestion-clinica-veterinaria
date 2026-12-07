<?php

namespace App\Http\Controllers;

use App\Models\ReporteGeneracion;
use App\Models\Cita;
use App\Models\Comprobante;
use App\Models\Producto;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function index(Request $request): View
    {
        [$desde, $hasta] = $this->rango($request);

        return view('reportes.index', $this->datosReporte($desde, $hasta) + [
            'desde' => $desde,
            'hasta' => $hasta,
            'generaciones' => ReporteGeneracion::query()->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function pdf(Request $request): Response
    {
        [$desde, $hasta] = $this->rango($request);
        $generadoEn = now();
        $usuario = $request->user();
        $datos = $this->datosReporte($desde, $hasta) + [
            'desde' => $desde,
            'hasta' => $hasta,
            'generadoPor' => $usuario->name,
            'correoGenerador' => $usuario->email,
            'generadoEn' => $generadoEn,
        ];
        $contenido = Pdf::loadView('reportes.pdf', $datos)->setPaper('a4')->output();

        ReporteGeneracion::create([
            'user_id' => $usuario->id,
            'generado_por' => $usuario->name,
            'correo_generador' => $usuario->email,
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'created_at' => $generadoEn,
        ]);

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="reporte-sgcv-'.$desde->toDateString().'-'.$hasta->toDateString().'.pdf"',
        ]);
    }

    private function rango(Request $request): array
    {
        $filters = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);
        $desde = isset($filters['desde'])
            ? Carbon::parse($filters['desde'])->startOfDay()
            : Carbon::parse($filters['hasta'] ?? now()->startOfMonth())->startOfMonth()->startOfDay();
        $hasta = isset($filters['hasta'])
            ? Carbon::parse($filters['hasta'])->endOfDay()
            : Carbon::parse($filters['desde'] ?? now()->endOfMonth())->endOfDay();

        if ($desde->gt($hasta)) {
            throw ValidationException::withMessages(['hasta' => 'La fecha final debe ser igual o posterior a la inicial.']);
        }

        return [$desde, $hasta];
    }

    private function datosReporte(Carbon $desde, Carbon $hasta): array
    {
        $estadosCitas = ['programada' => 0, 'atendida' => 0, 'cancelada' => 0];
        $conteos = Cita::query()
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw('estado, COUNT(*) as cantidad')
            ->groupBy('estado')
            ->pluck('cantidad', 'estado');

        foreach ($conteos as $estado => $cantidad) {
            $estadosCitas[$estado] = (int) $cantidad;
        }

        $comprobantes = Comprobante::query()->where(function (Builder $query) use ($desde, $hasta): void {
            $query->whereBetween('created_at', [$desde, $hasta])
                ->orWhereBetween('updated_at', [$desde, $hasta]);
        });
        $hoy = today();
        $limiteVencimiento = $hoy->copy()->addDays(30);

        return [
            'totalCitas' => array_sum($estadosCitas),
            'estadosCitas' => $estadosCitas,
            'totalCobrado' => DB::table('comprobante_abonos')->whereBetween('created_at', [$desde, $hasta])->sum('monto'),
            'saldoPendiente' => $comprobantes->sum('saldo_pendiente'),
            'totalProductos' => Producto::count(),
            'productosBajoStock' => Producto::query()->whereColumn('cantidad_stock', '<=', 'stock_minimo')->count(),
            'productosVencidos' => Producto::query()->whereDate('fecha_vencimiento', '<', $hoy)->count(),
            'productosPorVencer' => Producto::query()
                ->whereBetween('fecha_vencimiento', [$hoy->toDateString(), $limiteVencimiento->toDateString()])
                ->count(),
        ];
    }
}
