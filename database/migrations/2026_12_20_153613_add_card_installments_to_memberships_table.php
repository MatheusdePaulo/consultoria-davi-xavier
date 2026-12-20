<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cartão parcelado: o Davi recebe o valor cheio no dia seguinte (a operadora antecipa), numa parcela só.
     * Aqui fica só a informação de em quantas vezes o aluno passou no cartão.
     */
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->unsignedTinyInteger('card_installments')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn('card_installments');
        });
    }
};
