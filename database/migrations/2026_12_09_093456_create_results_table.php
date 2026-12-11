<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Antes/depois. As fotos ficam no disco PRIVADO (storage/app/private) e só abrem pelo painel.
     */
    public function up(): void
    {
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('display_name', 80);                       // como aparece no site (ex.: "Ana, 34")
            $table->string('period_label', 60)->nullable();           // ex.: "16 semanas"
            $table->text('caption')->nullable();
            $table->string('before_path');
            $table->string('after_path');
            $table->string('status', 10)->index();                    // ResultStatus
            $table->string('authorization', 10);                      // AuthorizationStatus
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('authorization_path')->nullable();         // termo assinado (imagem ou PDF)
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('results');
    }
};
