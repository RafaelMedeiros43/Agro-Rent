<?php

use App\Enums\MachineStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Máquinas concretas (cada uma com matrícula), que são o que se aluga
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_model_id')->constrained()->restrictOnDelete();
            // O índice da FK também serve o filtro por localização
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('license_plate', 20)->unique();
            // Valores do enum MachineStatus (disponivel, manutencao, indisponivel)
            $table->string('status', 20)->default(MachineStatus::Disponivel->value)->index();
            // Caminhos das fotografias no disco "public" (array JSON)
            $table->json('image_paths')->nullable();
            $table->decimal('daily_price', 10, 2)->index(); // índice para o filtro por preço
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
