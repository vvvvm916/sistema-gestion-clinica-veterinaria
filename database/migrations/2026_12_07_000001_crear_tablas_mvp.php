<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->enum('role', ['administrador', 'veterinario', 'recepcionista'])->default('recepcionista');
                $table->boolean('active')->default(true);
                $table->rememberToken();
                $table->timestamps();
            });
        } else {
            $addRole = ! Schema::hasColumn('users', 'role');
            $addActive = ! Schema::hasColumn('users', 'active');

            if ($addRole || $addActive) {
                Schema::table('users', function (Blueprint $table) use ($addRole, $addActive): void {
                    if ($addRole) {
                        $table->enum('role', ['administrador', 'veterinario', 'recepcionista'])->default('recepcionista');
                    }

                    if ($addActive) {
                        $table->boolean('active')->default(true);
                    }
                });
            }
        }

        Schema::create('duenos', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('documento')->unique();
            $table->string('telefono');
            $table->string('email')->nullable();
            $table->string('direccion')->nullable();
            $table->timestamps();
        });

        Schema::create('mascotas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dueno_id')->constrained('duenos')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('especie');
            $table->string('raza')->nullable();
            $table->string('sexo')->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->decimal('peso', 6, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('citas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mascota_id')->constrained('mascotas')->cascadeOnDelete();
            $table->foreignId('veterinario_id')->constrained('users')->restrictOnDelete();
            $table->date('fecha')->index();
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->string('motivo');
            $table->enum('estado', ['programada', 'atendida', 'cancelada'])->default('programada');
            $table->timestamps();
        });

        Schema::create('historias_clinicas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mascota_id')->constrained('mascotas')->cascadeOnDelete();
            $table->foreignId('veterinario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained('citas')->nullOnDelete();
            $table->date('fecha')->index();
            $table->text('motivo_consulta');
            $table->text('diagnostico');
            $table->text('tratamiento');
            $table->string('vacuna_nombre')->nullable();
            $table->date('vacuna_aplicada_en')->nullable();
            $table->date('vacuna_refuerzo_en')->nullable();
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('categoria')->nullable();
            $table->integer('cantidad_stock')->default(0);
            $table->integer('stock_minimo')->default(0);
            $table->date('fecha_vencimiento')->nullable();
            $table->timestamps();
        });

        Schema::create('comprobantes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dueno_id')->constrained('duenos')->cascadeOnDelete();
            $table->foreignId('mascota_id')->nullable()->constrained('mascotas')->nullOnDelete();
            $table->string('concepto');
            $table->decimal('monto_total', 10, 2);
            $table->decimal('monto_pagado', 10, 2)->default(0);
            $table->decimal('saldo_pendiente', 10, 2);
            $table->enum('estado', ['pendiente', 'parcial', 'pagado'])->default('pendiente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes');
        Schema::dropIfExists('historias_clinicas');
        Schema::dropIfExists('citas');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('mascotas');
        Schema::dropIfExists('duenos');

        if (Schema::hasTable('users')) {
            $columns = [];

            if (Schema::hasColumn('users', 'role')) {
                $columns[] = 'role';
            }

            if (Schema::hasColumn('users', 'active')) {
                $columns[] = 'active';
            }

            if ($columns !== []) {
                Schema::table('users', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
