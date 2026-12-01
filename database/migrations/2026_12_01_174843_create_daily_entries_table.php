<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * "Registro do dia": o que não vem do funil (boas-vindas e respostas fora do CRM, faturamento de caixa).
     * As colunas legacy_* só são preenchidas pelo importador da planilha antiga (meses sem leads no sistema).
     */
    public function up(): void
    {
        Schema::create('daily_entries', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedInteger('welcomes')->default(0);
            $table->unsignedInteger('responses')->default(0);
            $table->unsignedBigInteger('cash_revenue_cents')->default(0);
            $table->string('notes', 500)->nullable();

            $table->unsignedInteger('legacy_scheduled')->default(0);
            $table->unsignedInteger('legacy_attended')->default(0);
            $table->unsignedInteger('legacy_no_shows')->default(0);
            $table->unsignedInteger('legacy_sales_new')->default(0);
            $table->unsignedInteger('legacy_sales_follow_up')->default(0);
            $table->unsignedBigInteger('legacy_gross_revenue_cents')->default(0);
            $table->boolean('imported')->default(false);

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_entries');
    }
};
