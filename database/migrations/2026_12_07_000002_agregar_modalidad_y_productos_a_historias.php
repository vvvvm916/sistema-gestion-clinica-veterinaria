<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('historias_clinicas', function (Blueprint $table): void {
            $table->string('tipo_atencion')->default('consulta');
        });

        Schema::create('historia_clinica_producto', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('historia_clinica_id')->constrained('historias_clinicas')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->unsignedInteger('cantidad');
            $table->timestamps();
            $table->unique(['historia_clinica_id', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historia_clinica_producto');
        Schema::table('historias_clinicas', function (Blueprint $table): void {
            $table->dropColumn('tipo_atencion');
        });
    }
};
