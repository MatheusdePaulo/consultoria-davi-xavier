<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable()->index();          // E.164 (+5585999990000)
            $table->string('email', 190)->nullable();
            $table->string('instagram', 60)->nullable();
            $table->string('source', 20)->index();                       // LeadSource
            $table->string('stage', 20)->index();                        // LeadStage
            $table->boolean('went_through_followup')->default(false);    // passou por FUP → venda conta como "Venda FUP"
            $table->string('potential', 10)->nullable();                 // LeadPotential
            $table->string('next_step', 190)->nullable();
            $table->string('objection', 190)->nullable();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('next_followup_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->string('lost_reason', 190)->nullable();

            // Consentimento (LGPD) — preenchido quando o lead vem do site/chat
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_ip', 45)->nullable();
            $table->string('consent_version', 20)->nullable();

            $table->timestamps();
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
