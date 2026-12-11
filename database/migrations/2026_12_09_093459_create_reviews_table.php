<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Avaliações/depoimentos dos alunos. Só vão para o site aprovadas E com autorização.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name', 80);
            $table->unsignedTinyInteger('rating');                    // 1 a 5
            $table->text('body');
            $table->string('source', 12);                             // ReviewSource
            $table->date('received_on')->index();
            $table->timestamp('authorized_at')->nullable();           // autorizou publicar
            $table->string('status', 10)->index();                    // ReviewStatus
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
