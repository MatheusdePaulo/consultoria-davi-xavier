<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Padronização do antes/depois: 2º ângulo opcional (grade 2×2), o enquadramento de cada foto
     * e a imagem montada de 1095×795. As fotos originais continuam intactas em before_path/after_path.
     */
    public function up(): void
    {
        Schema::table('results', function (Blueprint $table) {
            $table->string('second_before_path')->nullable()->after('after_path');
            $table->string('second_after_path')->nullable()->after('second_before_path');
            $table->json('composition')->nullable()->after('second_after_path');
            $table->string('composite_path')->nullable()->after('composition');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('results', function (Blueprint $table) {
            $table->dropColumn(['second_before_path', 'second_after_path', 'composition', 'composite_path']);
        });
    }
};
