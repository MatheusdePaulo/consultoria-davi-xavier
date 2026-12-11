<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * O depoimento vira uma conversa (mensagens do aluno, respostas do Davi e fotos).
     * As avaliações que já existem viram uma conversa de 1 mensagem do aluno, com o texto que tinham.
     */
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->json('messages')->nullable()->after('body');
        });

        DB::table('reviews')->orderBy('id')->each(function (object $review): void {
            DB::table('reviews')->where('id', $review->id)->update([
                'messages' => json_encode([['from' => 'aluno', 'type' => 'text', 'text' => $review->body]]),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('messages');
        });
    }
};
