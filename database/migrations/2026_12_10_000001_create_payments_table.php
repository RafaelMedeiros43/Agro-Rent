<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Um pagamento agrupa os alugueres de um pedido (carrinho).
     * Não há pagamentos reais: o admin muda o estado à mão.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->date('issue_date');                            // data em que o pedido foi feito
            $table->decimal('total_amount', 10, 2)->default(0);    // Σ(total_price + penalty_price) dos alugueres válidos
            $table->string('status')->default('pendente')->index(); // App\Enums\PaymentStatus
            $table->text('description')->nullable();               // ex.: "Pedido de 2 máquina(s)" + penalizações
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
