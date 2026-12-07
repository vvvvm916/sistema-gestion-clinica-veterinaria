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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StageThreeFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_manage_users_but_cannot_deactivate_self(): void
    {
        $admin = User::factory()->create(['role' => 'administrador']);
        $this->actingAs($admin);

        $this->get(route('usuarios.index'))->assertOk();
        $this->post(route('usuarios.store'), [
            'name' => 'Dra. Vet',
            'email' => 'vet@example.test',
            'password' => 'password123',
            'role' => 'veterinario',
            'active' => '1',
        ])->assertRedirect(route('usuarios.index'));

        $vet = User::where('email', 'vet@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $vet->password));
        $this->patch(route('usuarios.estado', $vet))->assertRedirect(route('usuarios.index'));
        $this->assertDatabaseHas('users', ['id' => $vet->id, 'active' => false]);

        $this->put(route('usuarios.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'administrador',
            'active' => '0',
        ])->assertSessionHas('error');
        $this->patch(route('usuarios.estado', $admin))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'active' => true]);
    }

    public function test_users_module_is_restricted_to_administrators(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcionista']))
            ->get(route('usuarios.index'))
            ->assertForbidden();
    }

    public function test_veterinarian_cannot_access_receptionist_modules(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'veterinario']))
            ->get(route('clientes.index'))
            ->assertForbidden();

        $this->get(route('citas.index'))->assertForbidden();
    }

    public function test_only_administrators_can_delete_and_foreign_keys_cascade_owner_records(): void
    {
        $veterinario = User::factory()->create(['role' => 'veterinario']);
        $dueno = Dueno::create([
            'nombre' => 'Dueño cascada',
            'documento' => 'CC-CASCADE',
            'telefono' => '3000000000',
        ]);
        $mascota = Mascota::create([
            'dueno_id' => $dueno->id,
            'nombre' => 'Mascota cascada',
            'especie' => 'Canino',
        ]);
        $cita = Cita::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'fecha' => today()->toDateString(),
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'motivo' => 'Control',
        ]);
        $historia = HistoriaClinica::create([
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'cita_id' => $cita->id,
            'tipo_atencion' => 'consulta',
            'fecha' => today()->toDateString(),
            'motivo_consulta' => 'Control',
            'diagnostico' => 'Saludable',
            'tratamiento' => 'Ninguno',
        ]);
        $producto = Producto::create([
            'nombre' => 'Producto relacionado',
            'categoria' => 'insumo',
            'cantidad_stock' => 1,
            'stock_minimo' => 0,
        ]);
        $historia->productos()->attach($producto, ['cantidad' => 1]);
        Comprobante::create([
            'dueno_id' => $dueno->id,
            'mascota_id' => $mascota->id,
            'concepto' => 'Consulta',
            'monto_total' => 10,
            'monto_pagado' => 0,
            'saldo_pendiente' => 10,
            'estado' => 'pendiente',
        ]);
        $otraMascota = Mascota::create([
            'dueno_id' => $dueno->id,
            'nombre' => 'Mascota segunda',
            'especie' => 'Felino',
        ]);
        $otraHistoria = HistoriaClinica::create([
            'mascota_id' => $otraMascota->id,
            'veterinario_id' => $veterinario->id,
            'tipo_atencion' => 'hospitalizacion',
            'fecha' => today()->toDateString(),
            'motivo_consulta' => 'Evolución',
            'diagnostico' => 'Observación',
            'tratamiento' => 'Monitoreo',
        ]);

        $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
        $this->actingAs(User::factory()->create(['role' => 'recepcionista']))
            ->delete(route('duenos.destroy', $dueno))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'administrador']);
        $this->actingAs($admin)
            ->delete(route('mascotas.destroy', $otraMascota))
            ->assertRedirect(route('clientes.index'));
        $this->assertDatabaseMissing('historias_clinicas', ['id' => $otraHistoria->id]);

        $this->actingAs($admin)
            ->delete(route('duenos.destroy', $dueno))
            ->assertRedirect(route('clientes.index'));

        $this->assertDatabaseMissing('duenos', ['id' => $dueno->id]);
        $this->assertDatabaseMissing('mascotas', ['id' => $mascota->id]);
        $this->assertDatabaseMissing('citas', ['id' => $cita->id]);
        $this->assertDatabaseMissing('historias_clinicas', ['id' => $historia->id]);
        $this->assertDatabaseMissing('historia_clinica_producto', ['historia_clinica_id' => $historia->id]);
        $this->assertDatabaseMissing('comprobantes', ['dueno_id' => $dueno->id]);
    }

    public function test_receptionist_can_manage_owners_and_pets_and_search_them(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcionista']));
        $this->get(route('clientes.index'))->assertOk();

        $this->post(route('duenos.store'), [
            'nombre' => 'Ana Peña',
            'documento' => 'CC-100',
            'telefono' => '3001234567',
            'email' => 'ana@example.test',
            'direccion' => 'Calle 1',
        ])->assertRedirect(route('clientes.index'));

        $dueno = Dueno::where('documento', 'CC-100')->firstOrFail();
        $this->post(route('mascotas.store'), [
            'dueno_id' => $dueno->id,
            'nombre' => 'Luna',
            'especie' => 'Felino',
            'raza' => 'Criolla',
            'sexo' => 'Hembra',
            'fecha_nacimiento' => '2022-01-15',
            'peso' => '4.20',
        ])->assertRedirect(route('clientes.index'));

        $mascota = Mascota::where('nombre', 'Luna')->firstOrFail();
        $this->get(route('clientes.index', ['q' => 'FELÍNO']))
            ->assertOk()
            ->assertSee('Luna')
            ->assertSee('Ana Peña')
            ->assertDontSee('Registrar dueño')
            ->assertDontSee('Eliminar dueño')
            ->assertDontSee('Eliminar mascota')
            ->assertSee('fieldset disabled', false);

        $this->get(route('clientes.index', ['q' => 'pEnA']))
            ->assertOk()
            ->assertSee('Ana Peña')
            ->assertDontSee('Registrar dueño');

        $this->put(route('duenos.update', $dueno), [
            'nombre' => 'Ana Peña Gómez',
            'documento' => 'CC-100',
            'telefono' => '3001234567',
            'email' => 'ana@example.test',
            'direccion' => 'Calle 1',
        ])->assertRedirect(route('clientes.index'));

        $this->put(route('mascotas.update', $mascota), [
            'dueno_id' => $dueno->id,
            'nombre' => 'Luna',
            'especie' => 'Felino',
            'raza' => 'Criolla',
            'sexo' => 'Hembra',
            'fecha_nacimiento' => '2022-01-15',
            'peso' => '4.50',
        ])->assertRedirect(route('clientes.index'));

        $this->assertDatabaseHas('duenos', ['id' => $dueno->id, 'nombre' => 'Ana Peña Gómez']);
        $this->assertDatabaseHas('mascotas', ['id' => $mascota->id, 'peso' => 4.5]);
    }

    public function test_pet_sex_is_a_two_option_select_and_rejects_other_values(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcionista']));
        $dueno = Dueno::create([
            'nombre' => 'Ana Peña',
            'documento' => 'CC-101',
            'telefono' => '3001234567',
        ]);

        $this->get(route('clientes.index'))
            ->assertOk()
            ->assertSee('<option value="Macho"', false)
            ->assertSee('<option value="Hembra"', false);

        $this->post(route('mascotas.store'), [
            'dueno_id' => $dueno->id,
            'nombre' => 'Luna',
            'especie' => 'Felino',
            'sexo' => 'Otro',
        ])->assertSessionHasErrors('sexo');

        $this->assertDatabaseMissing('mascotas', ['nombre' => 'Luna']);
    }

    public function test_pet_birth_date_cannot_be_in_the_future_when_creating_or_updating(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcionista']));
        $dueno = Dueno::create([
            'nombre' => 'Ana Peña',
            'documento' => 'CC-102',
            'telefono' => '3001234567',
        ]);
        $mascota = Mascota::create([
            'dueno_id' => $dueno->id,
            'nombre' => 'Luna',
            'especie' => 'Felino',
            'fecha_nacimiento' => today()->toDateString(),
        ]);

        $this->post(route('mascotas.store'), [
            'dueno_id' => $dueno->id,
            'nombre' => 'Nala',
            'especie' => 'Felino',
            'fecha_nacimiento' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('fecha_nacimiento');

        $this->put(route('mascotas.update', $mascota), [
            'dueno_id' => $dueno->id,
            'nombre' => 'Luna',
            'especie' => 'Felino',
            'fecha_nacimiento' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('fecha_nacimiento');
    }

    public function test_appointments_prevent_overlaps_allow_adjacent_times_and_release_cancelled_slots(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'administrador']));
        $veterinario = User::factory()->create(['role' => 'veterinario', 'active' => true]);
        $dueno = Dueno::create([
            'nombre' => 'Juan Dueño',
            'documento' => 'CC-200',
            'telefono' => '3009876543',
        ]);
        $mascota = Mascota::create([
            'dueno_id' => $dueno->id,
            'nombre' => 'Max',
            'especie' => 'Canino',
        ]);
        $base = [
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'fecha' => '2026-12-10',
            'motivo' => 'Control',
        ];

        $this->get(route('citas.index'))->assertOk();
        $this->post(route('citas.store'), $base + ['hora_inicio' => '09:00', 'hora_fin' => '10:00'])
            ->assertRedirect(route('citas.index'));

        $cita = Cita::firstOrFail();
        $this->post(route('citas.store'), $base + ['hora_inicio' => '11:00', 'hora_fin' => '10:00'])
            ->assertSessionHasErrors('hora_fin');
        $this->post(route('citas.store'), $base + ['hora_inicio' => '09:30', 'hora_fin' => '10:30'])
            ->assertSessionHasErrors('hora_inicio');

        $this->post(route('citas.store'), $base + ['hora_inicio' => '10:00', 'hora_fin' => '11:00'])
            ->assertRedirect(route('citas.index'));

        $citaAdyacente = Cita::orderBy('id')->skip(1)->firstOrFail();
        $this->patch(route('citas.estado', $citaAdyacente), ['estado' => 'atendida'])
            ->assertRedirect(route('citas.index'));
        $this->post(route('citas.store'), $base + ['hora_inicio' => '10:30', 'hora_fin' => '11:30'])
            ->assertSessionHasErrors('hora_inicio');

        $this->put(route('citas.update', $cita), $base + ['hora_inicio' => '09:00', 'hora_fin' => '10:00'])
            ->assertRedirect(route('citas.index'));

        $this->patch(route('citas.estado', $cita), ['estado' => 'cancelada'])
            ->assertRedirect(route('citas.index'));

        $this->post(route('citas.store'), $base + ['hora_inicio' => '09:00', 'hora_fin' => '10:00'])
            ->assertRedirect(route('citas.index'));

        $this->assertDatabaseCount('citas', 3);
    }

    public function test_only_active_veterinarians_can_be_assigned_to_appointments(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcionista']));
        $veterinario = User::factory()->create(['role' => 'veterinario', 'active' => false]);
        $dueno = Dueno::create([
            'nombre' => 'Dueño',
            'documento' => 'CC-300',
            'telefono' => '3001112233',
        ]);
        $mascota = Mascota::create([
            'dueno_id' => $dueno->id,
            'nombre' => 'Nina',
            'especie' => 'Canino',
        ]);

        $this->post(route('citas.store'), [
            'mascota_id' => $mascota->id,
            'veterinario_id' => $veterinario->id,
            'fecha' => '2026-12-10',
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'motivo' => 'Consulta',
        ])->assertSessionHasErrors('veterinario_id');
    }
}
