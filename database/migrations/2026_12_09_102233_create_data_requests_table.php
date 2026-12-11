<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Pedidos do titular (LGPD, art. 18) feitos pelo site: excluir, saber quais dados há, corrigir.
     * Ficam guardados como prova do atendimento, mesmo depois que os dados da pessoa são excluídos.
     */
    public function up(): void
    {
        Schema::create('data_requests', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);                                // DataRequestKind
            $table->string('name', 80);
            $table->string('phone', 20)->nullable()->index();          // +55... (normalizado)
            $table->string('email', 120)->nullable()->index();
            $table->text('details')->nullable();
            $table->string('status', 10)->index();                     // DataRequestStatus
            $table->date('due_on')->index();                           // prazo de resposta
            $table->text('resolution')->nullable();                    // o que foi feito / respondido
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_requests');
    }
};
