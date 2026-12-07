<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobante_abonos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_id')->constrained('comprobantes')->cascadeOnDelete();
            $table->decimal('monto', 10, 2);
            $table->timestamps();
        });

        DB::table('comprobantes')
            ->where('monto_pagado', '>', 0)
            ->orderBy('id')
            ->chunkById(100, function ($comprobantes): void {
                foreach ($comprobantes as $comprobante) {
                    DB::table('comprobante_abonos')->insert([
                        'comprobante_id' => $comprobante->id,
                        'monto' => $comprobante->monto_pagado,
                        'created_at' => $comprobante->created_at,
                        'updated_at' => $comprobante->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobante_abonos');
    }
};
