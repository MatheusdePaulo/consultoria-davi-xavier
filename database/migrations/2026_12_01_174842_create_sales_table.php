<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Cada venda alimenta "Vendas" ou "Vendas FUP" e o Fat. Bruto (valor em centavos).
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                        // SaleType: new | follow_up
            $table->unsignedBigInteger('amount_cents');
            $table->date('sold_on');
            $table->string('notes', 190)->nullable();
            $table->timestamps();

            $table->index(['sold_on', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
