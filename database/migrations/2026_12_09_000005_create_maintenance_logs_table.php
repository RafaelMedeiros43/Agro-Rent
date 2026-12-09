<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Histórico de manutenções de cada máquina (RF19)
    public function up(): void
    {
        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            // cascadeOnDelete: ao apagar a máquina, o histórico dela vai também
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('reason');
            $table->decimal('cost', 10, 2)->default(0);
            $table->timestamps();

            // Para encontrar depressa manutenções que se sobreponham a um intervalo
            $table->index(['machine_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_logs');
    }
};
