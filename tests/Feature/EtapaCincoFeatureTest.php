<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Comprobante;
use App\Models\Dueno;
use App\Models\Mascota;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EtapaCincoFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_veterinarian_dashboard_links_pending_appointments_to_their_consultation(): void
    {
        $veterinario = User::factory()->create(['role' => 'veterinario']);
        [$dueno, $mascota] = $this->crearMascota();
        $cita = Cita::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'motivo' => 'Consulta pendiente',
        ]);

        $this->actingAs($veterinario)
            ->get('/')
            ->assertOk()
            ->assertSee('Itinerario de consultas pendientes')
            ->assertSee('Gestionar consulta')
            ->assertSee(route('historias.index', ['mascota_id' => $mascota->id, 'cita_id' => $cita->id]));

        $this->get(route('historias.index', ['mascota_id' => $mascota->id, 'cita_id' => $cita->id]))
            ->assertOk()
            ->assertSee('Registrar consulta')
            ->assertSee('name="cita_id" value="'.$cita->id.'"', false);

        $this->post(route('historias.store'), [
            'mascota_id' => $mascota->id,
            'cita_id' => $cita->id,
            'tipo_atencion' => 'consulta',
            'fecha' => today()->toDateString(),
            'motivo_consulta' => 'Consulta',
            'diagnostico' => 'Estable',
            'tratamiento' => 'Reposo',
        ])->assertRedirect();

        $this->get('/')->assertDontSee('Consulta pendiente');
    }

    public function test_administrator_dashboard_shows_current_period_summary_and_receptionist_shortcuts(): void
    {
        $admin = User::factory()->create(['role' => 'administrador']);
        $veterinario = User::factory()->create(['role' => 'veterinario']);
        [$dueno, $mascota] = $this->crearMascota();
        Cita::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '11:00',
            'hora_fin' => '12:00',
            'motivo' => 'Programada',
            'estado' => 'programada',
        ]);
        Cita::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '13:00',
            'hora_fin' => '14:00',
            'motivo' => 'Atendida',
            'estado' => 'atendida',
        ]);
        Producto::create([
            'nombre' => 'Stock bajo',
            'categoria' => 'insumo',
            'cantidad_stock' => 1,
            'stock_minimo' => 2,
            'fecha_vencimiento' => today()->addDays(10)->toDateString(),
        ]);
        $comprobante = Comprobante::create([
            'dueno_id' => $dueno->id,
            'mascota_id' => $mascota->id,
            'concepto' => 'Control',
            'monto_total' => '100.00',
            'monto_pagado' => '25.00',
            'saldo_pendiente' => '75.00',
            'estado' => 'parcial',
        ]);
        DB::table('comprobante_abonos')->insert([
            'comprobante_id' => $comprobante->id,
            'monto' => '25.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Resumen del mes actual')
            ->assertSee('Citas programadas')
            ->assertSee('Inventario')
            ->assertSee('Comprobantes')
            ->assertViewHas('cobradoMes', fn ($total) => (float) $total === 25.0);

        $this->actingAs(User::factory()->create(['role' => 'recepcionista']))
            ->get('/')
            ->assertOk()
            ->assertSee('Clientes y mascotas')
            ->assertSee('Agenda de citas')
            ->assertSee('Comprobantes internos')
            ->assertDontSee('Resumen del mes actual');
    }

    private function crearMascota(): array
    {
        $dueno = Dueno::create([
            'nombre' => 'Dueño itinerario',
            'documento' => 'DOC-'.fake()->unique()->numerify('#####'),
            'telefono' => '3001234567',
        ]);
        $mascota = Mascota::create([
            'dueno_id' => $dueno->id,
            'nombre' => 'Mascota agenda',
            'especie' => 'Canino',
        ]);

        return [$dueno, $mascota];
    }
}
