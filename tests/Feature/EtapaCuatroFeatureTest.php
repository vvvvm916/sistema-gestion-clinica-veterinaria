<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Comprobante;
use App\Models\Dueno;
use App\Models\HistoriaClinica;
use App\Models\Mascota;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EtapaCuatroFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_veterinarian_records_history_and_inventory_usage_and_administrator_can_delete_it(): void
    {
        $veterinario = User::factory()->create(['role' => 'veterinario']);
        [$dueno, $mascota] = $this->crearMascota();
        $producto = Producto::create([
            'nombre' => 'Medicamento clínico',
            'categoria' => 'medicamento',
            'cantidad_stock' => 5,
            'stock_minimo' => 1,
        ]);
        $cita = Cita::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'fecha' => '2026-12-07',
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'motivo' => 'Control',
        ]);
        $atencion = [
            'mascota_id' => $mascota->id,
            'cita_id' => $cita->id,
            'tipo_atencion' => 'consulta',
            'fecha' => '2026-12-07',
            'motivo_consulta' => 'Vacunación',
            'diagnostico' => 'Buen estado',
            'tratamiento' => 'Vacuna anual',
            'vacuna_nombre' => 'Vacuna X',
            'vacuna_aplicada_en' => '2026-12-07',
            'vacuna_refuerzo_en' => '2027-12-07',
            'productos' => [['producto_id' => $producto->id, 'cantidad' => 2]],
        ];

        $this->actingAs($veterinario)
            ->get(route('historias.index', ['mascota_id' => $mascota->id]))
            ->assertOk();
        $this->get(route('historias.index', ['q' => 'NINO']))
            ->assertOk()
            ->assertSee('Niño de prueba');
        $this->post(route('historias.store'), $atencion)
            ->assertRedirect(route('historias.index', ['mascota_id' => $mascota->id]));

        $historia = HistoriaClinica::firstOrFail();
        $this->assertSame($veterinario->id, $historia->veterinario_id);
        $this->assertDatabaseHas('citas', ['id' => $cita->id, 'estado' => 'atendida']);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'cantidad_stock' => 3]);
        $this->assertDatabaseHas('historia_clinica_producto', [
            'historia_clinica_id' => $historia->id,
            'producto_id' => $producto->id,
            'cantidad' => 2,
        ]);

        $atencion['cita_id'] = null;
        $atencion['diagnostico'] = 'Actualizado';
        $atencion['productos'] = [['producto_id' => $producto->id, 'cantidad' => 1]];
        $this->put(route('historias.update', $historia), $atencion)
            ->assertRedirect(route('historias.index', ['mascota_id' => $mascota->id]));
        $this->assertDatabaseHas('historias_clinicas', ['id' => $historia->id, 'diagnostico' => 'Actualizado']);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'cantidad_stock' => 4]);

        $this->delete(route('historias.destroy', $historia))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'administrador']))
            ->get(route('historias.index', ['mascota_id' => $mascota->id]))
            ->assertOk()
            ->assertDontSee('Registrar consulta')
            ->assertSee('Eliminar registro');
        $this->delete(route('historias.destroy', $historia))
            ->assertRedirect(route('historias.index', ['mascota_id' => $mascota->id]));
        $this->assertDatabaseMissing('historias_clinicas', ['id' => $historia->id]);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'cantidad_stock' => 4]);

        $this->actingAs($veterinario);
        $this->post(route('historias.store'), [
            'mascota_id' => $mascota->id,
            'tipo_atencion' => 'hospitalizacion',
            'fecha' => '2026-12-07',
            'motivo_consulta' => 'Evolución',
            'diagnostico' => 'En observación',
            'tratamiento' => 'Monitoreo',
        ])->assertRedirect(route('historias.index', ['mascota_id' => $mascota->id]));
        $this->assertDatabaseHas('historias_clinicas', ['tipo_atencion' => 'hospitalizacion']);
    }

    public function test_inventory_alerts_and_stock_adjustments_respect_roles_and_nonnegative_stock(): void
    {
        $recepcionista = User::factory()->create(['role' => 'recepcionista']);
        $this->actingAs($recepcionista)->get(route('inventario.index'))->assertOk();
        $this->post(route('inventario.store'), [
            'nombre' => 'Producto no autorizado',
            'cantidad_stock' => 1,
            'stock_minimo' => 0,
        ])->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'veterinario']));
        $this->post(route('inventario.store'), [
            'nombre' => 'Categoría no permitida',
            'categoria' => 'Vacuna',
            'cantidad_stock' => 3,
            'stock_minimo' => 1,
        ])->assertSessionHasErrors('categoria');
        $this->post(route('inventario.store'), [
            'nombre' => 'Vacuna Y',
            'categoria' => 'medicamento',
            'cantidad_stock' => 3,
            'stock_minimo' => 5,
            'fecha_vencimiento' => today()->addDays(10)->toDateString(),
        ])->assertRedirect(route('inventario.index'));

        $producto = Producto::firstOrFail();
        $this->get(route('inventario.index'))
            ->assertOk()
            ->assertSee('Bajo stock')
            ->assertSee('Próximo a vencer')
            ->assertSee('<select class="form-select" id="new-product-category" name="categoria"', false)
            ->assertSee('value="medicamento"', false)
            ->assertSee('value="insumo"', false);

        $this->patch(route('inventario.stock', $producto), ['operacion' => 'salida', 'cantidad' => 4])
            ->assertSessionHasErrors('cantidad');
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'cantidad_stock' => 3]);

        $this->patch(route('inventario.stock', $producto), ['operacion' => 'salida', 'cantidad' => 3])
            ->assertRedirect(route('inventario.index'));
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'cantidad_stock' => 0]);
    }

    public function test_product_expiry_date_cannot_be_in_the_past_when_creating_or_updating(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'veterinario']));
        $producto = Producto::create([
            'nombre' => 'Medicamento vigente',
            'categoria' => 'medicamento',
            'cantidad_stock' => 2,
            'stock_minimo' => 1,
            'fecha_vencimiento' => today()->toDateString(),
        ]);
        $datos = [
            'nombre' => 'Medicamento',
            'categoria' => 'medicamento',
            'cantidad_stock' => 2,
            'stock_minimo' => 1,
            'fecha_vencimiento' => today()->subDay()->toDateString(),
        ];

        $this->post(route('inventario.store'), $datos)
            ->assertSessionHasErrors('fecha_vencimiento');
        $this->put(route('inventario.update', $producto), $datos)
            ->assertSessionHasErrors('fecha_vencimiento');
    }

    public function test_veterinarian_cannot_link_another_veterinarian_appointment_to_a_history(): void
    {
        $veterinario = User::factory()->create(['role' => 'veterinario']);
        $otroVeterinario = User::factory()->create(['role' => 'veterinario']);
        [, $mascota] = $this->crearMascota();
        $cita = Cita::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => $otroVeterinario->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'motivo' => 'Consulta ajena',
        ]);

        $this->actingAs($veterinario)->post(route('historias.store'), [
            'mascota_id' => $mascota->id,
            'cita_id' => $cita->id,
            'tipo_atencion' => 'consulta',
            'fecha' => today()->toDateString(),
            'motivo_consulta' => 'Consulta',
            'diagnostico' => 'Estable',
            'tratamiento' => 'Ninguno',
        ])->assertSessionHasErrors('cita_id');

        $this->assertDatabaseCount('historias_clinicas', 0);
    }

    public function test_comprobantes_calculate_balances_and_support_abonos_and_liquidation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcionista']));
        [$dueno, $mascota] = $this->crearMascota();

        $this->post(route('comprobantes.store'), [
            'dueno_id' => $dueno->id,
            'mascota_id' => $mascota->id,
            'concepto' => 'Consulta',
            'monto_total' => '100.00',
            'monto_pagado' => '10.00',
        ])->assertRedirect(route('comprobantes.index'));

        $comprobante = Comprobante::firstOrFail();
        $this->assertSame('parcial', $comprobante->estado);
        $this->assertSame('90.00', $comprobante->saldo_pendiente);
        $this->get(route('comprobantes.index', ['estado' => 'parcial', 'q' => 'DUEÑO']))
            ->assertOk()
            ->assertSee('Consulta');

        $this->post(route('comprobantes.abonar', $comprobante), ['monto_abono' => '20.00'])
            ->assertRedirect(route('comprobantes.index'));
        $this->assertDatabaseCount('comprobante_abonos', 2);
        $this->assertSame(3000, (int) (DB::table('comprobante_abonos')->sum(DB::raw('monto * 100'))));
        $this->assertSame('30.00', $comprobante->fresh()->monto_pagado);
        $this->assertSame('70.00', $comprobante->fresh()->saldo_pendiente);

        $this->post(route('comprobantes.abonar', $comprobante), ['monto_abono' => '70.01'])
            ->assertSessionHasErrors('monto_abono');

        $this->post(route('comprobantes.abonar', $comprobante), ['liquidar' => '1'])
            ->assertRedirect(route('comprobantes.index'));
        $this->assertSame('pagado', $comprobante->fresh()->estado);
        $this->assertSame('0.00', $comprobante->fresh()->saldo_pendiente);
    }

    public function test_reports_aggregate_date_range_and_current_inventory_alerts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'administrador']));
        $veterinario = User::factory()->create(['role' => 'veterinario']);
        [$dueno, $mascota] = $this->crearMascota();

        foreach (['programada', 'atendida', 'cancelada'] as $estado) {
            Cita::create([
                'mascota_id' => $mascota->id,
                'veterinario_id' => $veterinario->id,
                'fecha' => '2026-12-05',
                'hora_inicio' => '09:00',
                'hora_fin' => '10:00',
                'motivo' => 'Consulta',
                'estado' => $estado,
            ]);
        }

        Comprobante::create([
            'dueno_id' => $dueno->id,
            'mascota_id' => $mascota->id,
            'concepto' => 'Control',
            'monto_total' => '100.00',
            'monto_pagado' => '35.00',
            'saldo_pendiente' => '65.00',
            'estado' => 'parcial',
            'created_at' => '2026-12-05 10:00:00',
            'updated_at' => '2026-12-06 10:00:00',
        ]);
        DB::table('comprobante_abonos')->insert([
            'comprobante_id' => Comprobante::firstOrFail()->id,
            'monto' => '35.00',
            'created_at' => '2026-12-05 10:00:00',
            'updated_at' => '2026-12-05 10:00:00',
        ]);
        Producto::create([
            'nombre' => 'Agotado',
            'cantidad_stock' => 0,
            'stock_minimo' => 2,
            'fecha_vencimiento' => today()->subDay()->toDateString(),
        ]);
        Producto::create([
            'nombre' => 'Por vencer',
            'cantidad_stock' => 5,
            'stock_minimo' => 2,
            'fecha_vencimiento' => today()->addDays(5)->toDateString(),
        ]);

        $this->get(route('reportes.index', ['desde' => '2026-12-01', 'hasta' => '2026-12-31']))
            ->assertOk()
            ->assertViewHas('totalCitas', 3)
            ->assertViewHas('estadosCitas', ['programada' => 1, 'atendida' => 1, 'cancelada' => 1])
            ->assertViewHas('totalCobrado', fn ($total) => (float) $total === 35.0)
            ->assertViewHas('saldoPendiente', fn ($saldo) => (float) $saldo === 65.0)
            ->assertViewHas('productosBajoStock', 1)
            ->assertViewHas('productosVencidos', 1)
            ->assertViewHas('productosPorVencer', 1);
    }

    public function test_report_pdf_is_generated_and_audited_with_user_and_period(): void
    {
        $usuario = User::factory()->create([
            'name' => 'Admin de prueba',
            'role' => 'administrador',
        ]);
        $this->actingAs($usuario);

        $response = $this->post(route('reportes.pdf'), [
            'desde' => '2026-12-01',
            'hasta' => '2026-12-07',
        ]);

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="reporte-sgcv-2026-12-01-2026-12-07.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertDatabaseHas('reporte_generaciones', [
            'user_id' => $usuario->id,
            'generado_por' => 'Admin de prueba',
            'correo_generador' => $usuario->email,
            'desde' => '2026-12-01 00:00:00',
            'hasta' => '2026-12-07 00:00:00',
        ]);

        $this->get(route('reportes.index'))
            ->assertOk()
            ->assertSee('Historial de generación de reportes')
            ->assertSee('Admin de prueba')
            ->assertSee('2026-12-01 a 2026-12-07');
    }

    private function crearMascota(): array
    {
        $dueno = Dueno::create([
            'nombre' => 'Dueño de prueba',
            'documento' => 'DOC-'.fake()->unique()->numerify('#####'),
            'telefono' => '3001234567',
        ]);
        $mascota = Mascota::create([
            'dueno_id' => $dueno->id,
            'nombre' => 'Niño de prueba',
            'especie' => 'Canino',
        ]);

        return [$dueno, $mascota];
    }
}
