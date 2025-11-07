<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reportes_disciplinarios', function (Blueprint $table) {
            $table->id();

            // estudiante afectado
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // quien reporta (opcional)
            $table->foreignId('reporter_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            // curso (opcional) — usa foreignId si la tabla cursos tiene id tipo BIGINT
            $table->foreignId('curso_id')
                  ->nullable()
                  ->constrained('cursos')
                  ->nullOnDelete();

            $table->dateTime('fecha_incidencia');
            $table->text('descripcion');
            $table->enum('gravedad', ['baja', 'media', 'alta'])->default('baja');
            $table->enum('estado', ['abierto', 'investigando', 'resuelto', 'archivado'])->default('abierto');

            // sancion_id: apunta a la tabla 'asignar_sancions' (migration existente)
            $table->foreignId('sancion_id')
                  ->nullable()
                  ->constrained('asignar_sancions')
                  ->nullOnDelete();

            $table->json('evidencia')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'estado', 'fecha_incidencia']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reportes_disciplinarios');
    }
};
