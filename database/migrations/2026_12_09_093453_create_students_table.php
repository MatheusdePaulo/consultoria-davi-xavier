<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Aluno da consultoria. Sem dados de saúde aqui (peso, medidas, doenças) — LGPD.
     */
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable()->index();        // E.164
            $table->string('email', 190)->nullable();
            $table->string('instagram', 60)->nullable();
            $table->string('goal', 190)->nullable();
            $table->string('status', 10)->index();                   // StudentStatus
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
