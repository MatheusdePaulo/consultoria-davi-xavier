<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Calendário de conteúdo.
     */
    public function up(): void
    {
        Schema::create('marketing_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('channel', 20);                            // PostChannel
            $table->string('status', 12)->index();                    // PostStatus
            $table->date('scheduled_on')->index();
            $table->text('caption')->nullable();
            $table->string('link', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketing_posts');
    }
};
