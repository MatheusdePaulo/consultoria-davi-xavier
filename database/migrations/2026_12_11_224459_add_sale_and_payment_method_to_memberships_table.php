<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Período aberto pela venda do lead: guarda a venda de origem e a forma combinada (Pix ou cartão).
     * Parcela de Pix em aberto tem botão "Cobrar"; a de cartão, não.
     */
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->foreignId('sale_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
            $table->string('payment_method', 20)->nullable()->after('price_cents');   // PaymentMethod: pix | credit_card
        });
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_id');
            $table->dropColumn('payment_method');
        });
    }
};
