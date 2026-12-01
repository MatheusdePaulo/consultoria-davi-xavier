<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Meta do mês por indicador (valores em dinheiro ficam em centavos).
     */
    public function up(): void
    {
        Schema::create('monthly_goals', function (Blueprint $table) {
            $table->id();
            $table->date('month');                     // sempre o dia 1
            $table->string('metric', 40);              // Metric
            $table->unsignedBigInteger('target');
            $table->timestamps();

            $table->unique(['month', 'metric']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_goals');
    }
};
