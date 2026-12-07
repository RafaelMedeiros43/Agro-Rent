<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Um aluguer = uma máquina, um cliente, um intervalo de datas.
     * Vários alugueres do mesmo pedido partilham o mesmo pagamento (payment_id).
     */
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: não se pode apagar uma máquina, um utilizador ou um pagamento que tenha alugueres
            $table->foreignId('machine_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->date('max_date_return');                       // = end_date (data limite de devolução)
            $table->date('actual_date_return')->nullable();        // preenchida na devolução
            $table->decimal('total_price', 10, 2);                 // dias × preço diário, fixado no pedido
            $table->decimal('penalty_price', 10, 2)->default(0);   // preço diário × dias de atraso × 1,5
            $table->string('status')->default('pendente')->index(); // App\Enums\RentalStatus
            $table->timestamps();                                  // created_at = data do pedido

            // Acelera a verificação de conflitos de datas de uma máquina
            $table->index(['machine_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
