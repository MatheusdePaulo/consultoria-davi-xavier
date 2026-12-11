<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Parcelas de um período. Parcela paga (paid_on) entra no Fat. Caixa do dia do pagamento.
     * Excluir o aluno não apaga o que já foi pago (o faturamento passado não muda).
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();   // aluno excluído (LGPD): o pagamento fica no caixa, sem vínculo
            $table->unsignedTinyInteger('installment');
            $table->unsignedTinyInteger('installments');
            $table->unsignedBigInteger('amount_cents');
            $table->date('due_on')->index();
            $table->date('paid_on')->nullable()->index();
            $table->string('method', 20)->nullable();                 // PaymentMethod
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
