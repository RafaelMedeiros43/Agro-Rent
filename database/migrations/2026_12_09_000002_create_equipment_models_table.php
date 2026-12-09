<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Modelos de equipamento (marca + modelo), cada um numa categoria
    public function up(): void
    {
        Schema::create('equipment_models', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: não se apaga uma categoria que ainda tem modelos
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('brand', 100)->index(); // índice para o filtro por marca
            $table->string('model_name', 100);
            $table->timestamps();

            // Não pode haver dois modelos com a mesma marca e o mesmo nome
            $table->unique(['brand', 'model_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_models');
    }
};
